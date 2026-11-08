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
function searchableArticle(Journal $journal, string $title, array $authors = ['Penulis Umum'], array $attributes = [], string $issueState = 'published', string $keywords = 'umum'): Submission
{
    $issue      = Issue::factory()->{$issueState}()->create(['journal_id' => $journal->id]);
    $submission = Submission::factory()->create(array_merge([
        'journal_id' => $journal->id, 'title' => $title, 'status' => SubmissionStatus::Published, 'published_at' => '2026-05-10 08:00:00',
    ], $attributes));
    foreach ($authors as $i => $name) {
        SubmissionAuthor::factory()->create(['submission_id' => $submission->id, 'author_name' => $name, 'author_order' => $i + 1]);
    }
    IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id]);
    ArticleMetadata::factory()->create(['submission_id' => $submission->id, 'keywords' => $keywords]);

    return $submission;
}

beforeEach(function () {
    $this->journal = Journal::factory()->create(['status' => 'active', 'name' => 'Jurnal Satu', 'slug' => 'jurnal-satu']);
    $this->other   = Journal::factory()->create(['status' => 'active', 'name' => 'Jurnal Dua', 'slug' => 'jurnal-dua']);
});

it('mencari artikel lewat judul, abstrak, dan kata kunci', function () {
    searchableArticle($this->journal, 'Model Pembelajaran Sains');
    searchableArticle($this->journal, 'Judul Lain A', attributes: ['abstract' => 'Membahas mangrove pesisir']);
    searchableArticle($this->journal, 'Judul Lain B', keywords: 'ekowisata, konservasi');
    searchableArticle($this->journal, 'Tidak Terkait');

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'Pembelajaran']))->assertOk()->assertSee('Model Pembelajaran Sains')->assertDontSee('Tidak Terkait');
    $this->get(route('portal', ['type' => 'artikel', 'q' => 'mangrove']))->assertOk()->assertSee('Judul Lain A')->assertDontSee('Tidak Terkait');
    $this->get(route('portal', ['type' => 'artikel', 'q' => 'ekowisata']))->assertOk()->assertSee('Judul Lain B')->assertDontSee('Tidak Terkait');
});

it('hanya menampilkan artikel terbit di hasil pencarian artikel dan penulis', function () {
    searchableArticle($this->journal, 'Kata Uji Terbit', ['Nur Aisyah']);
    searchableArticle($this->journal, 'Kata Uji Ditarik', ['Nur Aisyah'], ['status' => SubmissionStatus::Withdrawn]);
    searchableArticle($this->journal, 'Kata Uji Terjadwal', ['Nur Aisyah'], ['status' => SubmissionStatus::Scheduled], 'scheduled');
    searchableArticle($this->journal, 'Kata Uji Edisi Draf', ['Nur Aisyah'], issueState: 'draft');
    $archived = Journal::factory()->create(['status' => 'archived']);
    searchableArticle($archived, 'Kata Uji Jurnal Arsip', ['Nur Aisyah']);

    foreach (['artikel' => 'Kata Uji', 'penulis' => 'Aisyah'] as $type => $q) {
        $this->get(route('portal', ['type' => $type, 'q' => $q]))
            ->assertOk()
            ->assertSee('Kata Uji Terbit')
            ->assertDontSee('Kata Uji Ditarik')
            ->assertDontSee('Kata Uji Terjadwal')
            ->assertDontSee('Kata Uji Edisi Draf')
            ->assertDontSee('Kata Uji Jurnal Arsip');
    }
});

it('membatasi pencarian ke satu jurnal dan mengabaikan jurnal yang tidak dikenal', function () {
    searchableArticle($this->journal, 'Riset Pesisir Satu', ['Penulis A']);
    searchableArticle($this->other, 'Riset Pesisir Dua', ['Penulis A']);

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'Riset', 'jurnal' => 'jurnal-satu']))
        ->assertSee('Riset Pesisir Satu')->assertDontSee('Riset Pesisir Dua');
    $this->get(route('portal', ['type' => 'penulis', 'q' => 'Penulis A', 'jurnal' => 'jurnal-dua']))
        ->assertSee('Riset Pesisir Dua')->assertDontSee('Riset Pesisir Satu');
    $this->get(route('portal', ['type' => 'artikel', 'q' => 'Riset', 'jurnal' => 'tidak-ada']))
        ->assertSee('Riset Pesisir Satu')->assertSee('Riset Pesisir Dua');
});

it('menyaring artikel menurut tahun terbit dan menawarkan tahun yang ada', function () {
    searchableArticle($this->journal, 'Riset Lama', attributes: ['published_at' => '2024-03-01 08:00:00']);
    searchableArticle($this->journal, 'Riset Baru', attributes: ['published_at' => '2026-03-01 08:00:00']);

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'Riset', 'tahun' => 2024]))
        ->assertSee('Riset Lama')->assertDontSee('Riset Baru')
        ->assertSee('<option value="2026"', false)->assertSee('<option value="2024"', false)->assertDontSee('<option value="2025"', false);
});

it('mengurutkan hasil: judul cocok dulu pada relevan, terbaru menurut tanggal', function () {
    searchableArticle($this->journal, 'Lain', attributes: ['abstract' => 'membahas laut', 'published_at' => '2026-09-01 08:00:00']);
    searchableArticle($this->journal, 'Laut Dalam', attributes: ['published_at' => '2026-01-01 08:00:00']);

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'laut']))->assertSeeInOrder(['Laut Dalam', 'Lain']);
    $this->get(route('portal', ['type' => 'artikel', 'q' => 'laut', 'sort' => 'terbaru']))->assertSeeInOrder(['Lain', 'Laut Dalam']);
});

it('membagi hasil per halaman dan mempertahankan kata kunci di tautan halaman', function () {
    foreach (range(1, 11) as $i) {
        searchableArticle($this->journal, 'Artikel Massal '.str_pad($i, 2, '0', STR_PAD_LEFT), attributes: ['published_at' => now()->subDays($i)]);
    }

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'Massal']))
        ->assertOk()
        ->assertSee('Menampilkan 1–10 dari 11 artikel')
        ->assertSee('Artikel Massal 01')
        ->assertDontSee('Artikel Massal 11')
        ->assertSee('q=Massal', false);

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'Massal', 'page' => 2]))
        ->assertSee('Menampilkan 11–11 dari 11 artikel')
        ->assertSee('Artikel Massal 11')
        ->assertDontSee('Artikel Massal 01');
});

it('mencari penulis dan menampilkan semua artikel terbitnya', function () {
    searchableArticle($this->journal, 'Karya Pertama', ['Nur Aisyah', 'Andi Pratama']);
    searchableArticle($this->other, 'Karya Kedua', ['Rahmat Hidayat', 'Nur Aisyah']);
    searchableArticle($this->journal, 'Karya Orang Lain', ['Budi Santoso']);

    $this->get(route('portal', ['type' => 'penulis', 'q' => 'Aisyah']))
        ->assertOk()
        ->assertSee('Karya Pertama')
        ->assertSee('Karya Kedua')
        ->assertDontSee('Karya Orang Lain')
        ->assertSee('Nur Aisyah')
        ->assertSee('2 artikel');
});

it('menampilkan pesan kosong dan tidak mencari tanpa kata kunci', function () {
    searchableArticle($this->journal, 'Ada Artikel');

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'zzzzzz']))->assertOk()->assertSee('Belum ada artikel yang sesuai');
    $this->get(route('portal', ['type' => 'penulis', 'q' => 'zzzzzz']))->assertOk()->assertSee('Belum ada publikasi terkait penulis yang sesuai');
    $this->get(route('portal', ['type' => 'artikel']))->assertOk()->assertDontSee('Ada Artikel');
});

it('memperlakukan karakter wildcard sebagai teks biasa', function () {
    searchableArticle($this->journal, 'Judul Biasa');

    $this->get(route('portal', ['type' => 'artikel', 'q' => '%']))->assertOk()->assertDontSee('Judul Biasa');
    $this->get(route('portal', ['type' => 'penulis', 'q' => '_']))->assertOk()->assertDontSee('Judul Biasa');
});

it('menampilkan tombol Unduh PDF dan Kutip pada hasil pencarian tanpa membuka path berkas', function () {
    $submission = searchableArticle($this->journal, 'Artikel Berberkas');
    $galley     = ProductionFile::factory()->public()->create(['submission_id' => $submission->id, 'storage_path' => 'rahasia/path.pdf']);

    $this->get(route('portal', ['type' => 'artikel', 'q' => 'Berberkas']))
        ->assertOk()
        ->assertSee(route('journal.article.download', [$this->journal, $submission->id, $galley->id]), false)
        ->assertSee('Kutip')
        ->assertDontSee('rahasia/path.pdf');
});

it('memberi catatan bahwa penulis bernama sama digabung saat ada kartu penulis', function () {
    searchableArticle($this->journal, 'Artikel Catatan', ['Catatan Penulis']);

    $this->get(route('portal', ['type' => 'penulis', 'q' => 'Catatan Penulis']))
        ->assertOk()
        ->assertSee('Penulis dengan nama yang sama digabung');

    $this->get(route('portal', ['type' => 'penulis', 'q' => 'TidakAdaPenulisIni']))
        ->assertOk()
        ->assertDontSee('Penulis dengan nama yang sama digabung');
});
