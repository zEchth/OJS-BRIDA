<?php

namespace App\Models;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Support\Wita;
use App\Support\Workload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Submission extends Model
{
    use HasFactory;

    protected $guarded = [];

    /** @var list<string>|null Cache coauthorEmails() selama satu permintaan. */
    private ?array $coauthorEmails = null;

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
            'draft_warned_at'            => 'datetime',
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

    /** Pencarian editor: judul mengandung teks, atau ID (angka atau BR-{id}) sama persis. */
    /**
     * Naskah yang ditugaskan kepada Section Editor ini dan boleh ia kelola: bukan draft dan bukan
     * naskah yang ia tulis sendiri (pengirim atau co-author berakun). Dipakai Naskah Saya dan dasbor.
     *
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    public function scopeAssignedToEditor(Builder $query, User $editor): Builder
    {
        return $query->where('section_editor_id', $editor->id)
            ->where('status', '!=', SubmissionStatus::Draft->value)
            ->where('author_id', '!=', $editor->id)
            ->whereDoesntHave('contributors', fn (Builder $contributors) => $contributors->where('user_id', $editor->id));
    }

    /**
     * Daftar Copyediting EIC: naskah di copyediting yang bukan tulisannya sendiri. Definisi yang sama dipakai
     * daftar Copyediting dan kartu dasbor EIC.
     */
    public function scopeInCopyeditingFor(Builder $query, User $eic): Builder
    {
        return $query->where('status', SubmissionStatus::InCopyediting->value)->notWrittenBy($eic);
    }

    /** Naskah yang bukan ditulis $user (bukan pengirim dan bukan co-author tertaut); padanan query Submission::isWrittenBy. */
    public function scopeNotWrittenBy(Builder $query, User $user): Builder
    {
        return $query->where('author_id', '!=', $user->id)
            ->whereDoesntHave('contributors', fn (Builder $contributors) => $contributors->where('user_id', $user->id));
    }

    /** Naskah masih berjalan (bukan draft dan belum berstatus akhir). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', SubmissionStatus::active());
    }

    /**
     * Artikel siap dijadwalkan: sedang di production, belum masuk edisi mana pun, punya galley PDF, serta
     * bahasa dan lisensi terisi, dan pemeriksaan galley oleh author tuntas. Definisi yang sama dengan App\Support\ProductionPanel::readiness().
     */
    public function scopeReadyToSchedule(Builder $query): Builder
    {
        return $query->where('status', SubmissionStatus::InProduction->value)
            ->whereDoesntHave('issueArticle')
            ->whereHas('productionFiles', fn (Builder $files) => $files->where('file_type', 'pdf'))
            ->whereHas('productionProof', fn (Builder $proof) => $proof
                ->where(fn (Builder $resolved) => $resolved
                    ->where('response', ProductionProof::RESPONSE_APPROVED)
                    ->orWhere(fn (Builder $revised) => $revised->where('response', ProductionProof::RESPONSE_CHANGES_REQUESTED)->whereNotNull('revised_at'))))
            ->whereHas('metadata', fn (Builder $metadata) => $metadata
                ->whereNotNull('language')->where('language', '!=', '')
                ->whereNotNull('license_url')->where('license_url', '!=', ''));
    }

    /** Naskah berjalan yang tenggat tahapnya sudah lewat. */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->where('due_at', '<', now());
    }

    /**
     * Naskah dalam review yang belum punya reviewer: tidak ada review diundang, diterima, atau selesai
     * di ronde yang terbuka (undangan ditolak atau dibatalkan tidak dihitung).
     *
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    public function scopeNeedsReviewer(Builder $query): Builder
    {
        return $query->where('status', SubmissionStatus::InReview->value)
            ->whereDoesntHave('reviewRounds', fn (Builder $round) => $round
                ->where('status', ReviewRound::STATUS_OPEN)
                ->whereHas('reviews', fn (Builder $review) => $review->whereIn('status', [Review::STATUS_INVITED, Review::STATUS_ACCEPTED, Review::STATUS_COMPLETED])));
    }

    /**
     * Naskah dalam review yang siap dievaluasi Section Editor: di ronde yang terbuka ada minimal satu
     * review selesai dan tidak ada undangan yang masih berjalan (menunggu jawaban atau belum dikirim).
     * Undangan yang ditolak atau dibatalkan tidak dihitung. Hanya penanda; status tidak berubah.
     *
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    public function scopeReadyForEvaluation(Builder $query): Builder
    {
        return $query->where('status', SubmissionStatus::InReview->value)
            ->whereHas('reviewRounds', fn (Builder $round) => $round
                ->where('status', ReviewRound::STATUS_OPEN)
                ->whereHas('reviews', fn (Builder $review) => $review->where('status', Review::STATUS_COMPLETED))
                ->whereDoesntHave('reviews', fn (Builder $review) => $review->whereIn('status', [Review::STATUS_INVITED, Review::STATUS_ACCEPTED])));
    }

    /**
     * Naskah yang menunggu keputusan EIC (rekomendasi SE sudah masuk atau revisi sudah diperiksa).
     * Definisi bersama halaman "Menunggu Keputusan" dan kartu dasbor EIC.
     *
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    public function scopeAwaitingDecision(Builder $query): Builder
    {
        return $query->where('status', SubmissionStatus::AwaitingDecision->value);
    }

    /**
     * Naskah dengan revisi author yang menunggu diperiksa Section Editor. Definisi bersama kartu dasbor
     * Section Editor dan filter Naskah Saya.
     *
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    public function scopeRevisionAwaitingCheck(Builder $query): Builder
    {
        return $query->where('status', SubmissionStatus::RevisionSubmitted->value);
    }

    public function isReadyForEvaluation(): bool
    {
        return static::query()->whereKey($this->id)->readyForEvaluation()->exists();
    }

    public function scopeMatchingSearch(Builder $query, string $search): Builder
    {
        $idMatch = preg_match('/^(?:BR-)?(\d+)$/i', $search, $matches) ? (int) $matches[1] : null;

        return $query->where(function (Builder $query) use ($search, $idMatch) {
            $query->where('title', 'like', '%'.addcslashes($search, '%_\\').'%');

            if ($idMatch !== null) {
                $query->orWhere('id', $idMatch);
            }
        });
    }

    public function isDraft(): bool
    {
        return $this->status === SubmissionStatus::Draft;
    }

    /**
     * Nama route wizard untuk melanjutkan draft: langkah pertama yang belum lengkap.
     * Draft yang baru dibuat (langkah 0 selesai) mulai dari Persyaratan.
     */
    public function resumeRoute(): string
    {
        return match (true) {
            $this->requirements_agreed_at === null                                          => 'wizard.requirements',
            ! $this->files()->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->exists() => 'wizard.upload',
            trim($this->title) === ''                                                       => 'wizard.metadata',
            default                                                                         => 'wizard.confirm',
        };
    }

    /** Apakah pengguna ini penulis naskah: pengirim atau co-author dengan akun tertaut (konflik kepentingan). */
    /**
     * Email co-author naskah (huruf kecil), tanpa baris pengirim. Dipakai sebagai tanda peringatan konflik
     * kepentingan yang belum terverifikasi; co-author tidak ditautkan ke akun (temuan audit F05).
     *
     * @return list<string>
     */
    public function coauthorEmails(): array
    {
        return $this->coauthorEmails ??= $this->contributors()
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $this->author_id))
            ->pluck('email')
            ->map(fn (?string $email) => mb_strtolower(trim((string) $email)))
            ->filter()
            ->values()
            ->all();
    }

    /** Email akun $user tercantum sebagai co-author naskah ini (klaim author, belum terverifikasi). */
    public function listsAsCoauthor(User $user): bool
    {
        return filled($user->email) && in_array(mb_strtolower((string) $user->email), $this->coauthorEmails(), true);
    }

    /**
     * Pilihan Section Editor untuk naskah ini: label calon staf ditambah jumlah naskah aktifnya. Beri $load bila
     * sudah dihitung untuk banyak naskah sekaligus.
     *
     * @param  iterable<User>  $editors
     * @param  ?array<int, string>  $load
     * @return array<int, string>
     */
    public function sectionEditorOptions(iterable $editors, ?array $load = null): array
    {
        $editors = collect($editors);
        $load ??= Workload::sectionEditors($this->journal, $editors->pluck('id'));

        return $editors->mapWithKeys(fn (User $editor) => [$editor->id => $this->staffCandidateLabel($editor).' · '.$load[$editor->id]])->all();
    }

    /** Label calon staf naskah (Section Editor, reviewer): nama, ditambah peringatan bila emailnya tercantum sebagai co-author. */
    public function staffCandidateLabel(User $user): string
    {
        return $this->listsAsCoauthor($user) ? $user->name.' · tercantum sebagai co-author' : $user->name;
    }

    /**
     * Section Editor yang masih berwenang atas naskah ini: akun aktif, peran Section Editor di jurnal naskah masih
     * aktif, dan bukan penulis naskah. Null bila tidak ada atau perannya sudah dicabut, sehingga notifikasi dan
     * pengingat jatuh ke EIC aktif (aturan yang sama dengan SubmissionPolicy::viewAsSectionEditor; temuan audit F07).
     */
    public function activeSectionEditor(): ?User
    {
        $editor = $this->sectionEditor;

        return $editor !== null
            && $editor->is_active
            && $editor->hasRole(RoleSlug::SectionEditor, $this->journal)
            && ! $this->isWrittenBy($editor)
                ? $editor
                : null;
    }

    public function isWrittenBy(User $user): bool
    {
        return $this->author_id === $user->id
            || $this->contributors()->where('user_id', $user->id)->exists();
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

    public function reviewRounds(): HasMany
    {
        return $this->hasMany(ReviewRound::class)->orderBy('round_number');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(EditorRecommendation::class)->orderBy('id');
    }

    public function editorialDecisions(): HasMany
    {
        return $this->hasMany(EditorialDecision::class)->orderBy('id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SubmissionRevision::class)->orderBy('revision_number');
    }

    /** Semua review naskah (lintas ronde). */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, ReviewRound::class);
    }

    /**
     * Naskah final yang disunting Copy Editor: naskah dari revisi terakhir yang sudah dikirim, atau
     * naskah awal bila tidak pernah direvisi.
     */
    public function finalManuscript(): ?SubmissionFile
    {
        $revision = $this->revisions()
            ->whereIn('status', [SubmissionRevision::STATUS_SUBMITTED, SubmissionRevision::STATUS_CHECKED])
            ->orderByDesc('revision_number')
            ->first();

        if ($revision !== null) {
            $revised = $revision->files()->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->first();

            if ($revised !== null) {
                return $revised;
            }
        }

        return $this->files()
            ->where('file_stage', SubmissionFile::STAGE_SUBMISSION)
            ->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)
            ->first();
    }

    public function productionFiles(): HasMany
    {
        return $this->hasMany(ProductionFile::class)->orderBy('id');
    }

    /** Galley PDF yang boleh diunduh pembaca (hanya berlaku bila artikel sudah terbit). */
    public function publicGalleys(): HasMany
    {
        return $this->hasMany(ProductionFile::class)
            ->where('is_public', true)
            ->where('file_type', ProductionFile::TYPE_PDF)
            ->orderBy('id');
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(ArticleMetadata::class);
    }

    public function issueArticle(): HasOne
    {
        return $this->hasOne(IssueArticle::class);
    }

    /** Berkas hasil sunting terakhir (perbaikan bila ada); menjadi naskah final untuk production. */
    public function latestCopyeditedFile(): ?SubmissionFile
    {
        return $this->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->reorder('id', 'desc')->first();
    }

    public function copyediting(): HasOne
    {
        return $this->hasOne(Copyediting::class);
    }

    public function productionProof(): HasOne
    {
        return $this->hasOne(ProductionProof::class);
    }

    public function sectionEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'section_editor_id');
    }

    /**
     * Keterangan hak cipta artikel terbit, mis. "© 2026 Budi Santoso, Siti Aminah". Pemegang diambil dari
     * persetujuan author; naskah lama tanpa persetujuan memakai pengaturan jurnal saat ini.
     */
    public function copyrightNotice(): ?string
    {
        $published = $this->published_at ?? $this->issueArticle?->issue?->published_at;
        $year      = $published !== null ? Wita::date($published, 'Y') : $this->issueArticle?->issue?->year;

        if ($year === null) {
            return null;
        }

        $holder = ($this->copyright_holder ?? $this->journal->copyright_holder) === Journal::COPYRIGHT_JOURNAL
            ? $this->journal->name
            : $this->contributors->where('contributor_role', 'author')->sortBy('author_order')->pluck('author_name')->implode(', ');

        return filled($holder) ? "© {$year} {$holder}" : null;
    }

    /** Daftar penulis (kontributor) naskah, berurutan. */
    public function contributors(): HasMany
    {
        return $this->hasMany(SubmissionAuthor::class)->orderBy('author_order')->orderBy('id');
    }

    /**
     * Penulis pertama = pengirim, diisi dari profilnya. Idempoten: baris pengirim dikenali dari
     * user_id = author_id (co-author tidak pernah ditautkan ke pengirim).
     */
    public function ensureSubmitterContributor(): SubmissionAuthor
    {
        $existing = $this->contributors()->where('user_id', $this->author_id)->first();

        if ($existing) {
            return $existing;
        }

        $author = $this->author;

        return $this->contributors()->create([
            'user_id'          => $author->id,
            'author_name'      => $author->name,
            'email'            => $author->email,
            'affiliation'      => $author->affiliation,
            'country'          => $author->country,
            'orcid'            => $author->orcid,
            'contributor_role' => 'author',
            'author_order'     => (int) $this->contributors()->max('author_order') + 1,
            'is_corresponding' => ! $this->contributors()->where('is_corresponding', true)->exists(),
        ]);
    }

    /** Menyusun ulang nomor urut penulis menjadi 1..n tanpa nomor kembar. */
    public function renumberContributors(): void
    {
        $this->contributors()->get()->each(
            fn (SubmissionAuthor $contributor, int $index) => $contributor->update(['author_order' => $index + 1])
        );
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
