<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Snapshot satu versi review. Tambah-saja: tidak pernah diubah, jadi tanpa updated_at. */
class ReviewRevision extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['files' => 'array'];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
