<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Services\DoiGenerator;
use App\Support\Wita;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['abbreviation' => 'JTI', 'doi_prefix' => '10.12345']);
    $this->year    = Wita::date(now(), 'Y');
    $this->doi     = app(DoiGenerator::class);
});

function productionArticle(Journal $journal, bool $ready = true): Submission
{
    $submission = Submission::factory()->submitted()->create(['journal_id' => $journal->id, 'status' => SubmissionStatus::InProduction]);
    if ($ready) {
        ProductionFile::factory()->create(['submission_id' => $submission->id]);
        ProductionProof::factory()->approved()->create(['submission_id' => $submission->id]);
        ArticleMetadata::factory()->create(['submission_id' => $submission->id]);
    }

    return $submission;
}

it('membentuk DOI dengan pola prefix, singkatan, tahun, dan nomor urut', function () {
    expect($this->doi->format($this->journal, 42))->toBe("10.12345/jti.{$this->year}.0042");

    $slugged = Journal::factory()->create(['abbreviation' => null, 'slug' => 'jurnal-teknik', 'doi_prefix' => '10.99999']);
    expect($this->doi->format($slugged, 1))->toBe("10.99999/jurnalteknik.{$this->year}.0001");

    $messy = Journal::factory()->create(['abbreviation' => 'J. Tek-Inf', 'doi_prefix' => '10.99999']);
    expect($this->doi->format($messy, 7))->toBe("10.99999/jtekinf.{$this->year}.0007");
});

it('memberi nomor urut berurutan per jurnal dan menyimpannya', function () {
    $first   = productionArticle($this->journal);
    $second  = productionArticle($this->journal);
    $other   = Journal::factory()->create(['abbreviation' => 'ABC', 'doi_prefix' => '10.54321']);
    $foreign = productionArticle($other);

    expect($this->doi->ensure($first)->doi)->toBe("10.12345/jti.{$this->year}.0001")
        ->and($this->doi->ensure($second)->doi)->toBe("10.12345/jti.{$this->year}.0002")
        ->and($this->doi->ensure($foreign)->doi)->toBe("10.54321/abc.{$this->year}.0001")
        ->and($this->journal->fresh()->doi_sequence)->toBe(2)
        ->and($other->fresh()->doi_sequence)->toBe(1);
});

it('menghasilkan DOI unik untuk banyak artikel', function () {
    $dois = collect(range(1, 12))->map(fn () => $this->doi->ensure(productionArticle($this->journal))->doi);

    expect($dois->unique())->toHaveCount(12)->and($this->journal->fresh()->doi_sequence)->toBe(12);
});

it('tidak membuat DOI bila jurnal tanpa prefix', function () {
    $journal = Journal::factory()->create(['doi_prefix' => null]);
    $article = productionArticle($journal);

    expect($this->doi->ensure($article))->toBeNull()
        ->and($journal->fresh()->doi_sequence)->toBe(0)
        ->and($article->metadata->fresh()->doi)->toBeNull();
});

it('tidak menimpa DOI yang sudah ada dan tidak menghabiskan nomor urut', function () {
    $article = productionArticle($this->journal);
    $article->metadata->update(['doi' => '10.12345/manual.0001']);

    expect($this->doi->ensure($article)->doi)->toBe('10.12345/manual.0001')
        ->and($this->journal->fresh()->doi_sequence)->toBe(0);
});

it('melewati nomor yang sudah dipakai DOI manual artikel lain', function () {
    ArticleMetadata::factory()->withDoi("10.12345/jti.{$this->year}.0001")->create();
    ArticleMetadata::factory()->withDoi("10.12345/jti.{$this->year}.0002")->create();
    $article = productionArticle($this->journal);

    expect($this->doi->ensure($article)->doi)->toBe("10.12345/jti.{$this->year}.0003")
        ->and($this->journal->fresh()->doi_sequence)->toBe(3);
});

it('membuat baris metadata bila belum ada', function () {
    $article = productionArticle($this->journal, ready: false);

    expect($this->doi->ensure($article)->doi)->toBe("10.12345/jti.{$this->year}.0001")
        ->and(ArticleMetadata::where('submission_id', $article->id)->count())->toBe(1);
});

it('memberi DOI otomatis saat artikel dimasukkan ke edisi', function () {
    $eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $issue   = Issue::factory()->create(['journal_id' => $this->journal->id]);
    $article = productionArticle($this->journal);
    $manual  = productionArticle($this->journal);
    $manual->metadata->update(['doi' => '10.12345/manual.0009']);

    $this->actingAs($eic)->post(route('journal.editorial.issues.articles.store', [$this->journal, $issue]), ['submission_id' => $article->id])->assertSessionHasNoErrors();
    $this->actingAs($eic)->post(route('journal.editorial.issues.articles.store', [$this->journal, $issue]), ['submission_id' => $manual->id])->assertSessionHasNoErrors();

    expect($article->metadata->fresh()->doi)->toBe("10.12345/jti.{$this->year}.0001")
        ->and($manual->metadata->fresh()->doi)->toBe('10.12345/manual.0009')
        ->and($this->journal->fresh()->doi_sequence)->toBe(1);
});

it('tidak memberi DOI saat dimasukkan ke edisi bila jurnal tanpa prefix', function () {
    $journal = Journal::factory()->create(['doi_prefix' => null]);
    $eic     = userWithRole(RoleSlug::Eic, $journal);
    $issue   = Issue::factory()->create(['journal_id' => $journal->id]);
    $article = productionArticle($journal);

    $this->actingAs($eic)->post(route('journal.editorial.issues.articles.store', [$journal, $issue]), ['submission_id' => $article->id])->assertSessionHasNoErrors();

    expect($article->metadata->fresh()->doi)->toBeNull();
});

it('membuat DOI lewat tombol di tab Produksi bagi SE dan EIC', function () {
    $sectionEditor = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $article       = productionArticle($this->journal);
    $article->update(['section_editor_id' => $sectionEditor->id]);

    $this->actingAs($sectionEditor)->get(route('journal.editorial.assigned.show', [$this->journal, $article]))->assertSee('Buat DOI otomatis');
    $this->actingAs($sectionEditor)->post(route('journal.editorial.production.doi.generate', [$this->journal, $article]))
        ->assertRedirect(route('journal.editorial.assigned.show', [$this->journal, $article]).'#produksi')->assertSessionHasNoErrors();

    expect($article->metadata->fresh()->doi)->toBe("10.12345/jti.{$this->year}.0001");

    $this->actingAs($sectionEditor)->get(route('journal.editorial.assigned.show', [$this->journal, $article]))->assertDontSee('Buat DOI otomatis');
    $this->actingAs($sectionEditor)->post(route('journal.editorial.production.doi.generate', [$this->journal, $article]))->assertSessionHasErrors('production');
    expect($this->journal->fresh()->doi_sequence)->toBe(1);
});

it('menolak tombol DOI tanpa prefix jurnal dan oleh pihak yang tidak berwenang', function () {
    $article = productionArticle($this->journal);
    $article->update(['section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id]);

    foreach ([userWithRole(RoleSlug::SectionEditor, $this->journal), userWithRole(RoleSlug::CopyEditor, $this->journal), userWithRole(RoleSlug::Eic, Journal::factory()->create())] as $user) {
        $this->actingAs($user)->post(route('journal.editorial.production.doi.generate', [$this->journal, $article]))->assertForbidden();
    }

    $this->journal->update(['doi_prefix' => null]);
    $this->actingAs(userWithRole(RoleSlug::Eic, $this->journal))->post(route('journal.editorial.production.doi.generate', [$this->journal, $article]))->assertSessionHasErrors('production');
    expect($article->metadata->fresh()->doi)->toBeNull();
});

it('tidak mengubah DOI yang sudah terdaftar lewat tombol maupun formulir', function () {
    $eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $article = productionArticle($this->journal, ready: false);
    ArticleMetadata::factory()->registered('10.12345/jti.2026.0100')->create(['submission_id' => $article->id]);

    $this->actingAs($eic)->post(route('journal.editorial.production.doi.generate', [$this->journal, $article]))->assertSessionHasErrors('production');
    $this->actingAs($eic)->put(route('journal.editorial.production.metadata.update', [$this->journal, $article]), ['language' => 'id', 'license_url' => 'https://creativecommons.org/licenses/by/4.0/', 'doi' => '10.12345/lain.1']);

    expect($article->metadata->fresh()->doi)->toBe('10.12345/jti.2026.0100');
});
