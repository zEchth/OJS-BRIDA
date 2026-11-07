<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu ronde review sebuah naskah. Ronde 1 dibuat bersama undangan reviewer pertama. */
class ReviewRound extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /**
     * Revisi author yang memicu ronde ini (ronde ulang): revisi terakhir yang diperiksa dengan hasil
     * "perlu review ulang" pada atau sebelum ronde dimulai. Ronde pertama tidak punya revisi pemicu.
     */
    public function triggeringRevision(): ?SubmissionRevision
    {
        if ($this->started_at === null) {
            return null;
        }

        return SubmissionRevision::query()
            ->where('submission_id', $this->submission_id)
            ->where('status', SubmissionRevision::STATUS_CHECKED)
            ->where('needs_re_review', true)
            ->where('checked_at', '<=', $this->started_at)
            ->latest('revision_number')
            ->first();
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(EditorRecommendation::class);
    }
}
