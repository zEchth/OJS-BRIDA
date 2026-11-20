<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\UserNotification;

beforeEach(function () {
    $this->journal    = Journal::factory()->create();
    $this->eic        = userWithRole(RoleSlug::Eic, $this->journal);
    $this->sectionEd  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->copyEditor = userWithRole(RoleSlug::CopyEditor, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InCopyediting,
        'current_stage'     => 'copyediting',
        'section_editor_id' => $this->sectionEd->id,
    ]);
});

function assignUrl(object $test, ?Submission $submission = null): string
{
    return route('journal.editorial.copyediting.assign', [$test->journal, $submission ?? $test->submission]);
}

it('menugaskan Copy Editor oleh Section Editor yang bertugas, dengan notifikasi dan log', function () {
    $this->actingAs($this->sectionEd)
        ->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id, 'due_date' => now()->addDays(10)->toDateString(), 'notes' => 'Fokus pada abstrak.'])
        ->assertRedirect(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertSessionHasNoErrors();

    $copyediting = Copyediting::where('submission_id', $this->submission->id)->firstOrFail();

    expect($copyediting->copyeditor_id)->toBe($this->copyEditor->id)
        ->and($copyediting->assigned_by)->toBe($this->sectionEd->id)
        ->and($copyediting->status)->toBe(Copyediting::STATUS_ASSIGNED)
        ->and($copyediting->notes)->toBe('Fokus pada abstrak.')
        ->and($copyediting->due_date->toDateString())->toBe(now()->addDays(10)->toDateString());

    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->copyEditor->id, 'submission_id' => $this->submission->id, 'type' => 'copyedit_assigned']);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'copyedit_assigned', 'user_id' => $this->sectionEd->id]);
});

it('memakai tenggat bawaan tahap bila tenggat dikosongkan', function () {
    $this->actingAs($this->eic)
        ->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id])
        ->assertSessionHasNoErrors();

    $copyediting = Copyediting::firstOrFail();

    expect($copyediting->assigned_by)->toBe($this->eic->id)
        ->and($copyediting->due_date)->not->toBeNull();
});

it('menolak pilihan yang bukan Copy Editor aktif di jurnal ini', function (string $case) {
    $other = match ($case) {
        'reviewer'      => userWithRole(RoleSlug::Reviewer, $this->journal),
        'other-journal' => userWithRole(RoleSlug::CopyEditor, Journal::factory()->create()),
        'inactive'      => tap(userWithRole(RoleSlug::CopyEditor, $this->journal), fn ($user) => $user->update(['is_active' => false])),
        'author'        => tap($this->submission->author, fn ($user) => grantRole($user, RoleSlug::CopyEditor, $this->journal)),
    };

    $this->actingAs($this->eic)
        ->post(assignUrl($this), ['copyeditor_id' => $other->id])
        ->assertSessionHasErrors('copyeditor_id');

    expect(Copyediting::count())->toBe(0);
})->with(['reviewer', 'other-journal', 'inactive', 'author']);

it('menolak co-author berakun sebagai Copy Editor', function () {
    $coAuthor = userWithRole(RoleSlug::CopyEditor, $this->journal);
    SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $coAuthor->id]);

    $this->actingAs($this->eic)
        ->post(assignUrl($this), ['copyeditor_id' => $coAuthor->id])
        ->assertSessionHasErrors('copyeditor_id');
});

it('mengganti Copy Editor selama belum ada hasil sunting', function () {
    Copyediting::factory()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);
    $replacement = userWithRole(RoleSlug::CopyEditor, $this->journal);

    $this->actingAs($this->sectionEd)
        ->post(assignUrl($this), ['copyeditor_id' => $replacement->id])
        ->assertSessionHasNoErrors();

    expect(Copyediting::count())->toBe(1)
        ->and(Copyediting::first()->copyeditor_id)->toBe($replacement->id);

    $this->assertDatabaseHas('user_notifications', ['user_id' => $replacement->id, 'type' => 'copyedit_assigned']);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'copyedit_reassigned']);
});

it('hanya memperbarui tenggat dan catatan bila Copy Editor yang sama dipilih lagi', function () {
    Copyediting::factory()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);

    $this->actingAs($this->sectionEd)
        ->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id, 'notes' => 'Catatan baru.'])
        ->assertSessionHasNoErrors();

    expect(Copyediting::first()->notes)->toBe('Catatan baru.')
        ->and(UserNotification::where('type', 'copyedit_assigned')->count())->toBe(0)
        ->and(SubmissionLog::whereIn('action', ['copyedit_assigned', 'copyedit_reassigned'])->count())->toBe(0);
});

it('tidak mengganti Copy Editor setelah hasil sunting diunggah', function () {
    Copyediting::factory()->inProgress()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);
    $replacement = userWithRole(RoleSlug::CopyEditor, $this->journal);

    $this->actingAs($this->sectionEd)
        ->post(assignUrl($this), ['copyeditor_id' => $replacement->id])
        ->assertSessionHasErrors('general');

    expect(Copyediting::first()->copyeditor_id)->toBe($this->copyEditor->id);
});

it('tidak mengganti Copy Editor bila sudah ada berkas hasil sunting', function () {
    Copyediting::factory()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);
    SubmissionFile::factory()->create(['submission_id' => $this->submission->id, 'file_stage' => 'copyedit', 'file_type' => 'copyedited', 'uploaded_by' => $this->copyEditor->id]);
    $replacement = userWithRole(RoleSlug::CopyEditor, $this->journal);

    $this->actingAs($this->sectionEd)
        ->post(assignUrl($this), ['copyeditor_id' => $replacement->id])
        ->assertSessionHasErrors('general');

    expect(Copyediting::first()->copyeditor_id)->toBe($this->copyEditor->id);
});

it('membuat satu penugasan saja bila dikirim dua kali berturut-turut', function () {
    $this->actingAs($this->eic)->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id]);
    $this->actingAs($this->eic)->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id]);

    expect(Copyediting::count())->toBe(1)
        ->and(UserNotification::where('type', 'copyedit_assigned')->count())->toBe(1);
});

it('menolak peran dan pengguna yang tidak berwenang', function (string $actor) {
    $user = match ($actor) {
        'other-section-editor' => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'copy-editor'          => $this->copyEditor,
        'journal-admin'        => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'author'               => $this->submission->author,
        'eic-other-journal'    => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $this->actingAs($user)
        ->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id])
        ->assertForbidden();

    expect(Copyediting::count())->toBe(0);
})->with(['other-section-editor', 'copy-editor', 'journal-admin', 'author', 'eic-other-journal']);

it('menolak EIC yang menulis naskah itu sendiri', function () {
    $this->submission->update(['author_id' => $this->eic->id]);

    $this->actingAs($this->eic)
        ->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id])
        ->assertForbidden();
});

it('menolak penugasan bila naskah tidak sedang di tahap copyediting', function () {
    $this->submission->update(['status' => SubmissionStatus::InReview]);

    $this->actingAs($this->eic)
        ->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id])
        ->assertForbidden();
});

it('menolak naskah dari jurnal lain lewat URL jurnal ini', function () {
    $foreign = Submission::factory()->submitted()->create(['status' => SubmissionStatus::InCopyediting]);

    $this->actingAs($this->eic)
        ->post(route('journal.editorial.copyediting.assign', [$this->journal, $foreign]), ['copyeditor_id' => $this->copyEditor->id])
        ->assertNotFound();
});

it('memvalidasi tenggat dan Copy Editor wajib', function () {
    $this->actingAs($this->eic)
        ->post(assignUrl($this), ['due_date' => now()->subDay()->toDateString()])
        ->assertSessionHasErrors(['copyeditor_id', 'due_date']);
});

it('menampilkan daftar Copyediting: EIC melihat semua, Section Editor hanya yang ditugaskan', function () {
    $mine   = $this->submission;
    $others = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id, 'status' => SubmissionStatus::InCopyediting,
        'section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id,
    ]);
    $inReview = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InReview]);

    $eicList = $this->actingAs($this->eic)->get(route('journal.editorial.copyediting.index', $this->journal))->assertOk();
    expect($eicList->viewData('submissions')->pluck('id')->all())->toEqualCanonicalizing([$mine->id, $others->id]);

    $seList = $this->actingAs($this->sectionEd)->get(route('journal.editorial.copyediting.index', $this->journal))->assertOk();
    expect($seList->viewData('submissions')->pluck('id')->all())->toBe([$mine->id])
        ->and($seList->viewData('submissions')->pluck('id')->all())->not->toContain($inReview->id);
});

it('menolak daftar Copyediting bagi peran lain dan pengguna jurnal lain', function (string $actor) {
    $user = match ($actor) {
        'copy-editor'   => $this->copyEditor,
        'journal-admin' => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'eic-other'     => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $this->actingAs($user)->get(route('journal.editorial.copyediting.index', $this->journal))->assertForbidden();
})->with(['copy-editor', 'journal-admin', 'eic-other']);

it('menampilkan bagian Copyediting di detail naskah EIC dan SE menggantikan proses review', function () {
    ReviewRound::factory()->closed()->create(['submission_id' => $this->submission->id]);

    foreach ([
        [$this->eic, route('journal.editorial.submissions.show', [$this->journal, $this->submission])],
        [$this->sectionEd, route('journal.editorial.assigned.show', [$this->journal, $this->submission])],
    ] as [$user, $url]) {
        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Tugaskan Copy Editor')
            ->assertSee('Riwayat copyediting')
            ->assertSee('Riwayat review')
            ->assertSee($this->copyEditor->email);
    }
});

it('tidak menampilkan bagian Copyediting selama naskah masih di review', function () {
    $this->submission->update(['status' => SubmissionStatus::InReview]);

    $this->actingAs($this->eic)
        ->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
        ->assertOk()
        ->assertDontSee('Tugaskan Copy Editor');
});

it('menyembunyikan formulir penugasan setelah terkunci dan menampilkan alasannya', function () {
    Copyediting::factory()->inProgress()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);

    $this->actingAs($this->eic)
        ->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
        ->assertOk()
        ->assertDontSee('Ganti Copy Editor')
        ->assertSee('tidak bisa diganti');
});

it('mengarahkan EIC kembali ke Semua Naskah setelah menugaskan', function () {
    $this->actingAs($this->eic)
        ->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id])
        ->assertRedirect(route('journal.editorial.submissions.show', [$this->journal, $this->submission]));
});

it('menautkan daftar Copyediting ke halaman detail naskah', function () {
    $this->actingAs($this->sectionEd)
        ->get(route('journal.editorial.copyediting.index', $this->journal))
        ->assertSee(route('journal.editorial.assigned.show', [$this->journal, $this->submission]), false);

    $this->actingAs($this->eic)
        ->get(route('journal.editorial.copyediting.index', $this->journal))
        ->assertSee(route('journal.editorial.submissions.show', [$this->journal, $this->submission]), false);
});

it('menautkan notifikasi penugasan ke area Copy Editor', function () {
    $this->actingAs($this->eic)->post(assignUrl($this), ['copyeditor_id' => $this->copyEditor->id]);

    $this->actingAs($this->copyEditor)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee(route('journal.copyediting.index', $this->journal), false);
});

it('menampilkan menu Copyediting di sidebar EIC dan Section Editor', function () {
    $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))
        ->assertSee(route('journal.editorial.copyediting.index', $this->journal), false);
    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.index', $this->journal))
        ->assertSee(route('journal.editorial.copyediting.index', $this->journal), false);
});
