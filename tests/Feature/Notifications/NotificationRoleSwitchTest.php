<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Models\UserNotification;
use App\Support\ActiveContext;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->user    = User::factory()->create();
});

/** Mengklik notifikasi dengan peran aktif tertentu, lalu membuka halaman tujuannya. */
function openNotificationAs(object $test, UserJournalRole $active, string $type, ?Submission $submission = null): TestResponse
{
    $notification = UserNotification::create([
        'user_id'       => $test->user->id,
        'journal_id'    => $submission === null ? $test->journal->id : null,
        'submission_id' => $submission?->id,
        'type'          => $type,
        'title'         => 'T',
        'message'       => 'M',
    ]);

    $test->actingAs($test->user)->withSession([ActiveContext::SESSION_KEY => $active->id]);

    $target = $test->get(route('notifications.open', $notification))->headers->get('Location');

    return $test->get($target)->assertOk();
}

function expectActiveAssignment(TestResponse $response, UserJournalRole $expected): void
{
    expect($response->viewData('activeAssignment')->id)->toBe($expected->id)
        ->and(session(ActiveContext::SESSION_KEY))->toBe($expected->id);
}

it('berganti ke peran tujuan notifikasi di jurnal yang sama', function () {
    $eic        = grantRole($this->user, RoleSlug::Eic, $this->journal);
    $reviewer   = grantRole($this->user, RoleSlug::Reviewer, $this->journal);
    $submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);

    expectActiveAssignment(openNotificationAs($this, $eic, 'reviewer_invited', $submission), $reviewer);
});

it('berganti dari Section Editor ke EIC untuk naskah baru', function () {
    $editor     = grantRole($this->user, RoleSlug::SectionEditor, $this->journal);
    $eic        = grantRole($this->user, RoleSlug::Eic, $this->journal);
    $submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);

    expectActiveAssignment(openNotificationAs($this, $editor, 'submission_received', $submission), $eic);
});

it('berganti ke Author saat membuka notifikasi naskah milik sendiri', function () {
    $editor     = grantRole($this->user, RoleSlug::SectionEditor, $this->journal);
    $author     = grantRole($this->user, RoleSlug::Author, $this->journal);
    $submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'author_id' => $this->user->id]);

    expectActiveAssignment(openNotificationAs($this, $editor, 'decision_made', $submission), $author);
});

it('memilih peran yang dibutuhkan halaman di jurnal lain, bukan peran tertinggi di jurnal itu', function () {
    $other = Journal::factory()->create();
    $eic   = grantRole($this->user, RoleSlug::Eic, $other);
    grantRole($this->user, RoleSlug::JournalAdmin, $this->journal);
    $reviewer   = grantRole($this->user, RoleSlug::Reviewer, $this->journal);
    $submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);

    expectActiveAssignment(openNotificationAs($this, $eic, 'reviewer_invited', $submission), $reviewer);
});

it('berganti ke Admin Jurnal untuk permintaan peran', function () {
    $reviewer = grantRole($this->user, RoleSlug::Reviewer, $this->journal);
    $admin    = grantRole($this->user, RoleSlug::JournalAdmin, $this->journal);

    expectActiveAssignment(openNotificationAs($this, $reviewer, 'role_requested'), $admin);
});

it('mempertahankan peran aktif bila peran itu juga boleh membuka halamannya', function () {
    grantRole($this->user, RoleSlug::Eic, $this->journal);
    $editor = grantRole($this->user, RoleSlug::SectionEditor, $this->journal);

    $this->actingAs($this->user)->withSession([ActiveContext::SESSION_KEY => $editor->id]);

    expectActiveAssignment($this->get(route('journal.editorial.copyediting.index', $this->journal))->assertOk(), $editor);
});

it('mempertahankan Admin Sistem di halaman kelola jurnal', function () {
    $systemAdmin = grantRole($this->user, RoleSlug::SystemAdmin);
    grantRole($this->user, RoleSlug::JournalAdmin, $this->journal);

    $this->actingAs($this->user)->withSession([ActiveContext::SESSION_KEY => $systemAdmin->id]);

    expectActiveAssignment($this->get(route('journal.manage.structure', $this->journal))->assertOk(), $systemAdmin);
});

it('tidak mengubah peran aktif di halaman umum', function (string $route) {
    grantRole($this->user, RoleSlug::Eic, $this->journal);
    $reviewer = grantRole($this->user, RoleSlug::Reviewer, $this->journal);

    $this->actingAs($this->user)->withSession([ActiveContext::SESSION_KEY => $reviewer->id]);

    expectActiveAssignment($this->get(route($route))->assertOk(), $reviewer);
})->with(['notifications.index', 'settings.profile']);
