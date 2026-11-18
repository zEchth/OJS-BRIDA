<?php

namespace App\Models;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Support\ArticleOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Journal extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending_config';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    public const COPYRIGHT_AUTHOR = 'author';

    public const COPYRIGHT_JOURNAL = 'journal';

    protected $guarded = [];

    /** Kredensial Crossref tidak pernah ikut serialisasi (JSON, array, log). */
    protected $hidden = ['crossref_username', 'crossref_password'];

    protected function casts(): array
    {
        return [
            'allow_author_self_register' => 'boolean',
            'accepting_submissions'      => 'boolean',
            'is_featured'                => 'boolean',
            'show_publication_flow'      => 'boolean',
            'crossref_password'          => 'encrypted',
        ];
    }

    // Route model binding memakai kolom slug: /j/{slug}
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** Nama lisensi artikel yang ditetapkan jurnal (mis. "CC BY 4.0"), atau null bila belum ditetapkan. */
    public function licenseName(): ?string
    {
        return ArticleOptions::licenses()[$this->license_url] ?? null;
    }

    /** Jurnal aktif yang penerimaan naskahnya sedang dibuka oleh pengelola. */
    public function acceptsSubmissions(): bool
    {
        return $this->isActive() && $this->accepting_submissions;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /** Jurnal aktif yang sedang menerima naskah, tempat pengguna punya penugasan Author yang aktif (boleh mengirim naskah). */
    public function scopeOpenToAuthor(Builder $query, User $user): Builder
    {
        return $query->active()->where('accepting_submissions', true)->whereHas('assignments', fn (Builder $assignment) => $assignment
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('role', fn (Builder $role) => $role->where('slug', RoleSlug::Author->value)));
    }

    /**
     * Alasan jurnal tidak boleh diarsipkan, atau null bila boleh.
     * Jurnal yang masih punya naskah berjalan (SubmissionStatus::active()) tidak boleh diarsipkan
     * agar editor dan reviewer tidak terkunci di tengah proses. Draft dan status akhir tidak dihitung.
     */
    public function archiveBlocker(): ?string
    {
        $running = DB::table('submissions')
            ->where('journal_id', $this->id)
            ->whereIn('status', SubmissionStatus::active())
            ->count();

        return $running > 0
            ? "{$this->name} masih punya {$running} naskah berjalan dan belum dapat diarsipkan."
            : null;
    }

    /** Riwayat akreditasi SINTA, terbaru dulu. */
    public function accreditations(): HasMany
    {
        return $this->hasMany(JournalAccreditation::class)->orderByDesc('id');
    }

    /** Catatan akreditasi terbaru (termasuk yang sudah kedaluwarsa); dasar penanda status untuk pengelola. */
    public function latestAccreditation(): HasOne
    {
        return $this->hasOne(JournalAccreditation::class)->latestOfMany();
    }

    /** Akreditasi yang berlaku hari ini (null bila belum ada, belum mulai, atau sudah kedaluwarsa). */
    public function currentAccreditation(): HasOne
    {
        return $this->hasOne(JournalAccreditation::class)->ofMany(['id' => 'max'], fn (Builder $query) => $query->current());
    }

    /** Label peringkat yang berlaku, mis. "SINTA 2"; null bila tidak ada yang berlaku. */
    protected function accreditation(): Attribute
    {
        return Attribute::get(fn () => $this->currentAccreditation?->label);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class)->orderByDesc('year')->orderByDesc('id');
    }

    public function editorialRoles(): HasMany
    {
        return $this->hasMany(EditorialRole::class)->orderBy('sort_order')->orderBy('id');
    }

    public function editorialMembers(): HasMany
    {
        return $this->hasMany(EditorialMember::class)->orderBy('sort_order')->orderBy('id');
    }

    public function publicationFlowSteps(): HasMany
    {
        return $this->hasMany(PublicationFlowStep::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Langkah alur publikasi untuk tampilan publik; jurnal yang belum mengaturnya memakai alur bawaan.
     *
     * @return Collection<int, PublicationFlowStep>
     */
    public function publicationFlow(): Collection
    {
        $steps = $this->publicationFlowSteps()->get();

        return $steps->isNotEmpty()
            ? $steps
            : collect(PublicationFlowStep::defaults())->map(fn (array $row) => new PublicationFlowStep($row));
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(JournalPage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function submissionRequirements(): HasMany
    {
        return $this->hasMany(SubmissionRequirement::class)->orderBy('sort_order')->orderBy('id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('name');
    }

    public function manuscriptTypes(): HasMany
    {
        return $this->hasMany(ManuscriptType::class)->orderBy('name');
    }

    /*
    | Relasi berikut namanya mengikuti parameter route di bawah /j/{journal}/... (scoped bindings):
    | Laravel me-resolve {type}, {requirement}, {assignment} lewat $journal->types(), dst.,
    | sehingga ID milik jurnal lain otomatis menghasilkan 404.
    */

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class)->latest('id');
    }

    /** Logo bertautan sidebar publik ("Diindeks oleh" dan "Tools"), per kelompok lalu urutan. */
    public function links(): HasMany
    {
        return $this->hasMany(JournalLink::class)->orderBy('sort_order')->orderBy('id');
    }

    public function templates(): HasMany
    {
        return $this->hasMany(JournalTemplate::class)->orderBy('label')->orderBy('id');
    }

    /** URL sampul publik, atau null bila belum ada (dipakai <x-journal-cover>). */
    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return route('journal.cover', $this).'?v='.($this->updated_at?->timestamp ?? 0);
    }

    /** Alias manuscriptTypes() untuk parameter route {type}. */
    public function types(): HasMany
    {
        return $this->manuscriptTypes();
    }

    /** Alias submissionRequirements() untuk parameter route {requirement}. */
    public function requirements(): HasMany
    {
        return $this->submissionRequirements();
    }

    /** Penugasan peran di jurnal ini (parameter route {assignment}). */
    public function assignments(): HasMany
    {
        return $this->hasMany(UserJournalRole::class);
    }
}
