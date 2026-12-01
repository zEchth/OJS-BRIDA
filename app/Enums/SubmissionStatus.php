<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Draft             = 'draft';
    case Submitted         = 'submitted';
    case ReturnedForFix    = 'returned_for_fix';
    case DeskRejected      = 'desk_rejected';
    case InReview          = 'in_review';
    case AwaitingDecision  = 'awaiting_decision';
    case Rejected          = 'rejected';
    case RevisionRequired  = 'revision_required';
    case RevisionSubmitted = 'revision_submitted';
    case InCopyediting     = 'in_copyediting';
    case InProduction      = 'in_production';
    case Scheduled         = 'scheduled';
    case Published         = 'published';
    case Withdrawn         = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Draft             => 'Draft',
            self::Submitted         => 'Submitted',
            self::ReturnedForFix    => 'Perlu perbaikan berkas',
            self::DeskRejected      => 'Ditolak (desk reject)',
            self::InReview          => 'Dalam review',
            self::AwaitingDecision  => 'Menunggu keputusan',
            self::Rejected          => 'Ditolak',
            self::RevisionRequired  => 'Perlu revisi',
            self::RevisionSubmitted => 'Revisi dikirim',
            self::InCopyediting     => 'Copyediting',
            self::InProduction      => 'Produksi',
            self::Scheduled         => 'Terjadwal',
            self::Published         => 'Terbit',
            self::Withdrawn         => 'Ditarik',
        };
    }

    /** Warna badge, sesuai tabel di docs/UI.md */
    public function tone(): string
    {
        return match ($this) {
            self::Draft, self::Withdrawn                                    => 'neutral',
            self::Submitted, self::Published                                => 'ok',
            self::InReview, self::AwaitingDecision, self::RevisionSubmitted => 'gold',
            self::RevisionRequired, self::ReturnedForFix                    => 'warn',
            self::InCopyediting, self::InProduction, self::Scheduled        => 'navy',
            self::DeskRejected, self::Rejected                              => 'bad',
        };
    }

    /**
     * Alur transisi (sesuai diagram alur editorial).
     * Author boleh menarik naskah (Withdrawn) di semua status sebelum diterima (lihat canBeWithdrawnByAuthor).
     * Sejak InCopyediting, naskah tidak bisa ditarik author; EIC dan Admin Jurnal bisa menghentikannya
     * (Withdrawn juga, lihat canBeTerminated). Artikel Published tidak bisa dihentikan.
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Draft             => [self::Submitted, self::Withdrawn],
            self::Submitted         => [self::InReview, self::DeskRejected, self::ReturnedForFix, self::Withdrawn],
            self::ReturnedForFix    => [self::Submitted, self::DeskRejected, self::Withdrawn],
            self::InReview          => [self::AwaitingDecision, self::Rejected, self::RevisionRequired, self::InCopyediting, self::Withdrawn],
            self::AwaitingDecision  => [self::Rejected, self::RevisionRequired, self::InCopyediting, self::Withdrawn],
            self::RevisionRequired  => [self::RevisionSubmitted, self::Withdrawn],
            self::RevisionSubmitted => [self::InReview, self::AwaitingDecision, self::Withdrawn],
            self::InCopyediting     => [self::InProduction, self::Withdrawn],
            self::InProduction      => [self::Scheduled, self::Published, self::Withdrawn],
            self::Scheduled         => [self::Published, self::InProduction, self::Withdrawn],
            default                 => [],
        };
    }

    /** Naskah yang masih bisa ditarik author: belum diterima (draft ikut, tetapi draft dihapus, bukan ditarik). */
    public function canBeWithdrawnByAuthor(): bool
    {
        return in_array($this, [self::Draft, self::Submitted, self::ReturnedForFix, self::InReview, self::AwaitingDecision, self::RevisionRequired, self::RevisionSubmitted], true);
    }

    /** Naskah yang sudah diterima tetapi belum terbit: boleh dihentikan EIC atau Admin Jurnal. */
    public function canBeTerminated(): bool
    {
        return in_array($this, self::terminable(), true);
    }

    /**
     * @return list<self>
     */
    public static function terminable(): array
    {
        return [self::InCopyediting, self::InProduction, self::Scheduled];
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }

    /**
     * Naskah yang masih berjalan di jurnal: bukan draft dan bukan status akhir.
     *
     * @return list<string>
     */
    public static function active(): array
    {
        return array_values(array_map(
            fn (self $status) => $status->value,
            array_filter(self::cases(), fn (self $status) => $status !== self::Draft && ! $status->isFinal())
        ));
    }

    /**
     * Naskah berjalan yang belum diterima (masih dalam proses editorial sebelum copyediting).
     * Diturunkan dari aturan penarikan author: naskah yang belum diterima adalah naskah yang masih bisa ditarik author.
     *
     * @return list<string>
     */
    public static function pipeline(): array
    {
        return array_values(array_filter(
            self::active(),
            fn (string $status) => self::from($status)->canBeWithdrawnByAuthor()
        ));
    }
}
