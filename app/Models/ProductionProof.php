<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemeriksaan galley final oleh author sebelum terbit: satu putaran, jawaban final. Bila author meminta
 * perbaikan, Section Editor memperbarui galley (revised_at terisi) tanpa putaran kedua.
 */
class ProductionProof extends Model
{
    use HasFactory;

    public const RESPONSE_APPROVED = 'approved';

    public const RESPONSE_CHANGES_REQUESTED = 'changes_requested';

    public const RESPONSES = [self::RESPONSE_APPROVED, self::RESPONSE_CHANGES_REQUESTED];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'responded_at' => 'datetime', 'revised_at' => 'datetime'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function isAwaitingAuthor(): bool
    {
        return $this->response === null;
    }

    public function isApproved(): bool
    {
        return $this->response === self::RESPONSE_APPROVED;
    }

    public function needsCorrection(): bool
    {
        return $this->response === self::RESPONSE_CHANGES_REQUESTED && $this->revised_at === null;
    }

    /** Pemeriksaan tuntas: disetujui, atau perbaikan yang diminta sudah dikerjakan Section Editor. */
    public function isResolved(): bool
    {
        return $this->isApproved() || ($this->response === self::RESPONSE_CHANGES_REQUESTED && $this->revised_at !== null);
    }

    /** Galley dikunci selagi author memeriksa dan setelah disetujui. */
    public function locksGalleys(): bool
    {
        return $this->isAwaitingAuthor() || $this->isApproved();
    }
}
