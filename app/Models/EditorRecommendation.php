<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rekomendasi Section Editor ke EIC untuk satu ronde. Tidak pernah ditampilkan ke author. */
class EditorRecommendation extends Model
{
    use HasFactory;

    public const RECOMMENDATIONS = ['accept', 'minor_revision', 'major_revision', 'reject'];

    protected $guarded = [];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(ReviewRound::class, 'review_round_id');
    }

    public function sectionEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'section_editor_id');
    }
}
