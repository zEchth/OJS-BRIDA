<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Logo bertautan di sidebar publik jurnal: layanan pengindeks ("Diindeks oleh") atau alat bantu penulis ("Tools"). */
class JournalLink extends Model
{
    use HasFactory;

    public const GROUP_INDEXING = 'indexing';

    public const GROUP_TOOLS = 'tools';

    /** Batas item per kelompok agar sidebar tetap ringkas. */
    public const MAX_PER_GROUP = 20;

    public const MAX_IMAGE_KB = 1024;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return array<string, string> kelompok => judul di sidebar, dalam urutan tampil
     */
    public static function groups(): array
    {
        return [self::GROUP_INDEXING => 'Diindeks oleh', self::GROUP_TOOLS => 'Tools'];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /** URL logo publik, atau null bila tanpa gambar (tampil sebagai tombol teks). */
    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return route('journal.link.image', [$this->journal, $this]).'?v='.($this->updated_at?->timestamp ?? 0);
    }

    /** Domain tautan untuk keterangan di daftar pengelolaan. */
    public function host(): string
    {
        return (string) parse_url($this->url, PHP_URL_HOST);
    }
}
