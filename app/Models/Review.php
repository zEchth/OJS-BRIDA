<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Undangan dan isi review satu reviewer pada satu ronde. `comments_to_editor` rahasia:
 * tidak pernah ditampilkan ke author.
 */
class Review extends Model
{
    use HasFactory;

    public const STATUS_INVITED = 'invited';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const RECOMMENDATIONS = ['accept', 'minor_revision', 'major_revision', 'reject'];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invited_at'        => 'datetime',
            'response_due_at'   => 'datetime',
            'responded_at'      => 'datetime',
            'deadline'          => 'datetime',
            'submitted_at'      => 'datetime',
            'forward_to_author' => 'boolean',
        ];
    }

    /**
     * Review milik reviewer ini di jurnal itu dengan status tertentu, pada naskah yang masih dalam review
     * di ronde yang terbuka. Dipakai halaman Undangan, Review Berjalan, dan dasbor reviewer.
     *
     * @param  Builder<Review>  $query
     * @return Builder<Review>
     */
    public function scopeLiveFor(Builder $query, User $reviewer, Journal $journal, string $status): Builder
    {
        return $query->where('reviews.reviewer_id', $reviewer->id)
            ->where('reviews.status', $status)
            ->liveIn($journal);
    }

    /**
     * Review di jurnal ini pada naskah yang masih dalam review di ronde yang terbuka.
     *
     * @param  Builder<Review>  $query
     * @return Builder<Review>
     */
    public function scopeLiveIn(Builder $query, Journal $journal): Builder
    {
        return $query->whereHas('round', fn (Builder $round) => $round
            ->where('status', ReviewRound::STATUS_OPEN)
            ->whereHas('submission', fn (Builder $submission) => $submission
                ->where('journal_id', $journal->id)
                ->where('status', SubmissionStatus::InReview->value)));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_INVITED   => 'Menunggu jawaban',
            self::STATUS_ACCEPTED  => 'Diterima',
            self::STATUS_DECLINED  => 'Ditolak',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default                => $this->status,
        };
    }

    public function recommendationLabel(): ?string
    {
        return match ($this->recommendation) {
            'accept'         => 'Terima',
            'minor_revision' => 'Revisi minor',
            'major_revision' => 'Revisi major',
            'reject'         => 'Tolak',
            default          => $this->recommendation,
        };
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(ReviewRound::class, 'review_round_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ReviewRevision::class)->orderBy('version_number');
    }

    /**
     * Lampiran yang berlaku sekarang. Sebelum review dikirim: semua lampiran draft. Sesudahnya: yang
     * tercantum di versi terbaru (lampiran yang dihapus tetap ada di tabel dan S3 untuk riwayat).
     *
     * @return Collection<int, SubmissionFile>
     */
    public function currentFiles(): Collection
    {
        if ($this->status !== self::STATUS_COMPLETED) {
            return $this->files->sortBy('id')->values();
        }

        $ids = collect($this->revisions->last()?->files ?? [])->pluck('id')->all();

        return $this->files->whereIn('id', $ids)->sortBy('id')->values();
    }

    /** Apakah berkas ini pernah tercantum di salah satu versi review yang sudah dikirim. */
    public function wasSubmittedWith(SubmissionFile $file): bool
    {
        return $this->revisions->contains(fn (ReviewRevision $revision) => collect($revision->files ?? [])->pluck('id')->contains($file->id));
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class);
    }
}
