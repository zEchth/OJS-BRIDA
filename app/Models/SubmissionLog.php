<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan riwayat naskah. Tambah-saja: tidak pernah diubah, jadi tanpa updated_at. */
class SubmissionLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** Pelaku aksi; null untuk aksi otomatis sistem. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
