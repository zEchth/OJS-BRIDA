<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\SubmissionLog;

/**
 * Posisi naskah pada alur editorial untuk pelacak progres di bagian atas halaman detail.
 * Tahap diturunkan dari log perubahan status; bila alur mundur (mis. revisi major memicu review ulang),
 * tahap yang ditinggalkan ditandai `abandoned` agar bisa digambar pudar dengan panah putus-putus.
 */
class SubmissionProgress
{
    /** @var list<array{key: string, label: string, statuses: list<SubmissionStatus>, icon: string}> */
    public const STAGES = [
        ['key' => 'submitted', 'label' => 'Dikirim', 'statuses' => [SubmissionStatus::Submitted, SubmissionStatus::ReturnedForFix], 'icon' => 'send'],
        ['key' => 'review', 'label' => 'Review', 'statuses' => [SubmissionStatus::InReview], 'icon' => 'messages-square'],
        ['key' => 'decision', 'label' => 'Keputusan', 'statuses' => [SubmissionStatus::AwaitingDecision], 'icon' => 'scale'],
        ['key' => 'revision', 'label' => 'Revisi', 'statuses' => [SubmissionStatus::RevisionRequired, SubmissionStatus::RevisionSubmitted], 'icon' => 'file-pen'],
        ['key' => 'copyediting', 'label' => 'Copyediting', 'statuses' => [SubmissionStatus::InCopyediting], 'icon' => 'pen-line'],
        ['key' => 'production', 'label' => 'Produksi', 'statuses' => [SubmissionStatus::InProduction, SubmissionStatus::Scheduled], 'icon' => 'layers'],
        ['key' => 'published', 'label' => 'Terbit', 'statuses' => [SubmissionStatus::Published], 'icon' => 'book-open'],
    ];

    /**
     * @return array{
     *     stages: list<array{key: string, label: string, icon: string, state: string, note: ?string}>,
     *     current: int,
     *     rollbackFrom: ?int,
     *     rollbackLabel: ?string,
     *     terminal: ?array{label: string, tone: string}
     * }
     */
    public static function for(Submission $submission): array
    {
        $status = $submission->status;

        $path = [];
        $logs = SubmissionLog::where('submission_id', $submission->id)->orderBy('id')->get(['from_status', 'to_status']);
        foreach ($logs as $log) {
            foreach ([$log->from_status, $log->to_status] as $value) {
                $enum = $value ? SubmissionStatus::tryFrom($value) : null;
                if ($enum !== null && end($path) !== $enum) {
                    $path[] = $enum;
                }
            }
        }
        if (end($path) !== $status) {
            $path[] = $status;
        }

        $terminal = match ($status) {
            SubmissionStatus::Rejected, SubmissionStatus::DeskRejected => ['label' => $status->label(), 'tone' => 'bad'],
            SubmissionStatus::Withdrawn                                => ['label' => 'Ditarik', 'tone' => 'neutral'],
            default                                                    => null,
        };

        $positions = [];
        foreach ($path as $step) {
            $index = self::indexOf($step);
            if ($index !== null) {
                $positions[] = $index;
            }
        }

        $current  = $positions === [] ? 0 : ($terminal !== null ? (int) end($positions) : (self::indexOf($status) ?? (int) end($positions)));
        $furthest = $positions === [] ? $current : max($positions);
        $rollback = $terminal === null && $furthest > $current;
        $rounds   = $submission->reviewRounds()->count();

        $stages = [];
        foreach (self::STAGES as $index => $stage) {
            $state = match (true) {
                $terminal === null && $index === $current             => 'current',
                $rollback && $index > $current && $index <= $furthest => 'abandoned',
                $index < $current                                     => 'done',
                $terminal !== null && $index === $current             => 'stopped',
                default                                               => 'upcoming',
            };

            $note = match (true) {
                $stage['key'] === 'review' && $rounds > 1                                     => 'Ronde '.$rounds,
                $stage['key'] === 'revision' && $state === 'current'                          => $status->label(),
                $status === SubmissionStatus::ReturnedForFix && $stage['key'] === 'submitted' => $status->label(),
                default                                                                       => null,
            };

            $stages[] = ['key' => $stage['key'], 'label' => $stage['label'], 'icon' => $stage['icon'], 'state' => $state, 'note' => $note];
        }

        return [
            'stages'        => $stages,
            'current'       => $current,
            'rollbackFrom'  => $rollback ? $furthest : null,
            'rollbackLabel' => $rollback ? 'Kembali ke '.self::STAGES[$current]['label'].' dari '.self::STAGES[$furthest]['label'] : null,
            'terminal'      => $terminal,
        ];
    }

    private static function indexOf(SubmissionStatus $status): ?int
    {
        foreach (self::STAGES as $index => $stage) {
            if (in_array($status, $stage['statuses'], true)) {
                return $index;
            }
        }

        return null;
    }
}
