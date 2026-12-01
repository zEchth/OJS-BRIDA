<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Support\Navigation;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['status' => 'active']);
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
});

function editorSubmission(object $test, SubmissionStatus $status, ?object $editor = null): Submission
{
    return Submission::factory()->submitted()->create([
        'journal_id'        => $test->journal->id,
        'status'            => $status,
        'section_editor_id' => ($editor ?? $test->editor)->id,
    ]);
}

it('menampilkan tab Semua, Copyediting, dan Production di halaman Naskah dan Copyediting', function (string $route) {
    $this->actingAs($this->editor)->get(route($route, $this->journal))
        ->assertOk()
        ->assertSee('aria-label="Naskah"', false)
        ->assertSee(route('journal.editorial.assigned.index', $this->journal), false)
        ->assertSee(route('journal.editorial.copyediting.index', $this->journal), false)
        ->assertSee(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'production']), false)
        ->assertSee('Production');
})->with(['journal.editorial.assigned.index', 'journal.editorial.copyediting.index']);

it('menjadikan Semua naskah, Copyediting, dan Production menu sidebar yang aktif sesuai halamannya', function (array $query, string $route, string $menu) {
    $this->actingAs($this->editor)->get(route($route, [$this->journal] + $query))->assertOk();

    $assignment = $this->editor->journalRoles()->with(['role', 'journal'])->first();
    $items      = collect(Navigation::for($assignment));

    expect($items->pluck('label')->all())->toBe(['Semua naskah', 'Copyediting', 'Production', 'Pengaturan'])
        ->and($items->where('active', true)->pluck('label')->all())->toBe([$menu])
        ->and($items->firstWhere('label', 'Production')['href'])->toBe(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'production']));
})->with([
    'semua'       => [[], 'journal.editorial.assigned.index', 'Semua naskah'],
    'production'  => [['filter' => 'production'], 'journal.editorial.assigned.index', 'Production'],
    'copyediting' => [[], 'journal.editorial.copyediting.index', 'Copyediting'],
]);

it('menampilkan jumlah naskah milik Section Editor ini saja pada tab Copyediting dan Production', function () {
    $other = userWithRole(RoleSlug::SectionEditor, $this->journal);

    editorSubmission($this, SubmissionStatus::InCopyediting);
    editorSubmission($this, SubmissionStatus::InCopyediting);
    editorSubmission($this, SubmissionStatus::InProduction);
    editorSubmission($this, SubmissionStatus::InReview);
    editorSubmission($this, SubmissionStatus::InCopyediting, $other);

    $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
        ->assertOk()
        ->assertSeeInOrder(['Copyediting', '2', 'Production', '1']);
});

it('menandai tab Production aktif saat filter production dipilih', function () {
    $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'production']))
        ->assertOk()
        ->assertSee('aria-current="page"', false);
});

it('tidak menampilkan tab Section Editor kepada EIC, yang memakai tab EIC', function () {
    $eic = userWithRole(RoleSlug::Eic, $this->journal);

    $html = $this->actingAs($eic)->get(route('journal.editorial.copyediting.index', $this->journal))->assertOk()->getContent();

    expect(substr_count($html, 'aria-label="Naskah"'))->toBe(1)
        ->and($html)->toContain('Menunggu Keputusan');
});

it('tetap menampilkan tab dan kartu Section Editor di halaman Naskah bagi pengguna yang juga EIC', function () {
    grantRole($this->editor, RoleSlug::Eic, $this->journal);

    $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
        ->assertOk()
        ->assertSee('Naskah Aktif')
        ->assertSee(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'production']), false);
});

it('menampilkan kartu ringkasan di atas tab pada semua tab Naskah Section Editor, termasuk filter production', function (string $route, array $query) {
    $this->actingAs($this->editor)->get(route($route, [$this->journal] + $query))
        ->assertOk()
        ->assertSeeInOrder(['Naskah Aktif', 'aria-label="Naskah"'], false);
})->with([
    'semua'       => ['journal.editorial.assigned.index', []],
    'production'  => ['journal.editorial.assigned.index', ['filter' => 'production']],
    'copyediting' => ['journal.editorial.copyediting.index', []],
]);
