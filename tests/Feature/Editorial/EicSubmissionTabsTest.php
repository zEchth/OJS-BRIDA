<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Support\Navigation;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['status' => 'active']);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

function eicSubmission(object $test, SubmissionStatus $status): Submission
{
    return Submission::factory()->submitted()->create([
        'journal_id'        => $test->journal->id,
        'status'            => $status,
        'section_editor_id' => userWithRole(RoleSlug::SectionEditor, $test->journal)->id,
    ]);
}

it('menampilkan empat tab Naskah di semua halaman EIC', function (string $route) {
    $this->actingAs($this->eic)->get(route($route, $this->journal))
        ->assertOk()
        ->assertSee(route('journal.editorial.screening', $this->journal), false)
        ->assertSee(route('journal.editorial.decisions', $this->journal), false)
        ->assertSee(route('journal.editorial.copyediting.index', $this->journal), false)
        ->assertSee(route('journal.editorial.submissions.index', $this->journal), false)
        ->assertSee('Menunggu Keputusan')
        ->assertSee('aria-label="Naskah"', false);
})->with([
    'journal.editorial.screening',
    'journal.editorial.decisions',
    'journal.editorial.copyediting.index',
    'journal.editorial.submissions.index',
]);

it('menjadikan tiap antrean EIC satu menu sidebar yang aktif sesuai halamannya', function (string $route, string $menu) {
    $this->actingAs($this->eic)->get(route($route, $this->journal))->assertOk();

    $assignment = $this->eic->journalRoles()->with(['role', 'journal'])->first();
    $items      = collect(Navigation::for($assignment));

    expect($items->pluck('label')->all())->toBe(['Screening', 'Menunggu Keputusan', 'Copyediting', 'Semua naskah', 'Edisi', 'Pengaturan'])
        ->and($items->where('active', true)->pluck('label')->all())->toBe([$menu]);
})->with([
    ['journal.editorial.screening', 'Screening'],
    ['journal.editorial.decisions', 'Menunggu Keputusan'],
    ['journal.editorial.copyediting.index', 'Copyediting'],
    ['journal.editorial.submissions.index', 'Semua naskah'],
]);

it('menampilkan jumlah naskah pada tab Screening dan Menunggu Keputusan sesuai isi antreannya', function () {
    eicSubmission($this, SubmissionStatus::Submitted);
    eicSubmission($this, SubmissionStatus::Submitted);
    eicSubmission($this, SubmissionStatus::Submitted);
    eicSubmission($this, SubmissionStatus::AwaitingDecision);
    eicSubmission($this, SubmissionStatus::InReview);

    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.index', $this->journal))
        ->assertOk()
        ->assertSeeInOrder(['Screening', '3', 'Menunggu Keputusan', '1', 'Copyediting']);
});

it('tidak menampilkan tab EIC kepada Section Editor di halaman Copyediting', function () {
    $sectionEditor = userWithRole(RoleSlug::SectionEditor, $this->journal);

    $this->actingAs($sectionEditor)->get(route('journal.editorial.copyediting.index', $this->journal))
        ->assertOk()
        ->assertDontSee('Menunggu Keputusan')
        ->assertDontSee(route('journal.editorial.decisions', $this->journal), false)
        ->assertDontSee(route('journal.editorial.screening', $this->journal), false);
});

it('menampilkan kartu ringkasan di atas tab pada keempat tab Naskah EIC, tanpa kartu Copyediting', function (string $route) {
    $this->actingAs($this->eic)->get(route($route, $this->journal))
        ->assertOk()
        ->assertSeeInOrder(['Dalam Review', 'aria-label="Naskah"'], false)
        ->assertSee('Edisi Terjadwal');
})->with([
    'journal.editorial.screening',
    'journal.editorial.decisions',
    'journal.editorial.copyediting.index',
    'journal.editorial.submissions.index',
]);
