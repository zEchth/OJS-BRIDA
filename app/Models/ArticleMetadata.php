<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Metadata terbit satu artikel (satu per naskah): kata kunci, daftar pustaka, DOI beserta status pendaftarannya, bahasa, lisensi. */
class ArticleMetadata extends Model
{
    use HasFactory;

    public const DOI_NONE = 'none';

    public const DOI_PENDING = 'pending';

    public const DOI_REGISTERED = 'registered';

    public const DOI_FAILED = 'failed';

    protected $table = 'article_metadata';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['doi_deposited_at' => 'datetime'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** DOI yang sudah terdaftar tidak boleh diubah lagi. */
    public function isDoiLocked(): bool
    {
        return $this->doi_status === self::DOI_REGISTERED;
    }
}
