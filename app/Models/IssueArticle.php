<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Artikel dalam sebuah edisi, dengan urutan dan halaman. Satu artikel hanya masuk satu edisi. */
class IssueArticle extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
