<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
            'invited_at'      => 'datetime',
            'response_due_at' => 'datetime',
            'responded_at'    => 'datetime',
            'deadline'        => 'datetime',
            'submitted_at'    => 'datetime',
        ];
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
            'major_revision' => 'Revisi mayor',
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

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class);
    }
}
