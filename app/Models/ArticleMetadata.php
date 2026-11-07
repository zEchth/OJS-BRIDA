<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Metadata terbit satu artikel (satu per naskah): kata kunci, daftar pustaka, DOI (diisi manual, opsional), bahasa, lisensi. */
class ArticleMetadata extends Model
{
    use HasFactory;

    protected $table = 'article_metadata';

    protected $guarded = [];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
