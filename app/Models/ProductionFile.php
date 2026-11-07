<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Galley: berkas terbit sebuah artikel (PDF pada Fase 8). Hanya galley `is_public` yang boleh diunduh pembaca, dan baru setelah artikel terbit. */
class ProductionFile extends Model
{
    use HasFactory;

    public const TYPE_PDF = 'pdf';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function deleteStoredFile(): void
    {
        Storage::disk($this->disk)->delete($this->storage_path);
    }
}
