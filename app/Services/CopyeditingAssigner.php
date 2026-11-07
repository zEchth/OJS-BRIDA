<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penugasan Copy Editor oleh Section Editor yang bertugas atau EIC. Satu transaksi dengan baris naskah
 * terkunci, sehingga dua klik atau dua permintaan serentak tidak membuat penugasan ganda.
 */
class CopyeditingAssigner
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Akun yang boleh ditugaskan: aktif, peran Copy Editor aktif di jurnal naskah, dan bukan penulis
     * (pengirim atau co-author berakun).
     *
     * @return Builder<User>
     */
    public function candidates(Submission $submission): Builder
    {
        return User::query()
            ->where('users.is_active', true)
            ->whereKeyNot($submission->author_id)
            ->whereDoesntHave('contributions', fn ($query) => $query->where('submission_id', $submission->id))
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $submission->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', RoleSlug::CopyEditor->value)))
            ->orderBy('users.name');
    }

    /** Copy Editor tidak bisa diganti lagi begitu hasil sunting diunggah atau dikirim ke author. */
    public function isLocked(Submission $submission): bool
    {
        $copyediting = $submission->copyediting;

        if ($copyediting === null) {
            return false;
        }

        return $copyediting->sent_to_author_at !== null
            || $copyediting->status !== Copyediting::STATUS_ASSIGNED
            || $submission->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->exists();
    }

    /**
     * Menugaskan Copy Editor, atau menggantinya selama belum ada hasil sunting. Memilih Copy Editor
     * yang sama hanya memperbarui tenggat dan catatan.
     *
     * @throws CopyeditingBlockedException
     */
    public function assign(Submission $submission, User $actor, int $copyeditorId, ?Carbon $dueDate, ?string $notes): Copyediting
    {
        return DB::transaction(function () use ($submission, $actor, $copyeditorId, $dueDate, $notes): Copyediting {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardActor($locked, $actor);

            $copyeditor = $this->candidates($locked)->whereKey($copyeditorId)->first();
            if ($copyeditor === null) {
                throw new CopyeditingBlockedException('Copy Editor yang dipilih tidak dapat ditugaskan untuk naskah ini.', 'copyeditor_id');
            }

            $now = now();
            $dueDate ??= StageDueDate::for($locked->journal_id, DeadlineStage::Copyediting, $now);
            $notes       = filled($notes) ? trim($notes) : null;
            $copyediting = Copyediting::where('submission_id', $locked->id)->lockForUpdate()->first();

            if ($copyediting === null) {
                $copyediting = Copyediting::create([
                    'submission_id' => $locked->id,
                    'copyeditor_id' => $copyeditor->id,
                    'assigned_by'   => $actor->id,
                    'status'        => Copyediting::STATUS_ASSIGNED,
                    'due_date'      => $dueDate,
                    'notes'         => $notes,
                    'assigned_at'   => $now,
                ]);

                $this->log($locked, $actor, 'copyedit_assigned', $copyeditor, $copyediting);
                $this->notifier->copyEditorAssigned($locked, $copyeditor, $dueDate);

                return $copyediting;
            }

            if ($this->isLocked($locked->setRelation('copyediting', $copyediting))) {
                throw new CopyeditingBlockedException('Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.');
            }

            $changed  = $copyediting->copyeditor_id !== $copyeditor->id;
            $previous = $changed ? $copyediting->copyeditor : null;

            $copyediting->update([
                'copyeditor_id' => $copyeditor->id,
                'assigned_by'   => $actor->id,
                'due_date'      => $dueDate,
                'notes'         => $notes,
                'assigned_at'   => $changed ? $now : $copyediting->assigned_at,
            ]);

            if ($changed) {
                $this->log($locked, $actor, 'copyedit_reassigned', $copyeditor, $copyediting);
                $this->notifier->copyEditorAssigned($locked, $copyeditor, $dueDate);

                if ($previous !== null) {
                    $this->notifier->copyEditorReplaced($locked, $previous);
                }
            }

            return $copyediting;
        });
    }

    /**
     * @throws CopyeditingBlockedException
     */
    private function guardActor(Submission $submission, User $actor): void
    {
        $fresh = $actor->fresh();

        $isEic           = $fresh?->hasRole(RoleSlug::Eic, $submission->journal) ?? false;
        $isSectionEditor = $submission->section_editor_id === $actor->id
            && ($fresh?->hasRole(RoleSlug::SectionEditor, $submission->journal) ?? false);

        if ((! $isEic && ! $isSectionEditor) || $submission->isWrittenBy($actor)) {
            throw new CopyeditingBlockedException('Anda tidak berwenang menugaskan Copy Editor pada naskah ini.');
        }

        if ($submission->status !== SubmissionStatus::InCopyediting) {
            throw new CopyeditingBlockedException('Naskah ini tidak sedang dalam tahap copyediting.');
        }
    }

    private function log(Submission $submission, User $actor, string $action, User $copyeditor, Copyediting $copyediting): void
    {
        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $actor->id,
            'action'        => $action,
            'description'   => $copyeditor->name,
            'meta'          => ['copyeditor_id' => $copyeditor->id, 'copyediting_id' => $copyediting->id],
        ]);
    }
}
