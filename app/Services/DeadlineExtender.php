<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Perpanjangan tenggat oleh Section Editor atau EIC: tenggat review reviewer, revisi author, copyediting,
 * dan production. Satu transaksi dengan baris naskah terkunci. Tanggal baru wajib lebih lambat dari
 * tenggat saat ini dan tidak melewati batas perpanjangan tahap (`max_extension_days`, kosong = tanpa
 * batas); alasan wajib dan hanya terlihat staf editorial. Pengingat dihitung ulang sendiri karena
 * dedupnya berkunci pada tenggat.
 */
class DeadlineExtender
{
    public const TARGETS = ['review', 'revision', 'copyediting', 'production'];

    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @throws DeadlineExtensionBlockedException
     */
    public function extend(Submission $submission, User $actor, string $target, ?int $reviewId, Carbon $newDue, string $reason): void
    {
        DB::transaction(function () use ($submission, $actor, $target, $reviewId, $newDue, $reason): void {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardActor($locked, $actor);

            [$stage, $record, $old, $holder] = $this->resolve($locked, $target, $reviewId);

            $this->guardDates($locked, $stage, $old, $newDue);

            $this->apply($locked, $target, $record, $newDue);

            DB::table('deadline_extensions')->insert([
                'submission_id'  => $locked->id,
                'stage'          => $stage->value,
                'review_id'      => $record instanceof Review ? $record->id : null,
                'revision_id'    => $record instanceof SubmissionRevision ? $record->id : null,
                'copyediting_id' => $record instanceof Copyediting ? $record->id : null,
                'old_due_at'     => $old,
                'new_due_at'     => $newDue,
                'reason'         => $reason,
                'extended_by'    => $actor->id,
                'created_at'     => now(),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $actor->id,
                'action'        => 'deadline_extended',
                'description'   => "Tenggat {$stage->label()} diperpanjang. Alasan: {$reason}",
                'meta'          => ['stage' => $stage->value, 'old_due_at' => $old->toIso8601String(), 'new_due_at' => $newDue->toIso8601String()],
            ]);

            $this->notifier->deadlineExtended($locked, $stage, $newDue, $actor, $holder);
        });
    }

    /** Pelaku harus EIC aktif atau Section Editor yang bertugas, bukan penulis naskah, dan naskah masih berjalan. */
    private function guardActor(Submission $submission, User $actor): void
    {
        $fresh = $actor->fresh();

        if ($fresh === null || ! $fresh->can('extendDeadline', $submission)) {
            throw new DeadlineExtensionBlockedException('Anda tidak berhak memperpanjang tenggat naskah ini.');
        }
    }

    /**
     * @return array{0: DeadlineStage, 1: Review|SubmissionRevision|Copyediting|Submission, 2: Carbon, 3: User|null}
     */
    private function resolve(Submission $submission, string $target, ?int $reviewId): array
    {
        return match ($target) {
            'review'      => $this->resolveReview($submission, $reviewId),
            'revision'    => $this->resolveRevision($submission),
            'copyediting' => $this->resolveCopyediting($submission),
            'production'  => $this->resolveProduction($submission),
            default       => throw new DeadlineExtensionBlockedException('Tenggat yang dipilih tidak dikenal.', 'target'),
        };
    }

    private function resolveReview(Submission $submission, ?int $reviewId): array
    {
        $review = $reviewId === null ? null : Review::query()
            ->whereKey($reviewId)
            ->where('status', Review::STATUS_ACCEPTED)
            ->whereHas('round', fn ($round) => $round->where('submission_id', $submission->id)->where('status', ReviewRound::STATUS_OPEN))
            ->lockForUpdate()
            ->first();

        if ($submission->status !== SubmissionStatus::InReview || $review === null || $review->deadline === null) {
            throw new DeadlineExtensionBlockedException('Tenggat review ini tidak dapat diperpanjang.', 'new_due_date');
        }

        return [DeadlineStage::Review, $review, $review->deadline, $review->reviewer];
    }

    private function resolveRevision(Submission $submission): array
    {
        $revision = $submission->status === SubmissionStatus::RevisionRequired
            ? $submission->revisions()->where('status', SubmissionRevision::STATUS_AWAITING_AUTHOR)->lockForUpdate()->latest('id')->first()
            : null;

        if ($revision === null || $revision->due_date === null) {
            throw new DeadlineExtensionBlockedException('Tenggat revisi ini tidak dapat diperpanjang.', 'new_due_date');
        }

        return [DeadlineStage::Revision, $revision, $revision->due_date, $submission->author];
    }

    private function resolveCopyediting(Submission $submission): array
    {
        $task = $submission->status === SubmissionStatus::InCopyediting
            ? $submission->copyediting()->whereIn('status', [Copyediting::STATUS_ASSIGNED, Copyediting::STATUS_IN_PROGRESS])->lockForUpdate()->first()
            : null;

        if ($task === null || $task->due_date === null) {
            throw new DeadlineExtensionBlockedException('Tenggat copyediting ini tidak dapat diperpanjang.', 'new_due_date');
        }

        return [DeadlineStage::Copyediting, $task, $task->due_date, $task->copyeditor];
    }

    private function resolveProduction(Submission $submission): array
    {
        if ($submission->status !== SubmissionStatus::InProduction || $submission->due_at === null) {
            throw new DeadlineExtensionBlockedException('Tenggat production ini tidak dapat diperpanjang.', 'new_due_date');
        }

        return [DeadlineStage::Production, $submission, $submission->due_at, null];
    }

    private function guardDates(Submission $submission, DeadlineStage $stage, Carbon $old, Carbon $newDue): void
    {
        if ($newDue->lte($old)) {
            throw new DeadlineExtensionBlockedException('Tanggal baru harus lebih lambat dari tenggat saat ini.', 'new_due_date');
        }

        $max = DB::table('journal_stage_deadlines')
            ->where('journal_id', $submission->journal_id)
            ->where('stage', $stage->value)
            ->value('max_extension_days');

        if ($max !== null && (int) ceil($old->floatDiffInDays($newDue)) > (int) $max) {
            throw new DeadlineExtensionBlockedException("Perpanjangan maksimal {$max} hari sekali perpanjang untuk tahap {$stage->label()}.", 'new_due_date');
        }
    }

    private function apply(Submission $submission, string $target, Review|SubmissionRevision|Copyediting|Submission $record, Carbon $newDue): void
    {
        match ($target) {
            'review'      => $record->update(['deadline' => $newDue]),
            'revision'    => $record->update(['due_date' => $newDue]),
            'copyediting' => $record->update(['due_date' => $newDue]),
            'production'  => null,
        };

        // Tahap review: tenggat naskah = tenggat reviewer terdekat yang masih berjalan, agar label dan kartu "Terlambat" sejalan
        if ($target === 'review' && $submission->current_stage === DeadlineStage::Review->value) {
            $earliest = Review::query()
                ->where('review_round_id', $record->review_round_id)
                ->where('status', Review::STATUS_ACCEPTED)
                ->min('deadline');

            $submission->update(['due_at' => $earliest]);
        }

        // Tenggat tahap di naskah mengikuti, agar label dan kartu "Terlambat" sejalan
        if (in_array($target, ['revision', 'copyediting', 'production'], true)) {
            $submission->update(['due_at' => $newDue]);
        }
    }
}
