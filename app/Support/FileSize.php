<?php

namespace App\Support;

/**
 * Tampilan ukuran berkas dengan format angka Indonesia: 1 MB ke atas dalam MB satu desimal ("2,5 MB"),
 * di bawahnya dalam KB bulat ("340 KB"). Berkas di bawah 1 KB (dan ukuran kosong) tampil "1 KB", bukan "0 KB".
 */
class FileSize
{
    private const MEGABYTE = 1048576;

    private const KILOBYTE = 1024;

    public static function format(int|string|null $bytes): string
    {
        $bytes = (int) $bytes;

        if ($bytes >= self::MEGABYTE) {
            return number_format($bytes / self::MEGABYTE, 1, ',', '.').' MB';
        }

        return number_format(max($bytes, self::KILOBYTE) / self::KILOBYTE, 0, ',', '.').' KB';
    }
}
