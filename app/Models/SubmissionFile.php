<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SubmissionFile extends Model
{
    use HasFactory;

    public const DISK = 's3';

    public const TYPE_MANUSCRIPT = 'manuscript';

    public const TYPE_SUPPLEMENTARY = 'supplementary';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visible_to_reviewer' => 'boolean',
            'uploaded_at'         => 'datetime',
        ];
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
