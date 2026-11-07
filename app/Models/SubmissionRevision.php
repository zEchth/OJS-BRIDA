<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu putaran revisi naskah yang dipicu keputusan revisi EIC (Submission ID tetap sama). */
class SubmissionRevision extends Model
{
    use HasFactory;

    public const STATUS_AWAITING_AUTHOR = 'awaiting_author';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_CHECKED = 'checked';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date'        => 'datetime',
            'submitted_at'    => 'datetime',
            'checked_at'      => 'datetime',
            'needs_re_review' => 'boolean',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(EditorialDecision::class, 'editorial_decision_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'revision_id')->orderBy('id');
    }
}
