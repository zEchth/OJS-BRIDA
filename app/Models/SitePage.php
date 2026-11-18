<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SitePage extends Model
{
    use HasFactory;

    /** Alamat tetap halaman portal. */
    public const SLUGS = ['tentang', 'legalitas', 'akreditasi', self::PRIVACY];

    public const PRIVACY = 'kebijakan-privasi';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'effective_at' => 'datetime'];
    }

    public function isPrivacyPolicy(): bool
    {
        return $this->slug === self::PRIVACY;
    }

    /**
     * Kebijakan Privasi yang sedang berlaku (aktif dan punya tanggal berlaku), atau null. Selama null, registrasi
     * tidak meminta persetujuan dan pengguna lama tidak diminta menyetujui.
     */
    public static function activePrivacyPolicy(): ?self
    {
        return self::where('slug', self::PRIVACY)->where('is_active', true)->whereNotNull('effective_at')->first();
    }
}
