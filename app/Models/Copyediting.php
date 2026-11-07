<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penugasan copyediting satu naskah (satu baris per naskah) beserta satu putaran persetujuan author. */
class Copyediting extends Model
{
    use HasFactory;

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const RESPONSE_APPROVED = 'approved';

    public const RESPONSE_CHANGES_REQUESTED = 'changes_requested';

    public const RESPONSES = [self::RESPONSE_APPROVED, self::RESPONSE_CHANGES_REQUESTED];

    protected $table = 'copyediting';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date'            => 'datetime',
            'assigned_at'         => 'datetime',
            'completed_at'        => 'datetime',
            'sent_to_author_at'   => 'datetime',
            'author_responded_at' => 'datetime',
            'revision_sent_at'    => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function copyeditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'copyeditor_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function hasAuthorResponded(): bool
    {
        return $this->author_response !== null;
    }
}
