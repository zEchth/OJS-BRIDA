<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Wita;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pengingat tenggat tahap. Memindai semua tenggat yang sedang berjalan, lalu mengirim notifikasi
 * in-app dan email (jenis deadline_reminder) ke pemegang tindakan: sebelum tenggat (sejumlah
 * reminder_days_before) dan berulang setelah terlambat (tiap overdue_reminder_every_days). Pengelola
 * (Section Editor, atau EIC bila pemegangnya Section Editor) ikut diberi tahu hanya saat terlambat.
 *
 * Idempoten: setiap pengingat dicatat di reminder_logs berkunci naskah, penerima, tahap, dan tenggat,
 * sehingga perpanjangan (tenggat berubah) memulai hitungan baru dan menjalankan ulang tidak mengirim ganda.
 * Tidak ada penegakan; naskah tidak pernah berubah status karena terlambat.
 */
class DeadlineReminderSender
{
    private const DEFAULT_REMINDER_DAYS = 3;

    private const DEFAULT_REPEAT_DAYS = 2;

    private Carbon $now;

    /** @var array<string, object|null> */
    private array $configs = [];

    /** @var array<int, Collection<int, User>> */
    private array $eics = [];

    /**
     * Mengirim semua pengingat yang jatuh tempo pada saat ini.
     *
     * @return int jumlah pengingat yang dikirim
     */
    public function run(?Carbon $now = null): int
    {
        $this->now     = $now ?? now();
        $this->configs = [];
        $this->eics    = [];
        $sent          = 0;

        foreach ($this->deadlines() as $deadline) {
            $config = $this->config($deadline['submission']->journal_id, $deadline['stage']);

            if ($config !== null && ! $config->is_active) {
                continue;
            }

            $reminderDays = $config !== null ? (int) $config->reminder_days_before : self::DEFAULT_REMINDER_DAYS;
            $repeatDays   = $config !== null ? (int) $config->overdue_reminder_every_days : self::DEFAULT_REPEAT_DAYS;

            foreach ($deadline['holders'] as $holder) {
                $sent += $this->remind($deadline, $holder, true, $reminderDays, $repeatDays);
            }

            if ($this->now->gte($deadline['due'])) {
                foreach ($deadline['managers'] as $manager) {
                    $sent += $this->remind($deadline, $manager, false, $reminderDays, $repeatDays);
                }
            }
        }

        return $sent;
    }

    /**
     * @param  array{submission: Submission, stage: DeadlineStage, due: Carbon, holders: Collection<int, User>, managers: Collection<int, User>}  $deadline
     */
    private function remind(array $deadline, User $recipient, bool $isHolder, int $reminderDays, int $repeatDays): int
    {
        $due   = $deadline['due'];
        $stage = $deadline['stage'];

        if (! $recipient->is_active) {
            return 0;
        }

        $logs = DB::table('reminder_logs')
            ->where('submission_id', $deadline['submission']->id)
            ->where('user_id', $recipient->id)
            ->where('stage', $stage->value)
            ->where('due_at', $due);

        if ($this->now->lt($due)) {
            $type = 'before_due';

            $withinWindow = $reminderDays > 0 && $this->now->gte($due->copy()->subDays($reminderDays));

            if (! $withinWindow || (clone $logs)->where('reminder_type', $type)->exists()) {
                return 0;
            }
        } else {
            $type = 'overdue';
            $last = (clone $logs)->where('reminder_type', $type)->max('sent_at');

            // 0 = tidak diulang: satu pengingat terlambat saja untuk tenggat yang sama
            if ($last !== null && ($repeatDays === 0 || Carbon::parse($last)->gt($this->now->copy()->subDays($repeatDays)))) {
                return 0;
            }
        }

        DB::transaction(function () use ($deadline, $recipient, $isHolder, $type, $stage, $due) {
            DB::table('reminder_logs')->insert([
                'submission_id' => $deadline['submission']->id,
                'user_id'       => $recipient->id,
                'stage'         => $stage->value,
                'reminder_type' => $type,
                'channel'       => 'email',
                'due_at'        => $due,
                'sent_at'       => $this->now,
            ]);

            [$title, $message] = $this->text($deadline, $recipient, $isHolder, $type);

            UserNotification::create([
                'user_id'       => $recipient->id,
                'submission_id' => $deadline['submission']->id,
                'type'          => 'deadline_reminder',
                'title'         => $title,
                'message'       => $message,
            ]);
        });

        return 1;
    }

    /**
     * Teks untuk pemegang tindakan menyebut tenggatnya; teks untuk pengelola menyebut siapa yang terlambat.
     * Tidak pernah memuat identitas author kepada reviewer (hanya ID dan judul naskah).
     *
     * @param  array{submission: Submission, stage: DeadlineStage, due: Carbon, holders: Collection<int, User>, managers: Collection<int, User>}  $deadline
     * @return array{0: string, 1: string}
     */
    private function text(array $deadline, User $recipient, bool $isHolder, string $type): array
    {
        $submission = $deadline['submission'];
        $label      = $deadline['stage']->label();
        $date       = Wita::date($deadline['due']);
        $subject    = "{$submission->display_id}: {$submission->display_title}";

        if (! $isHolder) {
            $names = $deadline['holders']->pluck('name')->implode(', ');

            return ["Tahap {$label} terlambat", "{$subject}. Tenggat {$date} terlewat. Penanggung jawab: {$names}."];
        }

        return $type === 'before_due'
            ? ["Tenggat {$label} segera tiba", "{$subject}. Tenggat {$date}."]
            : ["Tenggat {$label} terlewat", "{$subject}. Tenggat {$date} sudah lewat."];
    }

    /**
     * Semua tenggat berjalan beserta pemegang tindakan dan pengelolanya.
     *
     * @return list<array{submission: Submission, stage: DeadlineStage, due: Carbon, holders: Collection<int, User>, managers: Collection<int, User>}>
     */
    private function deadlines(): array
    {
        return [
            ...$this->reviewDeadlines(),
            ...$this->revisionDeadlines(),
            ...$this->copyeditingDeadlines(),
            ...$this->stageDeadlines(),
        ];
    }

    /** Undangan reviewer (batas jawab) dan review diterima (batas kirim). */
    private function reviewDeadlines(): array
    {
        $reviews = Review::query()
            ->whereIn('status', [Review::STATUS_INVITED, Review::STATUS_ACCEPTED])
            ->whereHas('round', fn ($round) => $round
                ->where('status', ReviewRound::STATUS_OPEN)
                ->whereHas('submission', fn ($submission) => $this->liveSubmission($submission, [SubmissionStatus::InReview])))
            ->with(['reviewer', 'round.submission.journal', 'round.submission.sectionEditor'])
            ->get();

        $items = [];

        foreach ($reviews as $review) {
            $invited = $review->status === Review::STATUS_INVITED;
            $due     = $invited ? $review->response_due_at : $review->deadline;

            if ($due === null || $review->reviewer === null) {
                continue;
            }

            $submission = $review->round->submission;

            $items[] = [
                'submission' => $submission,
                'stage'      => $invited ? DeadlineStage::ReviewerResponse : DeadlineStage::Review,
                'due'        => $due,
                'holders'    => collect([$review->reviewer]),
                'managers'   => $this->editorsOf($submission),
            ];
        }

        return $items;
    }

    /** Revisi yang menunggu author. */
    private function revisionDeadlines(): array
    {
        $revisions = SubmissionRevision::query()
            ->where('status', SubmissionRevision::STATUS_AWAITING_AUTHOR)
            ->whereNotNull('due_date')
            ->whereHas('submission', fn ($submission) => $this->liveSubmission($submission, [SubmissionStatus::RevisionRequired]))
            ->with(['submission.journal', 'submission.sectionEditor', 'submission.author'])
            ->get();

        return $revisions->filter(fn (SubmissionRevision $revision) => $revision->submission->author !== null)
            ->map(fn (SubmissionRevision $revision) => [
                'submission' => $revision->submission,
                'stage'      => DeadlineStage::Revision,
                'due'        => $revision->due_date,
                'holders'    => collect([$revision->submission->author]),
                'managers'   => $this->editorsOf($revision->submission),
            ])->values()->all();
    }

    /** Copyediting: Copy Editor saat menyusun atau memperbaiki; Section Editor saat menunggu ditutup. */
    private function copyeditingDeadlines(): array
    {
        $tasks = Copyediting::query()
            ->whereIn('status', [Copyediting::STATUS_ASSIGNED, Copyediting::STATUS_IN_PROGRESS])
            ->whereNotNull('due_date')
            ->whereHas('submission', fn ($submission) => $this->liveSubmission($submission, [SubmissionStatus::InCopyediting]))
            ->with(['copyeditor', 'submission.journal', 'submission.sectionEditor'])
            ->get();

        $items = [];

        foreach ($tasks as $task) {
            $submission = $task->submission;
            $editors    = $this->editorsOf($submission);

            [$holders, $managers] = match ($task->phase()) {
                Copyediting::PHASE_DRAFTING, Copyediting::PHASE_CORRECTING => [collect([$task->copyeditor])->filter(), $editors],
                Copyediting::PHASE_AWAITING_CLOSE                          => [$editors, $this->managersOfEditors($submission)],
                default                                                    => [collect(), collect()],
            };

            if ($holders->isEmpty()) {
                continue;
            }

            $items[] = [
                'submission' => $submission,
                'stage'      => DeadlineStage::Copyediting,
                'due'        => $task->due_date,
                'holders'    => $holders,
                'managers'   => $managers,
            ];
        }

        return $items;
    }

    /** Tahap yang tenggatnya disimpan di naskah: milik EIC atau Section Editor. */
    private function stageDeadlines(): array
    {
        $stages = [
            DeadlineStage::Screening->value        => 'eic',
            DeadlineStage::EicDecision->value      => 'eic',
            DeadlineStage::EditorAssignment->value => 'se',
            DeadlineStage::EditorEvaluation->value => 'se',
            DeadlineStage::RevisionCheck->value    => 'se',
            DeadlineStage::Production->value       => 'se',
        ];

        $submissions = Submission::query()
            ->whereIn('status', SubmissionStatus::active())
            ->whereIn('current_stage', array_keys($stages))
            ->whereNotNull('due_at')
            ->whereHas('journal', fn ($journal) => $journal->where('status', Journal::STATUS_ACTIVE))
            ->with(['journal', 'sectionEditor'])
            ->get();

        $items = [];

        foreach ($submissions as $submission) {
            $holders  = $stages[$submission->current_stage] === 'eic' ? $this->eicsOf($submission) : $this->editorsOf($submission);
            $managers = $stages[$submission->current_stage] === 'eic' ? collect() : $this->managersOfEditors($submission);

            if ($holders->isEmpty()) {
                continue;
            }

            $items[] = [
                'submission' => $submission,
                'stage'      => DeadlineStage::from($submission->current_stage),
                'due'        => $submission->due_at,
                'holders'    => $holders,
                'managers'   => $managers,
            ];
        }

        return $items;
    }

    /**
     * @param  list<SubmissionStatus>  $statuses
     */
    private function liveSubmission($query, array $statuses): void
    {
        $query->whereIn('status', array_map(fn (SubmissionStatus $status) => $status->value, $statuses))
            ->whereHas('journal', fn ($journal) => $journal->where('status', Journal::STATUS_ACTIVE));
    }

    /** Section Editor naskah yang masih berwenang; bila kosong atau perannya dicabut, EIC aktif jurnalnya agar naskah tidak macet. */
    private function editorsOf(Submission $submission): Collection
    {
        $editor = $submission->activeSectionEditor();

        return $editor !== null ? collect([$editor]) : $this->eicsOf($submission);
    }

    /** Bila pemegangnya Section Editor, EIC yang mengawasi; bila pemegangnya sudah EIC, tidak ada lagi. */
    private function managersOfEditors(Submission $submission): Collection
    {
        return $submission->activeSectionEditor() !== null ? $this->eicsOf($submission) : collect();
    }

    /** EIC aktif jurnal naskah, kecuali EIC yang penulis naskah itu. */
    private function eicsOf(Submission $submission): Collection
    {
        $this->eics[$submission->journal_id] ??= User::query()
            ->where('is_active', true)
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $submission->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', 'eic')))
            ->get();

        return $this->eics[$submission->journal_id]->reject(fn (User $eic) => $submission->isWrittenBy($eic))->values();
    }

    private function config(int $journalId, DeadlineStage $stage): ?object
    {
        return $this->configs["{$journalId}.{$stage->value}"] ??= DB::table('journal_stage_deadlines')
            ->where('journal_id', $journalId)
            ->where('stage', $stage->value)
            ->first();
    }
}
