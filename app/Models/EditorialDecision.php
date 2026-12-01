<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Keputusan EIC. `internal_notes` tidak pernah ditampilkan ke author. */
class EditorialDecision extends Model
{
    use HasFactory;

    public const STAGE_SCREENING = 'screening';

    public const STAGE_REVIEW = 'review';

    public const SEND_TO_REVIEW = 'send_to_review';

    public const DESK_REJECT = 'desk_reject';

    /** Screening: naskah dikembalikan agar author memperbaiki berkas, lalu mengirim ulang. */
    public const RETURN_FOR_FIX = 'return_for_fix';

    public const ACCEPT = 'accept';

    public const MINOR_REVISION = 'minor_revision';

    public const MAJOR_REVISION = 'major_revision';

    public const REJECT = 'reject';

    /** Keputusan EIC sesudah review. */
    public const REVIEW_DECISIONS = [self::ACCEPT, self::MINOR_REVISION, self::MAJOR_REVISION, self::REJECT];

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

    public function round(): BelongsTo
    {
        return $this->belongsTo(ReviewRound::class, 'review_round_id');
    }

    public function revision(): HasOne
    {
        return $this->hasOne(SubmissionRevision::class, 'editorial_decision_id');
    }
}
