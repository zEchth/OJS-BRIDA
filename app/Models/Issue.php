<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Edisi jurnal (volume, nomor, tahun). Kombinasi itu unik per jurnal. */
class Issue extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(IssueArticle::class)->orderBy('sequence')->orderBy('id');
    }

    /** Penamaan edisi, mis. "Vol. 3 No. 2 (2026)". */
    public function label(): string
    {
        return "Vol. {$this->volume} No. {$this->number} ({$this->year})";
    }

    /** URL sampul edisi, atau null bila belum diunggah (<x-issue-cover> lalu memakai sampul jurnal). */
    public function coverUrl(Journal $journal): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return route('journal.issue.cover', [$journal, $this]).'?v='.($this->updated_at?->timestamp ?? 0);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT     => 'Draf',
            self::STATUS_SCHEDULED => 'Terjadwal',
            self::STATUS_PUBLISHED => 'Terbit',
            self::STATUS_ARCHIVED  => 'Diarsipkan',
            default                => $this->status,
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_SCHEDULED => 'gold',
            self::STATUS_PUBLISHED => 'ok',
            default                => 'neutral',
        };
    }

    /** Identitas dan isi edisi hanya bisa diubah sebelum terbit. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SCHEDULED], true);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
