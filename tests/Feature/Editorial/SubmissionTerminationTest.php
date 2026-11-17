<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Models\UserNotification;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['status' => 'active']);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->reason  = 'Terbukti plagiarisme pada bagian metode.';
});

function acceptedSubmission(object $test, SubmissionStatus $status = SubmissionStatus::InProduction, bool $inIssue = false, ?Issue $issue = null): Submission
{
    $submission = Submission::factory()->submitted()->create([
        'journal_id'        => $test->journal->id, 'status' => $status,
        'section_editor_id' => userWithRole(RoleSlug::SectionEditor, $test->journal)->id,
    ]);

    if ($inIssue) {
        $issue ??= Issue::factory()->create(['journal_id' => $test->journal->id]);
        IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id, 'sequence' => $issue->articles()->count() + 1]);
    }

    return $submission;
}

function terminateUrl(object $test, Submission $submission): string
{
    return route('journal.editorial.submissions.terminate', [$test->journal, $submission]);
}

it('membiarkan EIC menghentikan naskah di copyediting, production, dan terjadwal', function (SubmissionStatus $status) {
    $submission = acceptedSubmission($this, $status);

    $this->actingAs($this->eic)
        ->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason])
        ->assertRedirect(route('journal.editorial.submissions.show', [$this->journal, $submission]))
        ->assertSessionHas('status');

    expect($submission->fresh())->status->toBe(SubmissionStatus::Withdrawn)->current_stage->toBeNull()->due_at->toBeNull();
})->with([SubmissionStatus::InCopyediting, SubmissionStatus::InProduction, SubmissionStatus::Scheduled]);

it('membiarkan Admin Jurnal menghentikan naskah lewat daftar Naskah Diterima tanpa membuka isi naskah', function () {
    $submission = acceptedSubmission($this);

    $this->actingAs($this->admin)->get(route('journal.manage.accepted.index', $this->journal))
        ->assertOk()->assertSee($submission->title)->assertSee('Hentikan')
        ->assertSee('Kapan penghentian diperlukan')
        ->assertSee('Yang terjadi setelah dihentikan');

    $this->actingAs($this->admin)->get(route('journal.editorial.submissions.show', [$this->journal, $submission]))->assertForbidden();
    $this->actingAs($this->admin)->post(route('journal.manage.accepted.terminate', [$this->journal, $submission]), ['termination_reason' => $this->reason])
        ->assertRedirect(route('journal.manage.accepted.index', $this->journal));

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Withdrawn);
});

it('menolak penghentian oleh Section Editor, Copy Editor, author, Admin Sistem, dan pengguna jurnal lain', function () {
    $submission   = acceptedSubmission($this);
    $otherJournal = Journal::factory()->create(['status' => 'active']);

    $actors = [
        userWithRole(RoleSlug::SectionEditor, $this->journal),
        userWithRole(RoleSlug::CopyEditor, $this->journal),
        User::find($submission->author_id),
        userWithRole(RoleSlug::SystemAdmin),
        userWithRole(RoleSlug::Eic, $otherJournal),
        userWithRole(RoleSlug::JournalAdmin, $otherJournal),
    ];

    foreach ($actors as $actor) {
        $this->actingAs($actor)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason])->assertForbidden();
        $this->actingAs($actor)->post(route('journal.manage.accepted.terminate', [$this->journal, $submission]), ['termination_reason' => $this->reason])->assertForbidden();
    }

    expect($submission->fresh()->status)->toBe(SubmissionStatus::InProduction);
});

it('menolak penghentian oleh EIC yang adalah penulis naskahnya', function () {
    $submission = acceptedSubmission($this);
    $submission->update(['author_id' => $this->eic->id]);

    $this->actingAs($this->eic)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason])->assertForbidden();
});

it('menolak penghentian artikel terbit dan naskah yang belum diterima', function (SubmissionStatus $status) {
    $submission = acceptedSubmission($this, $status);

    $this->actingAs($this->eic)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason])->assertForbidden();
    $this->actingAs($this->admin)->post(route('journal.manage.accepted.terminate', [$this->journal, $submission]), ['termination_reason' => $this->reason])->assertForbidden();

    expect($submission->fresh()->status)->toBe($status);
})->with([SubmissionStatus::Published, SubmissionStatus::InReview, SubmissionStatus::Submitted, SubmissionStatus::Withdrawn]);

it('mewajibkan alasan dan tidak mengubah apa pun tanpa alasan', function (?string $reason) {
    $submission = acceptedSubmission($this);

    $this->actingAs($this->eic)->from(route('journal.editorial.submissions.show', [$this->journal, $submission]))
        ->post(terminateUrl($this, $submission), ['termination_reason' => $reason])
        ->assertSessionHasErrors('termination_reason');

    expect($submission->fresh()->status)->toBe(SubmissionStatus::InProduction)
        ->and(SubmissionLog::where('submission_id', $submission->id)->where('action', 'terminated')->exists())->toBeFalse();
})->with([null, '', '   ', 'pendek']);

it('mencatat alasan di log dan memberi tahu author beserta alasannya', function () {
    $submission = acceptedSubmission($this);

    $this->actingAs($this->eic)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason]);

    $log = SubmissionLog::where('submission_id', $submission->id)->where('action', 'terminated')->sole();
    expect($log)->user_id->toBe($this->eic->id)->from_status->toBe('in_production')->to_status->toBe('withdrawn')->description->toBe($this->reason);

    $notice = UserNotification::where('user_id', $submission->author_id)->where('type', 'submission_terminated')->sole();
    expect($notice->message)->toContain($this->reason)->and($notice->submission_id)->toBe($submission->id);
});

it('memberi tahu Section Editor dan Copy Editor yang bertugas, bukan pelaku', function () {
    $submission = acceptedSubmission($this, SubmissionStatus::InCopyediting);
    $copyeditor = userWithRole(RoleSlug::CopyEditor, $this->journal);
    Copyediting::factory()->create(['submission_id' => $submission->id, 'copyeditor_id' => $copyeditor->id]);

    $this->actingAs($this->eic)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason]);

    $recipients = UserNotification::where('submission_id', $submission->id)->where('type', 'submission_terminated')->pluck('user_id')->all();
    expect($recipients)->toContain($submission->author_id, $submission->section_editor_id, $copyeditor->id)->not->toContain($this->eic->id);
});

it('membatalkan tugas copyediting yang berjalan tetapi tidak menyentuh yang sudah selesai', function () {
    $running = acceptedSubmission($this, SubmissionStatus::InCopyediting);
    Copyediting::factory()->create(['submission_id' => $running->id, 'status' => Copyediting::STATUS_IN_PROGRESS]);
    $finished = acceptedSubmission($this, SubmissionStatus::InProduction);
    Copyediting::factory()->create(['submission_id' => $finished->id, 'status' => Copyediting::STATUS_COMPLETED, 'completed_at' => now()]);

    $this->actingAs($this->eic)->post(terminateUrl($this, $running), ['termination_reason' => $this->reason]);
    $this->actingAs($this->eic)->post(terminateUrl($this, $finished), ['termination_reason' => $this->reason]);

    expect(Copyediting::where('submission_id', $running->id)->value('status'))->toBe(Copyediting::STATUS_CANCELLED)
        ->and(Copyediting::where('submission_id', $finished->id)->value('status'))->toBe(Copyediting::STATUS_COMPLETED);
});

it('mengeluarkan artikel dari edisi draf atau terjadwal dan merapikan urutan', function () {
    $issue  = Issue::factory()->scheduled()->create(['journal_id' => $this->journal->id]);
    $first  = acceptedSubmission($this, SubmissionStatus::Scheduled, true, $issue);
    $second = acceptedSubmission($this, SubmissionStatus::Scheduled, true, $issue);

    $this->actingAs($this->eic)->post(terminateUrl($this, $first), ['termination_reason' => $this->reason]);

    expect(IssueArticle::where('submission_id', $first->id)->exists())->toBeFalse()
        ->and(IssueArticle::where('submission_id', $second->id)->value('sequence'))->toBe(1)
        ->and($issue->fresh()->status)->toBe(Issue::STATUS_SCHEDULED);
});

it('tidak dua kali menghentikan naskah yang sama', function () {
    $submission = acceptedSubmission($this);

    $this->actingAs($this->eic)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason])->assertRedirect();
    $this->actingAs($this->eic)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason])->assertForbidden();

    expect(SubmissionLog::where('submission_id', $submission->id)->where('action', 'terminated')->count())->toBe(1)
        ->and(UserNotification::where('submission_id', $submission->id)->where('type', 'submission_terminated')->where('user_id', $submission->author_id)->count())->toBe(1);
});

it('menyembunyikan artikel yang dihentikan dari edisi publik dan membuat naskah tak bisa terbit', function () {
    $issue      = Issue::factory()->published()->create(['journal_id' => $this->journal->id]);
    $submission = acceptedSubmission($this, SubmissionStatus::Scheduled, true, $issue);
    $this->actingAs($this->eic)->post(terminateUrl($this, $submission), ['termination_reason' => $this->reason]);

    $this->get(route('journal.issue', [$this->journal, $issue]))->assertOk()->assertDontSee($submission->title);
    $this->get(route('journal.article', [$this->journal, $submission->id]))->assertNotFound();
});

it('menampilkan tombol Hentikan naskah hanya bila naskah bisa dihentikan', function () {
    $accepted = acceptedSubmission($this);
    $inReview = acceptedSubmission($this, SubmissionStatus::InReview);

    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $accepted]))->assertOk()->assertSee('Hentikan naskah');
    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $inReview]))->assertOk()->assertDontSee('Hentikan naskah');
});

it('menampilkan hanya naskah diterima milik jurnal ini di daftar Admin Jurnal', function () {
    $mine         = acceptedSubmission($this);
    $inReview     = acceptedSubmission($this, SubmissionStatus::InReview);
    $published    = acceptedSubmission($this, SubmissionStatus::Published);
    $otherJournal = Journal::factory()->create(['status' => 'active']);
    $foreign      = Submission::factory()->submitted()->create(['journal_id' => $otherJournal->id, 'status' => SubmissionStatus::InProduction]);

    $this->actingAs($this->admin)->get(route('journal.manage.accepted.index', $this->journal))
        ->assertOk()
        ->assertSee($mine->title)
        ->assertDontSee($inReview->title)
        ->assertDontSee($published->title)
        ->assertDontSee($foreign->title);
});

it('menolak penghentian lewat daftar Admin Jurnal untuk naskah jurnal lain', function () {
    $otherJournal = Journal::factory()->create(['status' => 'active']);
    $foreign      = Submission::factory()->submitted()->create(['journal_id' => $otherJournal->id, 'status' => SubmissionStatus::InProduction]);

    $this->actingAs($this->admin)->post(route('journal.manage.accepted.terminate', [$this->journal, $foreign]), ['termination_reason' => $this->reason])->assertNotFound();

    expect($foreign->fresh()->status)->toBe(SubmissionStatus::InProduction);
});

it('mempertahankan aturan: author tetap tidak bisa menarik naskah yang sudah diterima', function () {
    $submission = acceptedSubmission($this);

    $this->actingAs(User::find($submission->author_id))
        ->post(route('submissions.withdraw', $submission), ['reason' => 'ingin menarik'])
        ->assertForbidden();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::InProduction);
});
