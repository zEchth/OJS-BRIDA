<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status'                     => SubmissionStatus::class,
            'keywords'                   => 'array',
            'requirements_snapshot'      => 'array',
            'requirements_agreed_at'     => 'datetime',
            'stage_entered_at'           => 'datetime',
            'due_at'                     => 'datetime',
            'section_editor_assigned_at' => 'datetime',
            'submitted_at'               => 'datetime',
            'published_at'               => 'datetime',
        ];
    }

    /** Submission ID yang ditampilkan ke pengguna, mis. BR-12 (tanpa kolom). */
    protected function displayId(): Attribute
    {
        return Attribute::get(fn (): string => 'BR-'.$this->id);
    }

    /** Judul untuk tampilan; draft yang belum diberi judul memakai teks pengganti. */
    protected function displayTitle(): Attribute
    {
        return Attribute::get(fn (): string => $this->title !== '' ? $this->title : '(Draft tanpa judul)');
    }

    public function isDraft(): bool
    {
        return $this->status === SubmissionStatus::Draft;
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function manuscriptType(): BelongsTo
    {
        return $this->belongsTo(ManuscriptType::class);
    }

    /** Pengguna yang mengirim naskah (pemilik). */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function sectionEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'section_editor_id');
    }

    /** Daftar penulis (kontributor) naskah, berurutan. */
    public function contributors(): HasMany
    {
        return $this->hasMany(SubmissionAuthor::class)->orderBy('author_order')->orderBy('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class)->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SubmissionLog::class)->orderBy('created_at')->orderBy('id');
    }
}
