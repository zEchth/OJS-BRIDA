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

    /** Hanya catatan terbaru tiap jurnal (yang menentukan status akreditasi jurnal itu). */
    public function scopeLatestPerJournal(Builder $query): Builder
    {
        return $query->whereIn('id', fn ($sub) => $sub->from('journal_accreditations')->selectRaw('max(id)')->groupBy('journal_id'));
    }

    /** Menyaring menurut status() di SQL; harus dipakai bersama scopeLatestPerJournal. */
    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        $today    = now()->toDateString();
        $soonEnds = now()->addDays(self::EXPIRING_DAYS)->toDateString();

        return match ($status) {
            'expired'    => $query->where('valid_until', '<', $today),
            'expiring'   => $query->whereBetween('valid_until', [$today, $soonEnds]),
            'incomplete' => $query
                ->where(fn (Builder $q) => $q->whereNull('sk_number')->orWhere('sk_number', '')->orWhereNull('valid_until'))
                ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', $soonEnds)),
            default => $query->whereRaw('1 = 0'),
        };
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

    /** Nomor SK atau tanggal berakhir belum diisi (umumnya data lama hasil migrasi). */
    public function isIncomplete(): bool
    {
        return blank($this->sk_number) || $this->valid_until === null;
    }

    /**
     * Status untuk penanda dan peringatan: expired, expiring, incomplete, atau valid.
     *
     * @return 'expired'|'expiring'|'incomplete'|'valid'
     */
    public function status(): string
    {
        return match (true) {
            $this->isExpired()      => 'expired',
            $this->isExpiringSoon() => 'expiring',
            $this->isIncomplete()   => 'incomplete',
            default                 => 'valid',
        };
    }

    public function daysLeft(): ?int
    {
        return $this->valid_until === null ? null : (int) today()->diffInDays($this->valid_until, false);
    }
}
