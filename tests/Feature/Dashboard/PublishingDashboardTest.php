<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Support\SectionEditorQueueCounts;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
});

function stage(object $test, SubmissionStatus $status, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create($attributes + ['journal_id' => $test->journal->id, 'status' => $status, 'section_editor_id' => $test->editor->id]);
}

function cards(object $test, $user)
{
    $page = match (true) {
        $user->is($test->eic)    => route('journal.editorial.screening', $test->journal),
        $user->is($test->editor) => route('journal.editorial.assigned.index', $test->journal),
        default                  => route('dashboard'),
    };

    return collect($test->actingAs($user)->get($page)->viewData('stats'))->keyBy('label');
}

it('menyamakan kartu Production dan Edisi Terjadwal EIC (di semua tab Naskah) dengan daftarnya, tanpa kartu Copyediting yang kini tab', function () {
    stage($this, SubmissionStatus::InCopyediting, ['title' => 'Sunting Satu']);
    stage($this, SubmissionStatus::InCopyediting, ['title' => 'Sunting Dua']);
    stage($this, SubmissionStatus::InCopyediting, ['title' => 'Tulisan EIC Sendiri', 'author_id' => $this->eic->id]);
    stage($this, SubmissionStatus::InProduction, ['title' => 'Produksi Satu']);
    stage($this, SubmissionStatus::Published, ['title' => 'Terbit Satu']);
    stage($this, SubmissionStatus::Published, ['title' => 'Terbit Dua']);
    Issue::factory()->scheduled()->create(['journal_id' => $this->journal->id]);
    Issue::factory()->create(['journal_id' => $this->journal->id]);
    stage($this, SubmissionStatus::InProduction, ['journal_id' => Journal::factory()->create()->id, 'title' => 'Jurnal Lain']);

    $stats = cards($this, $this->eic);

    expect($stats['Production']['value'])->toBe(1)
        ->and($stats['Edisi Terjadwal']['value'])->toBe(1)
        ->and($stats)->not->toHaveKeys(['Copyediting', 'Artikel Terbit', 'Menunggu Keputusan', 'Menunggu Screening']);

    $this->actingAs($this->eic)->get($stats['Production']['href'])->assertOk()->assertSee('Produksi Satu')->assertDontSee('Terbit Satu')->assertDontSee('Jurnal Lain');
    $this->actingAs($this->eic)->get($stats['Edisi Terjadwal']['href'])->assertOk()->assertSee('Terjadwal');

    $this->actingAs($this->eic)->get(route('journal.editorial.copyediting.index', $this->journal))
        ->assertOk()->assertSee('Sunting Satu')->assertSee('Sunting Dua')->assertDontSee('Tulisan EIC Sendiri')
        ->assertSee('Edisi Terjadwal');
});

it('menyamakan jumlah tab Copyediting dan Production Section Editor dengan daftarnya, tanpa kartu untuk keduanya', function () {
    stage($this, SubmissionStatus::InCopyediting, ['title' => 'Sunting Milik Saya']);
    stage($this, SubmissionStatus::InProduction, ['title' => 'Produksi Milik Saya']);
    stage($this, SubmissionStatus::InProduction, ['title' => 'Produksi SE Lain', 'section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id]);

    $stats = cards($this, $this->editor);

    expect($stats)->not->toHaveKeys(['Copyediting', 'Production'])
        ->and(SectionEditorQueueCounts::for($this->editor, $this->journal))->toBe(['copyediting' => 1, 'production' => 1]);

    $this->actingAs($this->editor)->get(route('journal.editorial.copyediting.index', $this->journal))->assertOk()->assertSee('Sunting Milik Saya');
    $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'production']))->assertOk()
        ->assertSee('Produksi Milik Saya')->assertDontSee('Produksi SE Lain')->assertDontSee('Sunting Milik Saya')
        ->assertSee('Menampilkan 1–1 dari 1')
        ->assertSee('Perlu Reviewer');
});

it('menampilkan menu Production di sidebar Section Editor', function () {
    $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
        ->assertOk()
        ->assertSee('Production')
        ->assertSee(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'production']), false);
});

it('menampilkan kartu tahap penerbitan author dan menaut ke daftar Terbit', function () {
    $author = userWithRole(RoleSlug::Author, $this->journal);
    stage($this, SubmissionStatus::InCopyediting, ['author_id' => $author->id]);
    stage($this, SubmissionStatus::InProduction, ['author_id' => $author->id]);
    stage($this, SubmissionStatus::Published, ['author_id' => $author->id, 'title' => 'Artikel Saya Terbit']);

    $stats = collect($this->actingAs($author)->get(route('submissions.index'))->viewData('stats'))->keyBy('label');

    expect($stats['Copyediting dan Produksi']['value'])->toBe(2)
        ->and($stats['Terbit']['value'])->toBe(1);

    $this->actingAs($author)->get($stats['Terbit']['href'])->assertOk()->assertSee('Artikel Saya Terbit');
});
