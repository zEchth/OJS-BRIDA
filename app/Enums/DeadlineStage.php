<?php

namespace App\Enums;

enum DeadlineStage: string
{
    case Screening        = 'screening';
    case EditorAssignment = 'editor_assignment';
    case ReviewerResponse = 'reviewer_response';
    case Review           = 'review';
    case EditorEvaluation = 'editor_evaluation';
    case EicDecision      = 'eic_decision';
    case Revision         = 'revision';
    case RevisionCheck    = 'revision_check';
    case Copyediting      = 'copyediting';
    case Production       = 'production';

    public function label(): string
    {
        return match ($this) {
            self::Screening        => 'Screening',
            self::EditorAssignment => 'Penugasan Editor',
            self::ReviewerResponse => 'Respons Reviewer',
            self::Review           => 'Review',
            self::EditorEvaluation => 'Evaluasi Editor',
            self::EicDecision      => 'Keputusan EIC',
            self::Revision         => 'Revisi Author',
            self::RevisionCheck    => 'Pemeriksaan Revisi',
            self::Copyediting      => 'Copyediting',
            self::Production       => 'Produksi',
        };
    }

    /** Durasi bawaan (hari) saat jurnal baru dibuat. Bisa diubah Admin Jurnal. */
    public function defaultDays(): int
    {
        return match ($this) {
            self::Screening, self::EditorAssignment => 3,
            self::ReviewerResponse, self::EditorEvaluation,
            self::EicDecision, self::RevisionCheck  => 7,
            self::Review                            => 21,
            self::Revision                          => 30,
            self::Copyediting, self::Production     => 14,
        };
    }
}