<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['status' => 'active']);
});

/** Isi menu samping sebagai [judul tautan => tautan], mis. "Undangan (2)". */
function sidebarLinks(string $html): array
{
    preg_match_all('/<a href="([^"]*)" title="([^"]*)"/', Str::betweenFirst($html, '<aside', '</aside>'), $matches);

    return array_combine($matches[2], $matches[1]);
}

function queueSubmission(Journal $journal, SubmissionStatus $status, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create($attributes + ['journal_id' => $journal->id, 'status' => $status]);
}

it('menampilkan angka antrean EIC di menu samping', function () {
    $eic = userWithRole(RoleSlug::Eic, $this->journal);
    queueSubmission($this->journal, SubmissionStatus::Submitted);
    queueSubmission($this->journal, SubmissionStatus::Submitted);
    queueSubmission($this->journal, SubmissionStatus::AwaitingDecision);

    $links = sidebarLinks($this->actingAs($eic)->get(route('journal.editorial.issues.index', $this->journal))->assertOk()->getContent());

    expect($links)->toHaveKeys(['Screening (2)', 'Menunggu Keputusan (1)', 'Copyediting', 'Semua naskah', 'Edisi']);
});

it('menampilkan angka antrean Section Editor di menu samping dari halaman mana pun', function () {
    $editor = userWithRole(RoleSlug::SectionEditor, $this->journal);
    queueSubmission($this->journal, SubmissionStatus::InCopyediting, ['section_editor_id' => $editor->id]);
    queueSubmission($this->journal, SubmissionStatus::InProduction, ['section_editor_id' => $editor->id]);
    $assigned = queueSubmission($this->journal, SubmissionStatus::InProduction, ['section_editor_id' => $editor->id]);

    $html = $this->actingAs($editor)->get(route('journal.editorial.assigned.show', [$this->journal, $assigned]))->assertOk()->getContent();

    expect(Str::betweenFirst($html, '<header', '</header>'))->toContain('Kembali ke Semua naskah')->toMatch('#<h1[^>]*>Semua naskah</h1>#')
        ->and(sidebarLinks($html))->toHaveKeys(['Semua naskah', 'Copyediting (1)', 'Production (2)'])
        ->and(Str::betweenFirst($html, '<aside', '</aside>'))->toMatch('/title="Semua naskah"\s+aria-current="page"/');
});

it('menampilkan angka Undangan dan Berjalan, dan menandai Berjalan di detail review', function () {
    $reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);
    $round    = fn () => ReviewRound::factory()->create(['submission_id' => queueSubmission($this->journal, SubmissionStatus::InReview)->id])->id;

    Review::factory()->create(['review_round_id' => $round(), 'reviewer_id' => $reviewer->id]);
    $accepted = Review::factory()->accepted()->create(['review_round_id' => $round(), 'reviewer_id' => $reviewer->id]);

    $html = $this->actingAs($reviewer)->get(route('journal.review.show', [$this->journal, $accepted]))->assertOk()->getContent();

    expect(sidebarLinks($html))->toHaveKeys(['Undangan (1)', 'Berjalan (1)', 'Riwayat'])
        ->and(Str::betweenFirst($html, '<aside', '</aside>'))->toMatch('/title="Berjalan \(1\)"\s+aria-current="page"/');
});

it('menghitung Penugasan Copy Editor tanpa tugas selesai, dan menautkan Selesai ke filternya', function () {
    $copyEditor = userWithRole(RoleSlug::CopyEditor, $this->journal);
    $job        = fn (array $attributes = []) => Copyediting::factory()->create($attributes + [
        'submission_id' => queueSubmission($this->journal, SubmissionStatus::InCopyediting)->id,
        'copyeditor_id' => $copyEditor->id,
    ]);

    $job();
    $job(['status' => Copyediting::STATUS_COMPLETED]);

    $links = sidebarLinks($this->actingAs($copyEditor)->get(route('journal.copyediting.index', $this->journal))->assertOk()->getContent());

    expect($links)->toHaveKeys(['Penugasan (1)', 'Selesai'])
        ->and($links['Selesai'])->toBe(route('journal.copyediting.index', [$this->journal, 'filter' => 'completed']));
});

it('tidak menampilkan angka Copyediting milik sendiri kepada Section Editor yang juga EIC', function () {
    $user = userWithRole(RoleSlug::SectionEditor, $this->journal);
    grantRole($user, RoleSlug::Eic, $this->journal);
    queueSubmission($this->journal, SubmissionStatus::InCopyediting, ['section_editor_id' => $user->id]);
    queueSubmission($this->journal, SubmissionStatus::InCopyediting, ['section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id]);

    // Peran aktif Section Editor dipertahankan di halaman Copyediting, yang daftar dan kartunya mengikuti peran EIC
    $this->actingAs($user)->get(route('journal.editorial.assigned.index', $this->journal))->assertOk();
    $response = $this->actingAs($user)->get(route('journal.editorial.copyediting.index', $this->journal))->assertOk();

    expect($response->viewData('activeAssignment')->role->slug)->toBe(RoleSlug::SectionEditor->value)
        ->and($response->viewData('submissions')->total())->toBe(2)
        ->and(sidebarLinks($response->getContent()))->toHaveKey('Copyediting')->not->toHaveKey('Copyediting (1)');

    $response->assertSee('Edisi Terjadwal')->assertDontSee('Naskah Aktif');
});

it('menyisakan baris tab hanya di bawah lg, karena mulai lg menunya ada di sidebar', function (RoleSlug $role, string $route, string $label) {
    $user = userWithRole($role, $this->journal);

    $html = $this->actingAs($user)->get(route($route, $this->journal))->assertOk()->getContent();

    expect($html)->toMatch('/<nav class="[^"]*mt-6 lg:hidden" aria-label="'.$label.'"/');
})->with([
    'EIC'            => [RoleSlug::Eic, 'journal.editorial.screening', 'Naskah'],
    'Section Editor' => [RoleSlug::SectionEditor, 'journal.editorial.assigned.index', 'Naskah'],
    'Reviewer'       => [RoleSlug::Reviewer, 'journal.review.invitations', 'Review'],
    'Copy Editor'    => [RoleSlug::CopyEditor, 'journal.copyediting.index', 'Copyediting'],
]);
