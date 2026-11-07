<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Keputusan EIC. `internal_notes` tidak pernah ditampilkan ke author. */
class EditorialDecision extends Model
{
    use HasFactory;

    public const STAGE_SCREENING = 'screening';

    public const SEND_TO_REVIEW = 'send_to_review';

    public const DESK_REJECT = 'desk_reject';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }
}
