<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Section;
use App\Models\Submission;
use App\Models\User;
use App\Support\CopyEditorQueueCounts;
use App\Support\ReviewerQueueCounts;
use App\Support\SectionEditorStats;
use App\Support\Workload;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['status' => 'active']);
});

function loadSubmission(Journal $journal, SubmissionStatus $status, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create($attributes + ['journal_id' => $journal->id, 'status' => $status]);
}

it('menghitung naskah aktif Section Editor sama dengan kartu Naskah Aktif miliknya', function () {
    $busy  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $free  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $other = Journal::factory()->create();

    loadSubmission($this->journal, SubmissionStatus::InReview, ['section_editor_id' => $busy->id]);
    loadSubmission($this->journal, SubmissionStatus::InProduction, ['section_editor_id' => $busy->id]);
    loadSubmission($this->journal, SubmissionStatus::Rejected, ['section_editor_id' => $busy->id]);
    loadSubmission($this->journal, SubmissionStatus::InReview, ['section_editor_id' => $busy->id, 'author_id' => $busy->id]);
    $asCoauthor = loadSubmission($this->journal, SubmissionStatus::InReview, ['section_editor_id' => $busy->id]);
    $asCoauthor->contributors()->create(['user_id' => $busy->id, 'author_name' => $busy->name, 'email' => $busy->email, 'author_order' => 2, 'is_corresponding' => false]);
    loadSubmission($other, SubmissionStatus::InReview, ['section_editor_id' => $busy->id]);

    $card = collect(SectionEditorStats::for($busy, $this->journal))->firstWhere('label', 'Naskah Aktif')['value'];

    expect($card)->toBe(2)
        ->and(Workload::sectionEditors($this->journal, [$busy->id, $free->id]))->toBe([$busy->id => '2 naskah aktif', $free->id => 'tidak ada naskah aktif']);
});

it('menghitung review berjalan dan undangan menunggu reviewer sama dengan menunya', function () {
    $busy  = userWithRole(RoleSlug::Reviewer, $this->journal);
    $free  = userWithRole(RoleSlug::Reviewer, $this->journal);
    $other = Journal::factory()->create();
    $round = fn (Journal $journal, array $attributes = []) => ReviewRound::factory()->create($attributes + ['submission_id' => loadSubmission($journal, SubmissionStatus::InReview)->id])->id;

    Review::factory()->accepted()->create(['review_round_id' => $round($this->journal), 'reviewer_id' => $busy->id]);
    Review::factory()->accepted()->create(['review_round_id' => $round($this->journal), 'reviewer_id' => $busy->id]);
    Review::factory()->create(['review_round_id' => $round($this->journal), 'reviewer_id' => $busy->id]);
    Review::factory()->completed()->create(['review_round_id' => $round($this->journal), 'reviewer_id' => $busy->id]);
    Review::factory()->accepted()->create(['review_round_id' => $round($other), 'reviewer_id' => $busy->id]);

    expect(ReviewerQueueCounts::for($busy, $this->journal))->toBe(['invitations' => 1, 'active' => 2])
        ->and(Workload::reviewers($this->journal, [$busy->id, $free->id]))->toBe([$busy->id => '2 review berjalan · 1 undangan menunggu', $free->id => 'tidak ada review berjalan']);
});

it('menghitung tugas berjalan Copy Editor sama dengan menu Penugasan', function () {
    $busy = userWithRole(RoleSlug::CopyEditor, $this->journal);
    $free = userWithRole(RoleSlug::CopyEditor, $this->journal);
    $job  = fn (Journal $journal, array $attributes = []) => Copyediting::factory()->create($attributes + [
        'submission_id' => loadSubmission($journal, SubmissionStatus::InCopyediting)->id,
        'copyeditor_id' => $busy->id,
    ]);

    $job($this->journal);
    $job($this->journal, ['status' => Copyediting::STATUS_COMPLETED]);
    $job(Journal::factory()->create());

    expect(CopyEditorQueueCounts::for($busy, $this->journal))->toBe(['tasks' => 1])
        ->and(Workload::copyEditors($this->journal, [$busy->id, $free->id]))->toBe([$busy->id => '1 tugas berjalan', $free->id => 'tidak ada tugas berjalan']);
});

it('menampilkan beban Section Editor saat EIC meneruskan dan mengganti, serta saat Admin Jurnal mengganti', function () {
    $eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $manager = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $section = Section::factory()->for($this->journal)->create();
    $current = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $next    = userWithRole(RoleSlug::SectionEditor, $this->journal, 'active', User::factory()->create(['name' => 'Editor Pengganti']));
    $section->editors()->attach([$current->id, $next->id]);

    $new     = loadSubmission($this->journal, SubmissionStatus::Submitted, ['section_id' => $section->id]);
    $running = loadSubmission($this->journal, SubmissionStatus::InReview, ['section_id' => $section->id, 'section_editor_id' => $current->id]);
    loadSubmission($this->journal, SubmissionStatus::InReview, ['section_editor_id' => $next->id]);

    $this->actingAs($eic)->get(route('journal.editorial.submissions.show', [$this->journal, $new]))
        ->assertOk()->assertSee('Editor Pengganti · 1 naskah aktif');
    $this->actingAs($eic)->get(route('journal.editorial.submissions.show', [$this->journal, $running]))
        ->assertOk()->assertSee('Editor Pengganti · 1 naskah aktif');
    $this->actingAs($manager)->get(route('journal.manage.editors.index', $this->journal))
        ->assertOk()->assertSee('Editor Pengganti · 1 naskah aktif');
});

it('menampilkan beban Copy Editor saat menugaskan', function () {
    $editor = userWithRole(RoleSlug::SectionEditor, $this->journal);
    userWithRole(RoleSlug::CopyEditor, $this->journal, 'active', User::factory()->create(['name' => 'Sari Penyunting', 'email' => 'sari@sunting.test']));
    $submission = loadSubmission($this->journal, SubmissionStatus::InCopyediting, ['section_editor_id' => $editor->id]);

    $this->actingAs($editor)->get(route('journal.editorial.assigned.show', [$this->journal, $submission]))
        ->assertOk()->assertSee('Sari Penyunting (sari@sunting.test) · tidak ada tugas berjalan');
});

it('menampilkan beban reviewer di saran dan hasil cari undangan', function () {
    $editor     = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Reviewer Sibuk']));
    $submission = loadSubmission($this->journal, SubmissionStatus::InReview, ['section_editor_id' => $editor->id]);
    $elsewhere  = ReviewRound::factory()->create(['submission_id' => loadSubmission($this->journal, SubmissionStatus::InReview)->id]);
    Review::factory()->accepted()->create(['review_round_id' => $elsewhere->id, 'reviewer_id' => $reviewer->id]);

    $this->actingAs($editor)->getJson(route('journal.editorial.assigned.reviewers.candidates', [$this->journal, $submission]).'?q=Sibuk')
        ->assertOk()->assertJsonPath('0.workload', '1 review berjalan');

    $this->actingAs($editor)->get(route('journal.editorial.assigned.show', [$this->journal, $submission, 'cari_reviewer' => 'Sibuk']))
        ->assertOk()->assertSee('1 review berjalan')->assertSee('x-text="reviewer.workload"', false)
        ->assertDontSee($elsewhere->submission->title);
});
