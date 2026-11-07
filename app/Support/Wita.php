<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Tampilan waktu untuk pengguna dalam WITA (Asia/Makassar, UTC+8).
 * Basis data dan konfigurasi aplikasi tetap UTC; konversi hanya terjadi saat ditampilkan.
 * Format yang memuat jam (H) otomatis diberi akhiran " WITA".
 */
class Wita
{
    public const TIMEZONE = 'Asia/Makassar';

    /**
     * @param  DateTimeInterface|string|null  $moment  Waktu yang disimpan (UTC); null menghasilkan null.
     */
    public static function format(DateTimeInterface|string|null $moment, string $format = 'j M Y H.i'): ?string
    {
        if ($moment === null || $moment === '') {
            return null;
        }

        $local = Carbon::parse($moment)->setTimezone(self::TIMEZONE)->translatedFormat($format);

        return str_contains($format, 'H') || str_contains($format, 'G') ? $local.' WITA' : $local;
    }

    /** Tanggal saja, mis. "7 Nov 2026". */
    public static function date(DateTimeInterface|string|null $moment, string $format = 'j M Y'): ?string
    {
        return self::format($moment, $format);
    }
}
