<?php

use App\Enums\RoleSlug;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

function issuePayload(array $overrides = []): array
{
    return $overrides + ['volume' => '3', 'number' => '2', 'year' => 2026, 'title' => 'Edisi Khusus Banjir', 'description' => 'Kumpulan riset banjir.'];
}

it('membuat edisi baru sebagai draf', function () {
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), issuePayload())
        ->assertRedirect(route('journal.editorial.issues.index', $this->journal))
        ->assertSessionHasNoErrors();

    $issue = Issue::firstOrFail();

    expect($issue->journal_id)->toBe($this->journal->id)
        ->and($issue->status)->toBe(Issue::STATUS_DRAFT)
        ->and($issue->volume)->toBe('3')
        ->and($issue->number)->toBe('2')
        ->and($issue->year)->toBe(2026)
        ->and($issue->title)->toBe('Edisi Khusus Banjir')
        ->and($issue->published_at)->toBeNull()
        ->and($issue->label())->toBe('Vol. 3 No. 2 (2026)');
});

it('mengabaikan status yang dikirim saat membuat edisi', function () {
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), issuePayload(['status' => 'published', 'journal_id' => 999]));

    expect(Issue::first()->status)->toBe(Issue::STATUS_DRAFT)->and(Issue::first()->journal_id)->toBe($this->journal->id);
});

it('memvalidasi isian edisi', function (array $payload, string $field) {
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), $payload + issuePayload())->assertSessionHasErrors($field);

    expect(Issue::count())->toBe(0);
})->with([
    'volume kosong'         => [['volume' => ''], 'volume'],
    'nomor kosong'          => [['number' => ''], 'number'],
    'tahun kosong'          => [['year' => ''], 'year'],
    'tahun bukan angka'     => [['year' => 'dua ribu'], 'year'],
    'tahun terlalu kecil'   => [['year' => 1800], 'year'],
    'judul terlalu panjang' => [['title' => str_repeat('a', 256)], 'title'],
]);

it('menolak kombinasi volume, nomor, dan tahun yang sudah ada di jurnal yang sama', function () {
    Issue::factory()->create(['journal_id' => $this->journal->id, 'volume' => '3', 'number' => '2', 'year' => 2026]);

    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), issuePayload())
        ->assertSessionHasErrors('number');

    expect(Issue::count())->toBe(1);
});

it('mengizinkan kombinasi yang berbeda sebagian dan kombinasi yang sama di jurnal lain', function () {
    Issue::factory()->create(['journal_id' => $this->journal->id, 'volume' => '3', 'number' => '2', 'year' => 2026]);
    Issue::factory()->create(['volume' => '3', 'number' => '2', 'year' => 2026]);

    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), issuePayload(['number' => '3']))->assertSessionHasNoErrors();
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), issuePayload(['year' => 2027]))->assertSessionHasNoErrors();

    expect(Issue::where('journal_id', $this->journal->id)->count())->toBe(3);
});

it('mengubah edisi draf dan terjadwal, dan tidak menolak kombinasinya sendiri', function (string $state) {
    $issue = Issue::factory()->{$state}()->create(['journal_id' => $this->journal->id, 'volume' => '3', 'number' => '2', 'year' => 2026]);

    $this->actingAs($this->eic)->put(route('journal.editorial.issues.update', [$this->journal, $issue]), issuePayload(['title' => 'Judul baru']))
        ->assertRedirect(route('journal.editorial.issues.index', $this->journal))
        ->assertSessionHasNoErrors();

    expect($issue->fresh()->title)->toBe('Judul baru')->and($issue->fresh()->status)->not->toBe(Issue::STATUS_PUBLISHED);
})->with(['draft', 'scheduled']);

it('menolak mengubah identitas edisi menjadi kombinasi edisi lain', function () {
    Issue::factory()->create(['journal_id' => $this->journal->id, 'volume' => '3', 'number' => '2', 'year' => 2026]);
    $other = Issue::factory()->create(['journal_id' => $this->journal->id, 'volume' => '3', 'number' => '1', 'year' => 2026]);

    $this->actingAs($this->eic)->put(route('journal.editorial.issues.update', [$this->journal, $other]), issuePayload())->assertSessionHasErrors('number');

    expect($other->fresh()->number)->toBe('1');
});

it('mengunci edisi yang sudah terbit atau diarsipkan', function (string $state) {
    $issue = Issue::factory()->{$state}()->create(['journal_id' => $this->journal->id, 'title' => 'Asli']);

    $this->actingAs($this->eic)->get(route('journal.editorial.issues.edit', [$this->journal, $issue]))->assertForbidden();
    $this->actingAs($this->eic)->put(route('journal.editorial.issues.update', [$this->journal, $issue]), issuePayload())->assertForbidden();
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.archive', [$this->journal, $issue]))->assertForbidden();

    expect($issue->fresh()->title)->toBe('Asli');
})->with(['published', 'archived']);

it('mengarsipkan edisi draf yang kosong', function () {
    $issue = Issue::factory()->create(['journal_id' => $this->journal->id]);

    $this->actingAs($this->eic)->post(route('journal.editorial.issues.archive', [$this->journal, $issue]))
        ->assertRedirect(route('journal.editorial.issues.index', $this->journal));

    expect($issue->fresh()->status)->toBe(Issue::STATUS_ARCHIVED);
});

it('menolak mengarsipkan edisi draf yang sudah berisi artikel atau edisi terjadwal', function () {
    $withArticle = Issue::factory()->create(['journal_id' => $this->journal->id]);
    IssueArticle::factory()->create(['issue_id' => $withArticle->id]);
    $scheduled = Issue::factory()->scheduled()->create(['journal_id' => $this->journal->id]);

    foreach ([$withArticle, $scheduled] as $issue) {
        $this->actingAs($this->eic)->post(route('journal.editorial.issues.archive', [$this->journal, $issue]))->assertForbidden();
    }

    expect($withArticle->fresh()->status)->toBe(Issue::STATUS_DRAFT)->and($scheduled->fresh()->status)->toBe(Issue::STATUS_SCHEDULED);
});

it('menolak peran lain dan EIC jurnal lain untuk semua aksi edisi', function (string $actor) {
    $issue = Issue::factory()->create(['journal_id' => $this->journal->id]);

    $user = match ($actor) {
        'section-editor'    => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'journal-admin'     => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'copy-editor'       => userWithRole(RoleSlug::CopyEditor, $this->journal),
        'author'            => userWithRole(RoleSlug::Author, $this->journal),
        'eic-other-journal' => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $this->actingAs($user)->get(route('journal.editorial.issues.index', $this->journal))->assertForbidden();
    $this->actingAs($user)->get(route('journal.editorial.issues.create', $this->journal))->assertForbidden();
    $this->actingAs($user)->post(route('journal.editorial.issues.store', $this->journal), issuePayload())->assertForbidden();
    $this->actingAs($user)->get(route('journal.editorial.issues.edit', [$this->journal, $issue]))->assertForbidden();
    $this->actingAs($user)->put(route('journal.editorial.issues.update', [$this->journal, $issue]), issuePayload())->assertForbidden();
    $this->actingAs($user)->post(route('journal.editorial.issues.archive', [$this->journal, $issue]))->assertForbidden();

    expect(Issue::count())->toBe(1)->and($issue->fresh()->status)->toBe(Issue::STATUS_DRAFT);
})->with(['section-editor', 'journal-admin', 'copy-editor', 'author', 'eic-other-journal']);

it('tidak menyentuh edisi jurnal lain lewat URL jurnal ini', function () {
    $foreign = Issue::factory()->create();

    $this->actingAs($this->eic)->get(route('journal.editorial.issues.edit', [$this->journal, $foreign]))->assertNotFound();
    $this->actingAs($this->eic)->put(route('journal.editorial.issues.update', [$this->journal, $foreign]), issuePayload())->assertNotFound();
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.archive', [$this->journal, $foreign]))->assertNotFound();
});

it('menampilkan daftar edisi jurnal ini saja, terbaru dulu, tanpa edisi arsip secara bawaan', function () {
    $old      = Issue::factory()->published()->create(['journal_id' => $this->journal->id, 'year' => 2024]);
    $new      = Issue::factory()->create(['journal_id' => $this->journal->id, 'year' => 2026]);
    $archived = Issue::factory()->archived()->create(['journal_id' => $this->journal->id]);
    $foreign  = Issue::factory()->create(['year' => 2030]);

    $ids = $this->actingAs($this->eic)->get(route('journal.editorial.issues.index', $this->journal))->assertOk()->viewData('issues')->pluck('id')->all();

    expect($ids)->toBe([$new->id, $old->id])->not->toContain($archived->id)->not->toContain($foreign->id);
});

it('menyaring daftar menurut status dan pencarian', function () {
    $draft     = Issue::factory()->create(['journal_id' => $this->journal->id, 'title' => 'Tema Pesisir']);
    $published = Issue::factory()->published()->create(['journal_id' => $this->journal->id]);
    $archived  = Issue::factory()->archived()->create(['journal_id' => $this->journal->id]);
    $list      = fn (array $query) => $this->actingAs($this->eic)->get(route('journal.editorial.issues.index', [$this->journal] + $query))->viewData('issues')->pluck('id')->all();

    expect($list(['status' => 'published']))->toBe([$published->id])
        ->and($list(['status' => 'archived']))->toBe([$archived->id])
        ->and($list(['q' => 'Pesisir']))->toBe([$draft->id])
        ->and($list(['status' => 'bukan-status']))->toContain($draft->id, $published->id);
});

it('menampilkan jumlah artikel dan menyembunyikan aksi yang tidak diizinkan', function () {
    $issue = Issue::factory()->create(['journal_id' => $this->journal->id, 'volume' => '9', 'number' => '1']);
    IssueArticle::factory()->count(2)->create(['issue_id' => $issue->id]);
    $published = Issue::factory()->published()->create(['journal_id' => $this->journal->id]);

    $page = $this->actingAs($this->eic)->get(route('journal.editorial.issues.index', $this->journal))->assertOk();

    $page->assertSee('Vol. 9 No. 1')
        ->assertSee(route('journal.editorial.issues.edit', [$this->journal, $issue]), false)
        ->assertDontSee(route('journal.editorial.issues.archive', [$this->journal, $issue]), false)
        ->assertDontSee(route('journal.editorial.issues.edit', [$this->journal, $published]), false);
    expect($page->viewData('issues')->firstWhere('id', $issue->id)->articles_count)->toBe(2);
});

it('menampilkan menu Edisi hanya di sidebar EIC', function () {
    $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))->assertSee(route('journal.editorial.issues.index', $this->journal), false);

    $sectionEditor = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->actingAs($sectionEditor)->get(route('dashboard'))->assertDontSee(route('journal.editorial.issues.index', $this->journal), false);
});

it('menampilkan formulir buat dan ubah', function () {
    $issue = Issue::factory()->create(['journal_id' => $this->journal->id, 'volume' => '7']);

    $this->actingAs($this->eic)->get(route('journal.editorial.issues.create', $this->journal))->assertOk()->assertSee('Buat edisi')->assertSee((string) now()->year);
    $this->actingAs($this->eic)->get(route('journal.editorial.issues.edit', [$this->journal, $issue]))->assertOk()->assertSee('Simpan perubahan');
});

it('memulihkan edisi dari arsip sebagai draf', function () {
    $issue = Issue::factory()->archived()->create(['journal_id' => $this->journal->id]);

    $this->actingAs($this->eic)->post(route('journal.editorial.issues.restore', [$this->journal, $issue]))
        ->assertRedirect(route('journal.editorial.issues.index', $this->journal))
        ->assertSessionHasNoErrors();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_DRAFT);

    $ids = $this->actingAs($this->eic)->get(route('journal.editorial.issues.index', $this->journal))->viewData('issues')->pluck('id')->all();
    expect($ids)->toContain($issue->id);
});

it('hanya memulihkan edisi yang sedang diarsipkan', function (string $state) {
    $issue = Issue::factory()->{$state}()->create(['journal_id' => $this->journal->id]);

    $this->actingAs($this->eic)->post(route('journal.editorial.issues.restore', [$this->journal, $issue]))->assertForbidden();

    expect($issue->fresh()->status)->not->toBe(Issue::STATUS_ARCHIVED);
})->with(['draft', 'scheduled', 'published']);

it('menolak pemulihan oleh peran lain, EIC jurnal lain, dan untuk edisi jurnal lain', function () {
    $issue = Issue::factory()->archived()->create(['journal_id' => $this->journal->id]);

    foreach ([userWithRole(RoleSlug::SectionEditor, $this->journal), userWithRole(RoleSlug::JournalAdmin, $this->journal), userWithRole(RoleSlug::Eic, Journal::factory()->create())] as $user) {
        $this->actingAs($user)->post(route('journal.editorial.issues.restore', [$this->journal, $issue]))->assertForbidden();
    }

    $foreign = Issue::factory()->archived()->create();
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.restore', [$this->journal, $foreign]))->assertNotFound();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_ARCHIVED)->and($foreign->fresh()->status)->toBe(Issue::STATUS_ARCHIVED);
});

it('menampilkan tombol pulihkan hanya pada edisi arsip', function () {
    $archived = Issue::factory()->archived()->create(['journal_id' => $this->journal->id]);
    $draft    = Issue::factory()->create(['journal_id' => $this->journal->id]);

    $page = $this->actingAs($this->eic)->get(route('journal.editorial.issues.index', [$this->journal, 'status' => 'archived']))->assertOk();
    $page->assertSee(route('journal.editorial.issues.restore', [$this->journal, $archived]), false);

    $all = $this->actingAs($this->eic)->get(route('journal.editorial.issues.index', $this->journal))->assertOk();
    $all->assertDontSee(route('journal.editorial.issues.restore', [$this->journal, $draft]), false);
});

it('tetap menolak edisi baru dengan kombinasi yang sama dengan edisi arsip, dan mengizinkannya setelah dipulihkan lalu diubah', function () {
    $archived = Issue::factory()->archived()->create(['journal_id' => $this->journal->id, 'volume' => '3', 'number' => '2', 'year' => 2026]);

    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), issuePayload())->assertSessionHasErrors('number');

    $this->actingAs($this->eic)->post(route('journal.editorial.issues.restore', [$this->journal, $archived]));
    $this->actingAs($this->eic)->put(route('journal.editorial.issues.update', [$this->journal, $archived]), issuePayload(['number' => '9']))->assertSessionHasNoErrors();

    expect($archived->fresh()->number)->toBe('9');
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.store', $this->journal), issuePayload())->assertSessionHasNoErrors();
});
