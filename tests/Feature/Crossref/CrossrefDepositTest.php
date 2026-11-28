<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Jobs\DepositArticleDoi;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;
use App\Services\CrossrefDepositor;
use App\Services\CrossrefXml;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->journal = Journal::factory()->create([
        'name'              => 'Jurnal Teknik & Informatika',
        'abbreviation'      => 'JTI',
        'issn'              => '12345678',
        'doi_prefix'        => '10.12345',
        'crossref_username' => 'penerbit',
        'crossref_password' => 'rahasia-banget',
        'crossref_mode'     => 'test',
    ]);
    $this->eic   = userWithRole(RoleSlug::Eic, $this->journal);
    $this->issue = Issue::factory()->create(['journal_id' => $this->journal->id, 'volume' => '3', 'number' => '2', 'year' => 2026]);
});

function depositArticle(object $test, string $doi = '10.12345/jti.2026.0001'): Submission
{
    $submission = Submission::factory()->submitted()->create([
        'journal_id' => $test->journal->id,
        'status'     => SubmissionStatus::InProduction,
        'title'      => 'Analisis <Sistem> & Jaringan',
    ]);
    SubmissionAuthor::factory()->create(['submission_id' => $submission->id, 'author_name' => 'Budi Santoso', 'affiliation' => 'Universitas Contoh', 'author_order' => 1]);
    ProductionFile::factory()->create(['submission_id' => $submission->id]);
    ProductionProof::factory()->approved()->create(['submission_id' => $submission->id]);
    ArticleMetadata::factory()->create(['submission_id' => $submission->id, 'doi' => $doi]);
    IssueArticle::factory()->create(['issue_id' => $test->issue->id, 'submission_id' => $submission->id, 'sequence' => 1, 'page_start' => '10', 'page_end' => '20']);

    return $submission;
}

function publishIssue(object $test)
{
    return test()->actingAs($test->eic)->post(route('journal.editorial.issues.publish', [$test->journal, $test->issue]));
}

it('mengantrekan job deposit saat edisi terbit dan menandai DOI menunggu', function () {
    Queue::fake();
    $submission = depositArticle($this);

    publishIssue($this)->assertSessionHasNoErrors();

    Queue::assertPushed(DepositArticleDoi::class, 1);
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_PENDING);
});

it('mengirim XML dengan metadata dan URL artikel yang benar, lalu menunggu hasil Crossref', function () {
    Http::fake(['*' => Http::response('OK', 200)]);
    $submission = depositArticle($this);

    publishIssue($this)->assertSessionHasNoErrors();

    Http::assertSent(function (Request $request) use ($submission) {
        $body = $request->body();

        return $request->url() === 'https://test.crossref.org/servlet/deposit'
            && str_contains($body, 'name="login_id"') && str_contains($body, 'penerbit')
            && str_contains($body, '<doi>10.12345/jti.2026.0001</doi>')
            && str_contains($body, '<resource>'.route('journal.home', $this->journal).'/artikel/'.$submission->id.'</resource>')
            && str_contains($body, 'Analisis &lt;Sistem&gt; &amp; Jaringan')
            && str_contains($body, '<surname>Santoso</surname>') && str_contains($body, '<given_name>Budi</given_name>')
            && str_contains($body, '<issn media_type="print">1234-5678</issn>')
            && str_contains($body, '<volume>3</volume>') && str_contains($body, '<first_page>10</first_page>');
    });

    $metadata = $submission->metadata()->first();
    expect($metadata->doi_status)->toBe(ArticleMetadata::DOI_PENDING)
        ->and($metadata->doi_batch_file)->toStartWith("deposit-{$submission->id}-")
        ->and($metadata->doi_deposited_at)->not->toBeNull()
        ->and(SubmissionLog::where('submission_id', $submission->id)->where('action', 'doi_registered')->exists())->toBeFalse();
    Http::assertSent(fn (Request $request) => str_contains($request->body(), 'filename="'.$metadata->doi_batch_file.'"'));
});

it('menyimpan galat tanpa mengirim apa pun bila jurnal tidak punya ISSN', function () {
    Http::fake();
    $this->journal->update(['issn' => null, 'eissn' => null]);
    $submission = depositArticle($this);

    publishIssue($this)->assertSessionHasNoErrors();

    Http::assertNothingSent();
    $metadata = $submission->metadata()->first();
    expect($metadata->doi_status)->toBe(ArticleMetadata::DOI_FAILED)
        ->and($metadata->doi_last_error)->toContain('ISSN');
});

it('mengirim deposit untuk jurnal yang hanya punya e-ISSN', function () {
    Http::fake(['*' => Http::response('OK', 200)]);
    $this->journal->update(['issn' => null, 'eissn' => '2345-6789']);
    depositArticle($this);

    publishIssue($this);

    Http::assertSent(fn (Request $request) => str_contains($request->body(), '<issn media_type="electronic">2345-6789</issn>'));
});

it('tidak mengirim ulang berkas yang sudah diterima Crossref', function () {
    Http::fake(['*' => Http::response('OK', 200)]);
    $submission = depositArticle($this);
    publishIssue($this);

    (new DepositArticleDoi($submission->metadata()->first()->id))->handle(app(CrossrefDepositor::class));

    Http::assertSentCount(1);
});

it('memakai endpoint produksi pada mode produksi', function () {
    Http::fake(['*' => Http::response('OK', 200)]);
    $this->journal->update(['crossref_mode' => 'production']);
    depositArticle($this);

    publishIssue($this);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://doi.crossref.org/servlet/deposit');
});

it('menyimpan galat bila Crossref menolak dan penerbitan tetap berhasil', function () {
    Http::fake(['*' => Http::response('Unauthorized', 401)]);
    $submission = depositArticle($this);

    publishIssue($this)->assertSessionHasNoErrors();

    $metadata = $submission->metadata()->first();
    expect($metadata->doi_status)->toBe(ArticleMetadata::DOI_FAILED)
        ->and($metadata->doi_last_error)->toContain('401')
        ->and($metadata->doi_last_error)->not->toContain('rahasia-banget')
        ->and($this->issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED)
        ->and($submission->fresh()->status)->toBe(SubmissionStatus::Published);
});

it('menyimpan galat bila koneksi ke Crossref gagal tanpa membocorkan kredensial', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error login_passwd=rahasia-banget'));
    $submission = depositArticle($this);

    publishIssue($this)->assertSessionHasNoErrors();

    $metadata = $submission->metadata()->first();
    expect($metadata->doi_status)->toBe(ArticleMetadata::DOI_FAILED)
        ->and($metadata->doi_last_error)->not->toContain('rahasia-banget')
        ->and(SubmissionLog::where('submission_id', $submission->id)->where('description', 'like', '%rahasia-banget%')->exists())->toBeFalse()
        ->and($this->issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED);
});

it('melewati deposit tanpa galat bila jurnal tanpa prefix atau kredensial', function (array $override) {
    Queue::fake();
    Http::fake();
    $this->journal->update($override);
    $submission = depositArticle($this);

    publishIssue($this)->assertSessionHasNoErrors()->assertSessionHas('warning');

    Queue::assertNotPushed(DepositArticleDoi::class);
    Http::assertNothingSent();
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_NONE)
        ->and($this->issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED);
})->with([
    'tanpa prefix'     => [['doi_prefix' => null]],
    'tanpa username'   => [['crossref_username' => null]],
    'tanpa kata sandi' => [['crossref_password' => null]],
]);

it('melewati artikel yang tidak punya DOI', function () {
    Queue::fake();
    $submission = depositArticle($this);
    $submission->metadata()->update(['doi' => null]);

    publishIssue($this)->assertSessionHasNoErrors();

    Queue::assertNotPushed(DepositArticleDoi::class);
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_NONE);
});

it('tidak mendaftarkan ulang DOI yang sudah terdaftar', function () {
    Http::fake();
    $submission = depositArticle($this);
    $submission->metadata()->update(['doi_status' => ArticleMetadata::DOI_REGISTERED]);

    publishIssue($this)->assertSessionHasNoErrors();
    (new DepositArticleDoi($submission->metadata()->first()->id))->handle(app(CrossrefDepositor::class));

    Http::assertNothingSent();
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_REGISTERED);
});

it('mengulang DOI yang gagal atas permintaan EIC dan mengirim ulang berkasnya', function () {
    Http::fake(['*' => Http::sequence()->push('x', 500)->push('OK', 200)]);
    $submission = depositArticle($this);
    publishIssue($this);
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_FAILED);

    $this->actingAs($this->eic)->post(route('journal.editorial.production.doi.register', [$this->journal, $submission]))
        ->assertSessionHasNoErrors()->assertSessionHas('status');

    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_PENDING)
        ->and($submission->metadata()->first()->doi_batch_file)->not->toBeNull()
        ->and(SubmissionLog::where('submission_id', $submission->id)->where('action', 'doi_retry')->exists())->toBeTrue();
    Http::assertSentCount(2);
});

it('menolak pendaftaran untuk DOI yang diproses atau terdaftar, jurnal belum lengkap, atau bukan EIC', function () {
    Queue::fake();
    $submission = depositArticle($this);
    $submission->update(['status' => SubmissionStatus::Published]);
    $url = route('journal.editorial.production.doi.register', [$this->journal, $submission]);

    foreach ([ArticleMetadata::DOI_PENDING, ArticleMetadata::DOI_REGISTERED] as $status) {
        $submission->metadata()->update(['doi_status' => $status]);
        $this->actingAs($this->eic)->post($url, ['doi' => '10.12345/baru.1'])->assertSessionHasErrors('production');
    }
    expect($submission->metadata()->first()->doi)->toBe('10.12345/jti.2026.0001');

    $submission->metadata()->update(['doi_status' => ArticleMetadata::DOI_FAILED]);
    $other = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $submission->update(['section_editor_id' => $other->id]);
    $this->actingAs($other)->post($url)->assertForbidden();

    $this->journal->update(['crossref_password' => null]);
    $this->actingAs($this->eic)->post($url)->assertSessionHasErrors('production');
    Queue::assertNotPushed(DepositArticleDoi::class);
});

it('menampilkan galat DOI dan tombol coba lagi untuk EIC pada artikel terbit', function () {
    $submission = depositArticle($this);
    $submission->update(['status' => SubmissionStatus::Published]);
    $submission->metadata()->update(['doi_status' => ArticleMetadata::DOI_FAILED, 'doi_last_error' => 'Crossref menolak deposit (HTTP 401).']);

    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $submission]))
        ->assertOk()->assertSee('Crossref menolak deposit (HTTP 401).')->assertSee('Coba lagi')
        ->assertDontSee('rahasia-banget');
});

it('mendaftarkan belakangan artikel yang terbit sebelum Crossref dikonfigurasi', function () {
    Http::fake(['*' => Http::response('OK', 200)]);
    $this->journal->update(['crossref_password' => null]);
    $submission = depositArticle($this);
    publishIssue($this);
    $page = route('journal.editorial.submissions.show', [$this->journal, $submission]);

    $this->actingAs($this->eic)->get($page)->assertOk()
        ->assertSee('Admin Jurnal perlu melengkapi prefix')->assertDontSee('Daftarkan DOI');

    $this->journal->update(['crossref_password' => 'rahasia-banget']);
    $this->actingAs($this->eic)->get($page)->assertOk()->assertSee('Daftarkan DOI');
    $this->actingAs($this->eic)->post(route('journal.editorial.production.doi.register', [$this->journal, $submission]))
        ->assertSessionHasNoErrors();

    Http::assertSentCount(1);
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_PENDING)
        ->and(SubmissionLog::where('submission_id', $submission->id)->where('action', 'doi_requested')->exists())->toBeTrue();
});

it('mengganti DOI yang ditolak lalu mengirim DOI baru', function () {
    Http::fake(['*' => Http::response('OK', 200)]);
    $submission = depositArticle($this, '10.99999/salah.1');
    $submission->update(['status' => SubmissionStatus::Published]);
    $submission->metadata()->update(['doi_status' => ArticleMetadata::DOI_FAILED]);

    $this->actingAs($this->eic)->post(route('journal.editorial.production.doi.register', [$this->journal, $submission]), ['doi' => '10.12345/benar.1'])
        ->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request) => str_contains($request->body(), '<doi>10.12345/benar.1</doi>'));
    expect($submission->metadata()->first()->doi)->toBe('10.12345/benar.1');
});

it('membuat DOI otomatis saat mendaftarkan artikel terbit tanpa DOI', function () {
    Queue::fake();
    $submission = depositArticle($this);
    $submission->update(['status' => SubmissionStatus::Published]);
    $submission->metadata()->update(['doi' => null]);

    $this->actingAs($this->eic)->post(route('journal.editorial.production.doi.register', [$this->journal, $submission]), ['doi' => ''])
        ->assertSessionHasNoErrors();

    expect($submission->metadata()->first()->doi)->toStartWith('10.12345/jti.');
    Queue::assertPushed(DepositArticleDoi::class, 1);
});

it('menolak DOI dengan prefix lain saat pendaftaran', function () {
    Queue::fake();
    $submission = depositArticle($this);
    $submission->update(['status' => SubmissionStatus::Published]);

    $this->actingAs($this->eic)->post(route('journal.editorial.production.doi.register', [$this->journal, $submission]), ['doi' => '10.123456/lain.1'])
        ->assertSessionHasErrors('doi');

    Queue::assertNothingPushed();
    expect($submission->metadata()->first()->doi)->toBe('10.12345/jti.2026.0001');
});

it('menulis tanggal terbit sebenarnya dalam WITA, bukan tahun edisi', function () {
    $submission = depositArticle($this);
    $this->issue->update(['published_at' => '2026-12-31 20:00:00']);

    $xml = app(CrossrefXml::class)->build($submission, $submission->metadata, $this->issue->fresh(), $this->journal);

    expect($xml)->toMatch('#<month>01</month>\s*<day>01</day>\s*<year>2027</year>#')
        ->toContain('start_date="2027-01-01"')
        ->not->toContain('<year>2026</year>');
});

it('memakai tahun edisi bila edisi belum punya tanggal terbit', function () {
    $submission = depositArticle($this);

    $xml = app(CrossrefXml::class)->build($submission, $submission->metadata, $this->issue->fresh(), $this->journal);

    expect($xml)->toContain('<year>2026</year>')->not->toContain('<month>');
});

it('menyertakan abstrak per paragraf dan daftar pustaka beserta DOI-nya', function () {
    $submission = depositArticle($this);
    $submission->update(['abstract' => "Paragraf satu\nmasih satu.\n\nParagraf <dua> & akhir.\x0B"]);
    $submission->metadata()->update(['references_text' => "Santoso, B. (2025). Judul. https://doi.org/10.5555/rujukan.1\n\nBuku tanpa DOI."]);

    $xml = app(CrossrefXml::class)->build($submission->fresh(), $submission->metadata()->first(), $this->issue, $this->journal);

    $document = new DOMDocument;
    expect($document->loadXML($xml))->toBeTrue();
    $path = new DOMXPath($document);
    $path->registerNamespace('cr', 'http://www.crossref.org/schema/5.3.1');
    $path->registerNamespace('jats', 'http://www.ncbi.nlm.nih.gov/JATS1');
    $texts = fn (string $query): array => array_map(fn (DOMNode $node) => $node->textContent, iterator_to_array($path->query($query)));

    expect($texts('//cr:journal_article/jats:abstract/jats:p'))->toBe(['Paragraf satu masih satu.', 'Paragraf <dua> & akhir.'])
        ->and($texts('//cr:citation_list/cr:citation/@key'))->toBe(['ref1', 'ref2'])
        ->and($texts('//cr:citation_list/cr:citation/cr:doi'))->toBe(['10.5555/rujukan.1'])
        ->and($texts('//cr:citation_list/cr:citation/cr:unstructured_citation'))->toBe(['Santoso, B. (2025). Judul. https://doi.org/10.5555/rujukan.1', 'Buku tanpa DOI.'])
        // Urutan elemen ditentukan skema Crossref
        ->and($path->query('//jats:abstract/following-sibling::cr:publication_date')->length)->toBe(1)
        ->and($path->query('//cr:doi_data/following-sibling::cr:citation_list')->length)->toBe(1);
});

it('tidak menulis abstrak atau daftar pustaka yang kosong', function () {
    $submission = depositArticle($this);
    $submission->update(['abstract' => '  ']);

    $xml = app(CrossrefXml::class)->build($submission->fresh(), $submission->metadata()->first(), $this->issue, $this->journal);

    expect($xml)->not->toContain('abstract')->not->toContain('citation_list');
});

it('menampilkan dan mengunduh XML Crossref untuk EIC tanpa mengirim apa pun', function () {
    Http::fake();
    $submission = depositArticle($this);
    $url        = route('journal.editorial.production.crossref-xml', [$this->journal, $submission]);

    $this->actingAs($this->eic)->get($url)->assertOk()
        ->assertSee('&lt;doi&gt;10.12345/jti.2026.0001&lt;/doi&gt;', false)
        ->assertDontSee('rahasia-banget');

    $this->actingAs($this->eic)->get($url.'?unduh=1')->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<doi>10.12345/jti.2026.0001</doi>', false);

    Http::assertNothingSent();
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_NONE);
});

it('menolak pratinjau XML untuk selain EIC dan memberi galat bila belum ada DOI', function () {
    $submission = depositArticle($this);
    $url        = route('journal.editorial.production.crossref-xml', [$this->journal, $submission]);
    $sectionEd  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $submission->update(['section_editor_id' => $sectionEd->id]);

    $this->actingAs($sectionEd)->get($url)->assertForbidden();

    $submission->metadata()->update(['doi' => null]);
    $this->actingAs($this->eic)->get($url)->assertSessionHasErrors('production');
});
