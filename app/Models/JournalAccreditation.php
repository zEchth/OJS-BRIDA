<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu catatan akreditasi SINTA milik jurnal. Perubahan peringkat atau nomor SK menambah baris baru
 * (riwayat terjaga); baris terbaru yang masih berlaku adalah akreditasi yang tampil di publik.
 */
class JournalAccreditation extends Model
{
    use HasFactory;

    /** Pengingat di panel pengelola: akreditasi dianggap segera berakhir bila sisa harinya sebanyak ini. */
    public const EXPIRING_DAYS = 90;

    /** Domain resmi SINTA (nama lama ikut diterima karena tautan lama masih beredar). */
    public const SINTA_HOSTS = ['sinta.kemdiktisaintek.go.id', 'sinta.kemdikbud.go.id', 'sinta.ristekbrin.go.id', 'sinta.ristekdikti.go.id'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'rank'        => 'integer',
            'valid_from'  => 'date',
            'valid_until' => 'date',
        ];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /** Yang berlaku hari ini: sudah mulai (atau tanpa tanggal mulai) dan belum lewat tanggal berakhir. */
    public function scopeCurrent(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where(fn (Builder $q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $today))
            ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $today));
    }

    public function getLabelAttribute(): string
    {
        return 'SINTA '.$this->rank;
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->lt(today());
    }

    public function isExpiringSoon(): bool
    {
        return ! $this->isExpired()
            && $this->valid_until !== null
            && $this->valid_until->lte(today()->addDays(self::EXPIRING_DAYS));
    }

    public function daysLeft(): ?int
    {
        return $this->valid_until === null ? null : (int) today()->diffInDays($this->valid_until, false);
    }
}
