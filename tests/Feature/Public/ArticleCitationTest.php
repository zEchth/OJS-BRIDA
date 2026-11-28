<?php

use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\Submission;
use App\Models\SubmissionAuthor;

/**
 * @param  list<string>  $authors
 */
function citableArticle(array $authors, ?string $doi = '10.47353/sibatik.v5i8.5389', SubmissionStatus $status = SubmissionStatus::Published, string $issueState = 'published'): array
{
    $journal = Journal::factory()->create([
        'status' => 'active', 'name' => 'Jurnal Uji', 'publisher' => 'BRIDA Makassar', 'eissn' => '1000-2883', 'issn' => null,
    ]);
    $issue      = Issue::factory()->{$issueState}()->create(['journal_id' => $journal->id, 'volume' => '6', 'number' => '8', 'year' => 2026]);
    $submission = Submission::factory()->create([
        'journal_id'   => $journal->id, 'title' => 'Tanggung Jawab & Hukum', 'status' => $status,
        'published_at' => '2026-09-15 08:00:00', 'abstract' => 'Abstrak singkat.',
    ]);
    foreach ($authors as $i => $name) {
        SubmissionAuthor::factory()->create(['submission_id' => $submission->id, 'author_name' => $name, 'author_order' => $i + 1]);
    }
    IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id, 'page_start' => '3504', 'page_end' => '3520']);
    $metadata = ArticleMetadata::factory()->create(['submission_id' => $submission->id, 'keywords' => 'hukum, pesisir', 'language' => 'id', 'doi' => $doi]);

    return [$journal, $submission, $metadata];
}

it('menyusun sitasi APA untuk satu penulis dengan DOI', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita']);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertSee('Fitrianita, I. (2026). Tanggung Jawab &amp; Hukum. Jurnal Uji, 6(8), 3504–3520. https://doi.org/10.47353/sibatik.v5i8.5389', false);
});

it('menyusun sitasi APA untuk banyak penulis', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita', 'Ludia Jemima I. R. Reumy', 'Budi Santoso']);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertSee('Fitrianita, I., Reumy, L. J. I. R., &amp; Santoso, B. (2026).', false);
});

it('memakai dua penulis tanpa koma sebelum ampersand berlebih', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita', 'Budi Santoso']);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertSee('Fitrianita, I., &amp; Santoso, B. (2026).', false);
});

it('memakai alamat halaman artikel sebagai pengganti DOI pada sitasi APA bila DOI kosong', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita'], null);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertSee(route('journal.home', $journal).'/artikel/'.$submission->id, false)
        ->assertDontSee('doi.org/10');
});

it('mengunduh BibTeX untuk banyak penulis dengan DOI', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita', 'Budi Santoso']);

    $response = $this->get(route('journal.article.cite', [$journal, $submission->id, 'bibtex']));

    $response->assertOk()->assertDownload('artikel-'.$submission->id.'.bib');
    $body = $response->getContent();

    expect($body)
        ->toContain('@article{fitrianita2026_'.$submission->id.',')
        ->toContain('author = {Fitrianita, Ika and Santoso, Budi}')
        ->toContain('title = {{Tanggung Jawab \\& Hukum}}')
        ->toContain('journal = {Jurnal Uji}')
        ->toContain('year = {2026}')
        ->toContain('volume = {6}')
        ->toContain('number = {8}')
        ->toContain('pages = {3504--3520}')
        ->toContain('doi = {10.47353/sibatik.v5i8.5389}')
        ->toContain('issn = {1000-2883}');
});

it('mengunduh BibTeX tanpa DOI tanpa baris doi', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita'], null);

    $body = $this->get(route('journal.article.cite', [$journal, $submission->id, 'bibtex']))->getContent();

    expect($body)->not->toContain('doi =')->toContain('url = {');
});

it('mengunduh RIS dengan semua penulis dan kata kunci', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita', 'Budi Santoso']);

    $response = $this->get(route('journal.article.cite', [$journal, $submission->id, 'ris']));
    $response->assertOk()->assertDownload('artikel-'.$submission->id.'.ris');
    $body = $response->getContent();

    expect($body)
        ->toStartWith("TY  - JOUR\r\n")
        ->toContain("AU  - Fitrianita, Ika\r\nAU  - Santoso, Budi\r\n")
        ->toContain("TI  - Tanggung Jawab & Hukum\r\n")
        ->toContain("T2  - Jurnal Uji\r\n")
        ->toContain("PY  - 2026\r\n")
        ->toContain("VL  - 6\r\nIS  - 8\r\nSP  - 3504\r\nEP  - 3520\r\n")
        ->toContain("DO  - 10.47353/sibatik.v5i8.5389\r\n")
        ->toContain("KW  - hukum\r\nKW  - pesisir\r\n")
        ->toEndWith("ER  - \r\n");
});

it('mengunduh RIS tanpa DOI tanpa baris DO', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita'], null);

    expect($this->get(route('journal.article.cite', [$journal, $submission->id, 'ris']))->getContent())->not->toContain('DO  -');
});

it('menolak sitasi untuk artikel tak terbit, format tak dikenal, dan jurnal lain', function () {
    [$journal, $withdrawn]    = citableArticle(['A B'], '10.1/a', status: SubmissionStatus::Withdrawn);
    [$draftJournal, $inDraft] = citableArticle(['C D'], '10.1/b', issueState: 'draft');
    [$published, $ok]         = citableArticle(['E F'], '10.1/c');

    foreach (['bibtex', 'ris'] as $format) {
        $this->get(route('journal.article.cite', [$journal, $withdrawn->id, $format]))->assertNotFound();
        $this->get(route('journal.article.cite', [$draftJournal, $inDraft->id, $format]))->assertNotFound();
        $this->get(route('journal.article.cite', [$journal, $ok->id, $format]))->assertNotFound();
    }

    $this->get(route('journal.home', $published).'/artikel/'.$ok->id.'/kutip/endnote')->assertNotFound();
});

it('memindahkan judul ke posisi penulis pada sitasi APA bila artikel tanpa penulis', function () {
    [$journal, $submission] = citableArticle([]);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertSee('Tanggung Jawab &amp; Hukum. (2026). Jurnal Uji, 6(8), 3504–3520.', false);

    $this->get(route('journal.article.cite', [$journal, $submission->id, 'ris']))->assertOk();
    $this->get(route('journal.article.cite', [$journal, $submission->id, 'bibtex']))->assertOk()->assertDontSee('author =');
});

it('memasang metadata Highwire dan Dublin Core di kepala halaman artikel terbit', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita', 'Budi Santoso']);
    $galley                 = ProductionFile::factory()->public()->create(['submission_id' => $submission->id]);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertSee('<meta name="citation_title" content="Tanggung Jawab &amp; Hukum">', false)
        ->assertSee('<meta name="citation_author" content="Ika Fitrianita">', false)
        ->assertSee('<meta name="citation_author" content="Budi Santoso">', false)
        ->assertSee('<meta name="citation_publication_date" content="2026/09/15">', false)
        ->assertSee('<meta name="citation_journal_title" content="Jurnal Uji">', false)
        ->assertSee('<meta name="citation_volume" content="6">', false)
        ->assertSee('<meta name="citation_issue" content="8">', false)
        ->assertSee('<meta name="citation_firstpage" content="3504">', false)
        ->assertSee('<meta name="citation_doi" content="10.47353/sibatik.v5i8.5389">', false)
        ->assertSee('<meta name="citation_keywords" content="pesisir">', false)
        ->assertSee('<meta name="citation_pdf_url" content="'.route('journal.article.download', [$journal, $submission->id, $galley->id]).'">', false)
        ->assertSee('<meta name="DC.Title" content="Tanggung Jawab &amp; Hukum">', false)
        ->assertSee('<meta name="DC.Identifier.URI"', false);
});

it('tidak memasang citation_pdf_url tanpa galley publik dan tidak memasang metadata di halaman artikel yang tidak publik', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita'], '10.1/x');
    ProductionFile::factory()->create(['submission_id' => $submission->id, 'is_public' => false]);

    $this->get(route('journal.article', [$journal, $submission->id]))->assertOk()->assertDontSee('citation_pdf_url');

    [$otherJournal, $withdrawn] = citableArticle(['A B'], '10.1/y', SubmissionStatus::Withdrawn);
    $this->get(route('journal.article', [$otherJournal, $withdrawn->id]))->assertNotFound()->assertDontSee('citation_title');
});

it('tidak memasang metadata artikel di halaman publik lain', function () {
    [$journal] = citableArticle(['Ika Fitrianita']);

    $this->get(route('journal.home', $journal))->assertOk()->assertDontSee('citation_title');
    $this->get(route('journal.archive', $journal))->assertOk()->assertDontSee('citation_title');
});

it('menampilkan artikel terkait yang berbagi kata kunci dan menyembunyikan yang tidak', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita']);
    $issue                  = $submission->issueArticle->issue;

    $makeRelated = function (string $title, string $keywords) use ($journal, $issue) {
        $related = Submission::factory()->create([
            'journal_id' => $journal->id, 'title' => $title, 'status' => SubmissionStatus::Published, 'published_at' => '2026-09-16 08:00:00',
        ]);
        IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $related->id]);
        ArticleMetadata::factory()->create(['submission_id' => $related->id, 'keywords' => $keywords]);
    };
    $makeRelated('Artikel Serumpun', 'pesisir, ekonomi');
    $makeRelated('Artikel Asing', 'astronomi');

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertSee('Artikel terkait')
        ->assertSee('Artikel Serumpun')
        ->assertDontSee('Artikel Asing');
});

it('menampilkan tab biografi penulis dengan afiliasi dan asal negara penulis', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita']);
    $submission->contributors()->first()->update(['affiliation' => 'Universitas Hasanuddin', 'country' => 'ID']);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertSee('Biografi penulis')
        ->assertSee('Universitas Hasanuddin')
        ->assertSee('Asal penulis: Indonesia');
});

it('menyembunyikan tab biografi penulis bila tidak ada afiliasi maupun negara', function () {
    [$journal, $submission] = citableArticle(['Ika Fitrianita']);
    $submission->contributors()->first()->update(['affiliation' => null, 'country' => null]);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertDontSee('Biografi penulis');
});

it('menautkan DOI yang tertulis di daftar pustaka halaman artikel', function () {
    [$journal, $submission, $metadata] = citableArticle(['Ika Fitrianita']);
    $metadata->update(['references_text' => 'Santoso, B. (2025). Judul. doi:10.5555/rujukan.1.']);

    $this->get(route('journal.article', [$journal, $submission->id]))
        ->assertOk()
        ->assertSee('<a href="https://doi.org/10.5555/rujukan.1"', false);
});
