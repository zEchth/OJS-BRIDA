<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Announcement extends Model
{
    use HasFactory;

    protected $table = 'journal_announcements';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_pinned'    => 'boolean',
            'published_at' => 'datetime',
            'expires_at'   => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $announcement) {
            if (blank($announcement->slug)) {
                $announcement->slug = self::uniqueSlug($announcement->journal_id, (string) $announcement->title);
            }
        });
    }

    public static function uniqueSlug(int $journalId, string $title): string
    {
        $base = Str::limit(Str::slug($title) ?: 'pengumuman', 100, '');
        $slug = $base;
        $n    = 2;

        while (self::where('journal_id', $journalId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /** Tampil di publik: terbit, waktunya sudah tiba, dan belum kedaluwarsa. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Urutan publik: tersemat dulu, lalu terbaru. */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id');
    }

    /** @return 'draft'|'scheduled'|'published'|'expired' */
    public function status(): string
    {
        if (! $this->is_published || ! $this->published_at) {
            return 'draft';
        }

        if ($this->expires_at && $this->expires_at->lte(now())) {
            return 'expired';
        }

        return $this->published_at->gt(now()) ? 'scheduled' : 'published';
    }

    public function isVisible(): bool
    {
        return $this->status() === 'published';
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return route('journal.announcements.cover', [$this->journal, $this]).'?v='.($this->updated_at?->timestamp ?? 0);
    }

    public function excerpt(int $limit = 180): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $this->content)))), $limit);
    }
}
