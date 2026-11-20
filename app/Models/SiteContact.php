<?php

namespace App\Models;

use Database\Factories\SiteContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Kontak portal (alamat, email, telepon, jam layanan) di footer halaman publik. Hanya ada satu baris,
 * dibuat oleh migration dan diubah Admin Sistem; tidak pernah dibuat atau dihapus lewat aplikasi.
 */
class SiteContact extends Model
{
    /** @use HasFactory<SiteContactFactory> */
    use HasFactory;

    protected $guarded = [];

    /** Baris kontak portal; dibaca sekali per request karena footer memanggilnya di setiap halaman publik. */
    public static function current(): self
    {
        return once(fn () => self::query()->oldest('id')->first() ?? new self(['address' => '', 'email' => '']));
    }

    /** Nomor telepon tanpa spasi dan tanda baca, untuk tautan tel:. */
    public function phoneHref(): ?string
    {
        return filled($this->phone) ? preg_replace('/[^\d+]/', '', $this->phone) : null;
    }
}
