<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Support\ProductionPanel;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->issue   = Issue::factory()->create(['journal_id' => $this->journal->id]);
});

/** Artikel di production yang siap dijadwalkan (galley PDF, bahasa, lisensi, dan galley disetujui author). */
/** $proof: approved | none | pending (belum dijawab) | changes (perbaikan diminta, belum dikerjakan) | revised (perbaikan dikerjakan). */
function readyArticle(object $test, array $attributes = [], bool $galley = true, bool $metadata = true, string $proof = 'approved'): Submission
{
    $submission = Submission::factory()->submitted()->create($attributes + [
        'journal_id' => $test->journal->id,
        'status'     => SubmissionStatus::InProduction,
    ]);
    $galley && ProductionFile::factory()->create(['submission_id' => $submission->id]);
    match ($proof) {
        'approved' => ProductionProof::factory()->approved()->create(['submission_id' => $submission->id]),
        'pending'  => ProductionProof::factory()->create(['submission_id' => $submission->id]),
        'changes'  => ProductionProof::factory()->changesRequested()->create(['submission_id' => $submission->id]),
        'revised'  => ProductionProof::factory()->revised()->create(['submission_id' => $submission->id]),
        default    => null,
    };
    $metadata && ArticleMetadata::factory()->create(['submission_id' => $submission->id]);

    return $submission;
}

function composeUrl(object $test, string $name, mixed ...$extra): string
{
    return route("journal.editorial.issues.{$name}", [$test->journal, $test->issue, ...$extra]);
}

it('menyamakan scope siap dijadwalkan dengan kesiapan di tab Produksi', function () {
    $cases = [
        'siap'                           => readyArticle($this),
        'tanpa galley'                   => readyArticle($this, [], galley: false),
        'tanpa metadata'                 => readyArticle($this, [], metadata: false),
        'tanpa bahasa'                   => tap(readyArticle($this), fn ($s) => $s->metadata->update(['language' => null])),
        'lisensi kosong'                 => tap(readyArticle($this), fn ($s) => $s->metadata->update(['license_url' => ''])),
        'belum production'               => readyArticle($this, ['status' => SubmissionStatus::InCopyediting]),
        'galley belum dikirim ke author' => readyArticle($this, proof: 'none'),
        'author belum menjawab'          => readyArticle($this, proof: 'pending'),
        'perbaikan belum dikerjakan'     => readyArticle($this, proof: 'changes'),
        'perbaikan sudah dikerjakan'     => readyArticle($this, proof: 'revised'),
    ];
    $inIssue = readyArticle($this);
    IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'submission_id' => $inIssue->id]);

    $ready = Submission::readyToSchedule()->pluck('id')->all();

    foreach ($cases as $name => $submission) {
        $derived = $submission->status === SubmissionStatus::InProduction && ProductionPanel::readiness($submission->fresh())['ready'];
        expect(in_array($submission->id, $ready, true))->toBe($derived, $name);
    }

    expect($ready)->not->toContain($inIssue->id)->toContain($cases['siap']->id);
});

it('menampilkan susunan edisi dan hanya artikel siap yang belum masuk edisi sebagai kandidat', function () {
    $ready    = readyArticle($this, ['title' => 'Kandidat Siap']);
    $notReady = readyArticle($this, ['title' => 'Kandidat Belum'], galley: false);
    $placed   = readyArticle($this, ['title' => 'Sudah Di Edisi Lain']);
    IssueArticle::factory()->create(['issue_id' => Issue::factory()->create(['journal_id' => $this->journal->id])->id, 'submission_id' => $placed->id]);
    $foreign = Submission::factory()->submitted()->create(['status' => SubmissionStatus::InProduction, 'title' => 'Jurnal Lain']);
    ProductionFile::factory()->create(['submission_id' => $foreign->id]);
    ProductionProof::factory()->approved()->create(['submission_id' => $foreign->id]);
    ArticleMetadata::factory()->create(['submission_id' => $foreign->id]);
    $own = readyArticle($this, ['author_id' => $this->eic->id, 'title' => 'Tulisan EIC']);

    $page = $this->actingAs($this->eic)->get(composeUrl($this, 'show'))->assertOk();

    expect($page->viewData('candidates')->pluck('id')->all())->toBe([$ready->id]);
    $page->assertSee('Kandidat Siap')->assertDontSee('Kandidat Belum')->assertDontSee('Sudah Di Edisi Lain')->assertDontSee('Jurnal Lain')->assertDontSee('Tulisan EIC');
});

it('memasukkan artikel ke edisi di urutan terakhir dan mencatat log', function () {
    $first  = readyArticle($this);
    $second = readyArticle($this);

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $first->id])
        ->assertRedirect(composeUrl($this, 'show'))->assertSessionHasNoErrors();
    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $second->id])->assertSessionHasNoErrors();

    expect($this->issue->articles()->pluck('submission_id')->all())->toBe([$first->id, $second->id])
        ->and($this->issue->articles()->pluck('sequence')->all())->toBe([1, 2])
        ->and($first->fresh()->status)->toBe(SubmissionStatus::InProduction);

    $this->assertDatabaseHas('submission_logs', ['submission_id' => $first->id, 'action' => 'issue_article_added', 'user_id' => $this->eic->id]);
});

it('menolak artikel yang belum siap, bukan milik jurnal ini, atau sudah di edisi lain', function (string $case) {
    $submission = match ($case) {
        'belum siap'  => readyArticle($this, [], galley: false),
        'jurnal lain' => tap(Submission::factory()->submitted()->create(['status' => SubmissionStatus::InProduction]), function ($s) {
            ProductionFile::factory()->create(['submission_id' => $s->id]);
            ProductionProof::factory()->approved()->create(['submission_id' => $s->id]);
            ArticleMetadata::factory()->create(['submission_id' => $s->id]);
        }),
        'edisi lain' => tap(readyArticle($this), fn ($s) => IssueArticle::factory()->create(['issue_id' => Issue::factory()->create(['journal_id' => $this->journal->id])->id, 'submission_id' => $s->id])),
    };

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $submission->id])->assertSessionHasErrors('submission_id');

    expect($this->issue->articles()->count())->toBe(0);
})->with(['belum siap', 'jurnal lain', 'edisi lain']);

it('tidak memasukkan artikel dua kali bila dikirim berturut-turut', function () {
    $article = readyArticle($this);

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $article->id])->assertSessionHasNoErrors();
    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $article->id])->assertSessionHasErrors('submission_id');

    expect(IssueArticle::count())->toBe(1);
});

it('menolak EIC mengatur naskah yang ia tulis sendiri, tetapi EIC lain boleh', function () {
    $own = readyArticle($this, ['author_id' => $this->eic->id]);
    $co  = readyArticle($this);
    SubmissionAuthor::factory()->create(['submission_id' => $co->id, 'user_id' => $this->eic->id]);
    $otherEic = userWithRole(RoleSlug::Eic, $this->journal);

    foreach ([$own, $co] as $submission) {
        $this->actingAs($this->eic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $submission->id])->assertSessionHasErrors('submission_id');
    }
    expect($this->issue->articles()->count())->toBe(0);

    $this->actingAs($otherEic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $own->id])->assertSessionHasNoErrors();
    expect($this->issue->articles()->count())->toBe(1);

    $placement = $this->issue->articles()->first();
    $this->actingAs($this->eic)->delete(composeUrl($this, 'articles.destroy', $placement))->assertSessionHasErrors('issue');
    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.move', $placement), ['direction' => 'down'])->assertSessionHasErrors('issue');
    expect($this->issue->articles()->count())->toBe(1);

    $page = $this->actingAs($this->eic)->get(composeUrl($this, 'show'))->assertOk();
    $page->assertSee('hanya EIC lain yang dapat mengaturnya');
});

it('menjadwalkan artikel yang dimasukkan ke edisi terjadwal dan mengembalikannya saat dikeluarkan', function () {
    $this->issue->update(['status' => Issue::STATUS_SCHEDULED, 'published_at' => now()->addWeek()]);
    $article = readyArticle($this);

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.store'), ['submission_id' => $article->id])->assertSessionHasNoErrors();

    expect($article->fresh()->status)->toBe(SubmissionStatus::Scheduled);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $article->id, 'action' => 'issue_article_added', 'from_status' => 'in_production', 'to_status' => 'scheduled']);

    $placement = $this->issue->articles()->first();
    $this->actingAs($this->eic)->delete(composeUrl($this, 'articles.destroy', $placement))->assertSessionHasNoErrors();

    expect($article->fresh()->status)->toBe(SubmissionStatus::InProduction);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $article->id, 'action' => 'issue_article_removed', 'from_status' => 'scheduled', 'to_status' => 'in_production']);
});

it('mengeluarkan artikel dan merapikan urutan', function () {
    $articles = collect(range(1, 3))->map(fn ($i) => IssueArticle::factory()->create([
        'issue_id' => $this->issue->id, 'sequence' => $i, 'submission_id' => readyArticle($this)->id,
    ]));

    $this->actingAs($this->eic)->delete(composeUrl($this, 'articles.destroy', $articles[0]))->assertSessionHasNoErrors();

    expect($this->issue->articles()->pluck('id')->all())->toBe([$articles[1]->id, $articles[2]->id])
        ->and($this->issue->articles()->pluck('sequence')->all())->toBe([1, 2]);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $articles[0]->submission_id, 'action' => 'issue_article_removed']);
});

it('tidak mengeluarkan artikel dari edisi lain lewat URL edisi ini', function () {
    $foreign = IssueArticle::factory()->create(['issue_id' => Issue::factory()->create(['journal_id' => $this->journal->id])->id]);

    $this->actingAs($this->eic)->delete(composeUrl($this, 'articles.destroy', $foreign))->assertNotFound();
    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.move', $foreign), ['direction' => 'up'])->assertNotFound();

    expect(IssueArticle::count())->toBe(1);
});

it('menukar urutan naik dan turun, dan tidak berbuat apa-apa di ujung', function () {
    $a = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id]);
    $b = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 2, 'submission_id' => readyArticle($this)->id]);
    $c = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 3, 'submission_id' => readyArticle($this)->id]);

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.move', $c), ['direction' => 'up'])->assertSessionHasNoErrors();
    expect($this->issue->articles()->pluck('id')->all())->toBe([$a->id, $c->id, $b->id]);

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.move', $a), ['direction' => 'up']);
    expect($this->issue->articles()->pluck('id')->all())->toBe([$a->id, $c->id, $b->id]);

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.move', $a), ['direction' => 'down']);
    expect($this->issue->articles()->pluck('id')->all())->toBe([$c->id, $a->id, $b->id])
        ->and($this->issue->articles()->pluck('sequence')->all())->toBe([1, 2, 3]);

    $this->actingAs($this->eic)->post(composeUrl($this, 'articles.move', $a), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
});

it('memindah artikel langsung ke posisi tujuan lewat daftar seret dan menjawab 204', function () {
    $a = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id]);
    $b = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 2, 'submission_id' => readyArticle($this)->id]);
    $c = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 3, 'submission_id' => readyArticle($this)->id]);

    $this->actingAs($this->eic)->postJson(composeUrl($this, 'articles.move', $a), ['position' => 3])->assertNoContent();
    expect($this->issue->articles()->pluck('id')->all())->toBe([$b->id, $c->id, $a->id])
        ->and($this->issue->articles()->pluck('sequence')->all())->toBe([1, 2, 3]);

    $this->actingAs($this->eic)->postJson(composeUrl($this, 'articles.move', $a), ['position' => 99])->assertNoContent();
    expect($this->issue->articles()->pluck('id')->all())->toBe([$b->id, $c->id, $a->id]);

    $this->actingAs($this->eic)->postJson(composeUrl($this, 'articles.move', $a), ['position' => 0])->assertUnprocessable();
    $this->actingAs($this->eic)->postJson(composeUrl($this, 'articles.move', $a), [])->assertUnprocessable();
});

it('menampilkan pegangan seret di daftar artikel edisi', function () {
    IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id]);

    $this->actingAs($this->eic)->get(route('journal.editorial.issues.show', [$this->journal, $this->issue]))
        ->assertOk()
        ->assertSee('reorderList()', false)
        ->assertSee('data-reorder-handle', false)
        ->assertDontSee('name="direction"', false);
});

it('menyiapkan bilah simpan halaman yang membandingkan isian dengan nilai tersimpan', function () {
    $article = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id, 'page_start' => '1', 'page_end' => null]);

    $this->actingAs($this->eic)->get(route('journal.editorial.issues.show', [$this->journal, $this->issue]))
        ->assertOk()
        ->assertSee('x-data="unsavedForm"', false)
        ->assertSee('x-show="dirty" x-cloak', false)
        ->assertSee('data-saved="'.e(json_encode(["pages[{$article->id}][start]" => '1', "pages[{$article->id}][end]" => null])).'"', false);
});

it('menempatkan aksi edisi di kartu Ringkasan edisi dengan satu tombol emas', function () {
    IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id]);

    $html = $this->actingAs($this->eic)->get(route('journal.editorial.issues.show', [$this->journal, $this->issue]))
        ->assertSeeInOrder(['Ringkasan edisi', 'Ubah data', 'Jadwalkan terbit', 'Terbitkan sekarang', 'Artikel dalam edisi', 'Tambah artikel', 'Simpan halaman'])
        ->assertDontSee('>Penerbitan<', false)
        ->getContent();

    $main   = Str::betweenFirst($html, '<main', '</main>');
    $before = Str::before($main, 'role="dialog"');

    expect(substr_count($before, 'bg-gold text-ink shadow-btn-gold'))->toBe(1)
        ->and($main)->not->toContain('@js(')
        ->and($main)->toContain("\$dispatch('issue-modal', JSON.parse(");
});

it('menyimpan halaman awal dan akhir', function () {
    $a = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id, 'page_start' => null, 'page_end' => null]);
    $b = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 2, 'submission_id' => readyArticle($this)->id]);

    $this->actingAs($this->eic)->put(composeUrl($this, 'pages.update'), ['pages' => [
        $a->id => ['start' => '1', 'end' => '12'],
        $b->id => ['start' => 'iv', 'end' => ''],
    ]])->assertRedirect(composeUrl($this, 'show'))->assertSessionHasNoErrors();

    expect($a->fresh()->page_start)->toBe('1')->and($a->fresh()->page_end)->toBe('12')
        ->and($b->fresh()->page_start)->toBe('iv')->and($b->fresh()->page_end)->toBeNull();
});

it('menolak halaman yang tidak sah', function (array $pages, string $key) {
    $a = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id, 'page_start' => '1', 'page_end' => '5']);

    $this->actingAs($this->eic)->put(composeUrl($this, 'pages.update'), ['pages' => [$a->id => $pages]])->assertSessionHasErrors($key);

    expect($a->fresh()->page_end)->toBe('5');
})->with([
    'simbol'          => [['start' => '1;DROP', 'end' => '3'], 'pages.'.'*'.'.start'],
    'terlalu panjang' => [['start' => str_repeat('1', 21), 'end' => ''], 'pages.'.'*'.'.start'],
]);

it('menolak halaman akhir yang lebih kecil dari halaman awal', function () {
    $a = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this)->id, 'page_start' => '1', 'page_end' => '5']);

    $this->actingAs($this->eic)->put(composeUrl($this, 'pages.update'), ['pages' => [$a->id => ['start' => '20', 'end' => '10']]])->assertSessionHasErrors('pages');

    expect($a->fresh()->page_start)->toBe('1');
});

it('melewati halaman artikel yang ditulis EIC dan mengabaikan artikel di luar edisi', function () {
    $own   = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'sequence' => 1, 'submission_id' => readyArticle($this, ['author_id' => $this->eic->id])->id, 'page_start' => '1', 'page_end' => '2']);
    $other = IssueArticle::factory()->create(['issue_id' => Issue::factory()->create(['journal_id' => $this->journal->id])->id, 'page_start' => '1', 'page_end' => '2']);

    $this->actingAs($this->eic)->put(composeUrl($this, 'pages.update'), ['pages' => [
        $own->id   => ['start' => '9', 'end' => '10'],
        $other->id => ['start' => '9', 'end' => '10'],
    ]])->assertSessionHasNoErrors();

    expect($own->fresh()->page_start)->toBe('1')->and($other->fresh()->page_start)->toBe('1');
});

it('menolak semua perubahan pada edisi terbit atau diarsipkan tetapi tetap bisa dilihat', function (string $state) {
    $issue   = Issue::factory()->{$state}()->create(['journal_id' => $this->journal->id]);
    $placed  = IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => readyArticle($this)->id, 'page_start' => '1', 'page_end' => '2']);
    $another = readyArticle($this);
    $url     = fn (string $name, mixed ...$extra) => route("journal.editorial.issues.{$name}", [$this->journal, $issue, ...$extra]);

    $this->actingAs($this->eic)->get($url('show'))->assertOk()->assertSee('susunannya tidak dapat diubah')->assertSee('Buat edisi baru')->assertSee(route('journal.editorial.issues.store', $this->journal), false)->assertDontSee('Simpan halaman');
    $this->actingAs($this->eic)->post($url('articles.store'), ['submission_id' => $another->id])->assertForbidden();
    $this->actingAs($this->eic)->delete($url('articles.destroy', $placed))->assertForbidden();
    $this->actingAs($this->eic)->post($url('articles.move', $placed), ['direction' => 'up'])->assertForbidden();
    $this->actingAs($this->eic)->put($url('pages.update'), ['pages' => [$placed->id => ['start' => '5', 'end' => '6']]])->assertForbidden();

    expect($placed->fresh()->page_start)->toBe('1')->and($issue->articles()->count())->toBe(1);
})->with(['published', 'archived']);

it('menolak peran lain dan EIC jurnal lain untuk semua aksi penyusunan', function (string $actor) {
    $placed  = IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'submission_id' => readyArticle($this)->id]);
    $another = readyArticle($this);

    $user = match ($actor) {
        'section-editor'    => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'journal-admin'     => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'copy-editor'       => userWithRole(RoleSlug::CopyEditor, $this->journal),
        'author'            => userWithRole(RoleSlug::Author, $this->journal),
        'eic-other-journal' => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $this->actingAs($user)->get(composeUrl($this, 'show'))->assertForbidden();
    $this->actingAs($user)->post(composeUrl($this, 'articles.store'), ['submission_id' => $another->id])->assertForbidden();
    $this->actingAs($user)->delete(composeUrl($this, 'articles.destroy', $placed))->assertForbidden();
    $this->actingAs($user)->post(composeUrl($this, 'articles.move', $placed), ['direction' => 'down'])->assertForbidden();
    $this->actingAs($user)->put(composeUrl($this, 'pages.update'), ['pages' => []])->assertForbidden();

    expect($this->issue->articles()->count())->toBe(1);
})->with(['section-editor', 'journal-admin', 'copy-editor', 'author', 'eic-other-journal']);

it('tidak membuka susunan edisi jurnal lain lewat URL jurnal ini', function () {
    $foreign = Issue::factory()->create();

    $this->actingAs($this->eic)->get(route('journal.editorial.issues.show', [$this->journal, $foreign]))->assertNotFound();
});

it('menautkan daftar edisi ke halaman susunan', function () {
    $this->actingAs($this->eic)->get(route('journal.editorial.issues.index', $this->journal))
        ->assertSee(route('journal.editorial.issues.show', [$this->journal, $this->issue]), false);
});

it('mengizinkan edisi terjadwal kembali ke production sebagai transisi sah', function () {
    expect(SubmissionStatus::Scheduled->canTransitionTo(SubmissionStatus::InProduction))->toBeTrue()
        ->and(SubmissionStatus::Scheduled->canTransitionTo(SubmissionStatus::Published))->toBeTrue()
        ->and(SubmissionStatus::Scheduled->canTransitionTo(SubmissionStatus::Withdrawn))->toBeTrue();
});
