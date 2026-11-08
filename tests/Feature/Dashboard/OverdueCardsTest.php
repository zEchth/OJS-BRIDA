<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Submission;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->se      = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

function overdueSubmission(object $test, string $status, ?string $stage, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create($attributes + [
        'journal_id' => $test->journal->id, 'status' => $status, 'current_stage' => $stage,
        'due_at'     => now()->subDay(), 'section_editor_id' => $test->se->id,
    ]);
}

it('kartu Terlambat Section Editor mencakup semua tahap naskahnya dan sama dengan daftar', function () {
    overdueSubmission($this, 'in_review', 'review');
    overdueSubmission($this, 'revision_submitted', 'revision_check');
    overdueSubmission($this, 'in_copyediting', 'copyediting');
    overdueSubmission($this, 'in_production', 'production');
    overdueSubmission($this, 'in_production', 'production', ['due_at' => now()->addDay()]);
    overdueSubmission($this, 'published', null);
    overdueSubmission($this, 'in_review', 'review', ['section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id]);

    $response = $this->actingAs($this->se)->get(route('journal.editorial.assigned.index', $this->journal))->assertOk();

    expect(collect($response->viewData('stats'))->firstWhere('label', 'Terlambat')['value'])->toBe(4);

    $this->actingAs($this->se)->get(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'terlambat']))
        ->assertSee('Menampilkan 1–4 dari 4');
});

it('kartu Terlambat EIC mencakup semua tahap dan tidak memuat jurnal lain atau naskah berstatus akhir', function () {
    overdueSubmission($this, 'submitted', 'screening', ['section_editor_id' => null]);
    overdueSubmission($this, 'awaiting_decision', 'eic_decision');
    overdueSubmission($this, 'revision_required', 'revision');
    overdueSubmission($this, 'in_copyediting', 'copyediting');
    overdueSubmission($this, 'rejected', null);
    Submission::factory()->submitted()->create(['status' => 'in_review', 'current_stage' => 'review', 'due_at' => now()->subDay()]);

    $response = $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))->assertOk();

    expect(collect($response->viewData('stats'))->firstWhere('label', 'Terlambat')['value'])->toBe(4);

    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.index', [$this->journal, 'terlambat' => 1]))
        ->assertSee('Menampilkan 1–4 dari 4');
});
