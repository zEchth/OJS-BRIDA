<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\UserNotification;
use App\Support\SubmissionProgress;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal    = Journal::factory()->create();
    $this->copyEditor = userWithRole(RoleSlug::CopyEditor, $this->journal);
    $this->sectionEd  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic        = userWithRole(RoleSlug::Eic, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InCopyediting,
        'current_stage'     => 'copyediting',
        'section_editor_id' => $this->sectionEd->id,
    ]);
    $this->author = $this->submission->author;
});

function taskWith(object $test, string $state): Copyediting
{
    return $test->copyediting = Copyediting::factory()->{$state}()->create([
        'submission_id' => $test->submission->id,
        'copyeditor_id' => $test->copyEditor->id,
        'assigned_by'   => $test->sectionEd->id,
    ]);
}

function copyeditFileFor(Submission $submission, array $attributes = []): SubmissionFile
{
    $path = "journals/{$submission->journal_id}/submissions/{$submission->id}/".str()->uuid().'.docx';
    Storage::disk('s3')->put($path, 'isi');

    return SubmissionFile::factory()->create($attributes + [
        'submission_id' => $submission->id, 'storage_path' => $path, 'disk' => 's3',
        'file_stage'    => 'copyedit', 'file_type' => 'copyedited', 'file_name' => 'sunting.docx',
    ]);
}

function closeUrl(object $test): string
{
    return route('journal.editorial.copyediting.close', [$test->journal, $test->submission]);
}

it('menurunkan fase tugas dari kolom yang ada', function (string $state, string $phase) {
    expect(Copyediting::factory()->{$state}()->make()->phase())->toBe($phase);
})->with([
    ['inProgress', Copyediting::PHASE_DRAFTING],
    ['sentToAuthor', Copyediting::PHASE_AWAITING_AUTHOR],
    ['approvedByAuthor', Copyediting::PHASE_AWAITING_CLOSE],
    ['changesRequested', Copyediting::PHASE_CORRECTING],
    ['completed', Copyediting::PHASE_COMPLETED],
]);

it('menutup copyediting yang disetujui author: tugas selesai dan naskah masuk production', function () {
    taskWith($this, 'approvedByAuthor');
    $final = copyeditFileFor($this->submission, ['visible_to_author' => true]);

    $this->actingAs($this->sectionEd)->post(closeUrl($this))
        ->assertRedirect(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertSessionHasNoErrors();

    $submission = $this->submission->fresh();

    expect($this->copyediting->fresh()->status)->toBe(Copyediting::STATUS_COMPLETED)
        ->and($this->copyediting->fresh()->completed_at)->not->toBeNull()
        ->and($submission->status)->toBe(SubmissionStatus::InProduction)
        ->and($submission->current_stage)->toBe('production')
        ->and($submission->due_at)->not->toBeNull()
        ->and($submission->latestCopyeditedFile()->is($final))->toBeTrue();

    $this->assertDatabaseHas('submission_logs', [
        'submission_id' => $this->submission->id, 'action' => 'copyedit_completed',
        'from_status'   => 'in_copyediting', 'to_status' => 'in_production', 'user_id' => $this->sectionEd->id,
    ]);
    foreach ([$this->author, $this->copyEditor] as $recipient) {
        $this->assertDatabaseHas('user_notifications', ['user_id' => $recipient->id, 'submission_id' => $this->submission->id, 'type' => 'copyedit_completed']);
    }
});

it('menutup setelah perbaikan dikirim dan memakai berkas perbaikan sebagai naskah final', function () {
    taskWith($this, 'changesRequested');
    copyeditFileFor($this->submission, ['visible_to_author' => true]);
    $correction = copyeditFileFor($this->submission, ['visible_to_author' => false, 'version_number' => 2]);
    $this->copyediting->update(['revision_sent_at' => now()]);

    $this->actingAs($this->sectionEd)->post(closeUrl($this))->assertSessionHasNoErrors();

    expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InProduction)
        ->and($this->submission->fresh()->latestCopyeditedFile()->is($correction))->toBeTrue();
});

it('menolak penutupan sebelum syaratnya terpenuhi', function (string $state) {
    taskWith($this, $state);

    $this->actingAs($this->sectionEd)->post(closeUrl($this))->assertForbidden();

    expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InCopyediting)
        ->and($this->copyediting->fresh()->status)->not->toBe(Copyediting::STATUS_COMPLETED);
})->with(['inProgress', 'sentToAuthor', 'changesRequested']);

it('menolak penutupan tanpa Copy Editor', function () {
    $this->actingAs($this->sectionEd)->post(closeUrl($this))->assertForbidden();
});

it('mengizinkan EIC menutup sebagai cadangan', function () {
    taskWith($this, 'approvedByAuthor');

    $this->actingAs($this->eic)->post(closeUrl($this))
        ->assertRedirect(route('journal.editorial.submissions.show', [$this->journal, $this->submission]));

    expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InProduction);
});

it('menolak penutupan oleh pihak yang tidak berwenang', function (string $actor) {
    taskWith($this, 'approvedByAuthor');

    $user = match ($actor) {
        'other-section-editor' => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'copy-editor'          => $this->copyEditor,
        'journal-admin'        => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'author'               => $this->author,
        'eic-other-journal'    => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $this->actingAs($user)->post(closeUrl($this))->assertForbidden();

    expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InCopyediting);
})->with(['other-section-editor', 'copy-editor', 'journal-admin', 'author', 'eic-other-journal']);

it('menolak EIC yang menulis naskah itu sendiri', function () {
    taskWith($this, 'approvedByAuthor');
    $this->submission->update(['author_id' => $this->eic->id]);

    $this->actingAs($this->eic)->post(closeUrl($this))->assertForbidden();
});

it('hanya membuat satu transisi bila ditutup dua kali', function () {
    taskWith($this, 'approvedByAuthor');

    $this->actingAs($this->sectionEd)->post(closeUrl($this))->assertSessionHasNoErrors();
    $this->actingAs($this->sectionEd)->post(closeUrl($this))->assertForbidden();

    expect(SubmissionLog::where('action', 'copyedit_completed')->count())->toBe(1)
        ->and(UserNotification::where('type', 'copyedit_completed')->count())->toBe(2);
});

it('tetap bisa ditutup walau tenggat terlewat', function () {
    taskWith($this, 'approvedByAuthor');
    $this->copyediting->update(['due_date' => now()->subDays(5)]);

    $this->actingAs($this->sectionEd)->post(closeUrl($this))->assertSessionHasNoErrors();

    expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InProduction);
});

it('memajukan progress naskah ke Produksi dan menampilkannya kepada author', function () {
    taskWith($this, 'approvedByAuthor');
    $this->actingAs($this->sectionEd)->post(closeUrl($this));

    $progress = SubmissionProgress::for($this->submission->fresh());
    $current  = collect($progress['stages'])->firstWhere('state', 'current');

    expect($current['key'])->toBe('production');

    $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
        ->assertOk()
        ->assertSee('Copyediting selesai. Naskah Anda masuk tahap produksi.');
});

it('menampilkan tombol tutup hanya saat siap ditutup', function () {
    taskWith($this, 'sentToAuthor');
    $url = route('journal.editorial.assigned.show', [$this->journal, $this->submission]);

    $this->actingAs($this->sectionEd)->get($url)->assertOk()->assertSee('Menunggu jawaban author.')->assertDontSee('Tutup copyediting');

    $this->copyediting->update(['author_response' => 'approved', 'author_responded_at' => now()]);

    $this->actingAs($this->sectionEd)->get($url)->assertOk()->assertSee('Tutup copyediting');
});

it('menautkan notifikasi penutupan dan perbaikan ke halaman yang tepat', function () {
    taskWith($this, 'approvedByAuthor');
    $this->actingAs($this->sectionEd)->post(closeUrl($this));

    expect(notificationDestinations($this->author))->toContain(route('submissions.show', $this->submission));
    expect(notificationDestinations($this->copyEditor))->toContain(route('journal.copyediting.show', [$this->journal, $this->submission]));

    UserNotification::create(['user_id' => $this->sectionEd->id, 'submission_id' => $this->submission->id, 'type' => 'copyedit_revision_sent', 'title' => 'Perbaikan hasil sunting masuk', 'message' => 'x']);
    expect(notificationDestinations($this->sectionEd))->toContain(route('journal.editorial.assigned.show', [$this->journal, $this->submission]));
});

// ---- Perbaikan oleh Copy Editor -------------------------------------------------------------

function uploadCorrection(object $test, $as = null)
{
    return test()->actingAs($as ?? $test->copyEditor)->post(
        route('journal.copyediting.files.store', [$test->journal, $test->submission]),
        ['file' => UploadedFile::fake()->create('perbaikan.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')]
    );
}

it('mengizinkan unggah berkas perbaikan hanya setelah author meminta perbaikan', function () {
    taskWith($this, 'changesRequested');

    uploadCorrection($this)->assertSessionHasNoErrors();

    $correction = SubmissionFile::where('file_stage', 'copyedit')->firstOrFail();
    expect($correction->visible_to_author)->toBeFalse()->and($correction->version_number)->toBe(2);
});

it('menolak unggah saat menunggu jawaban author atau setelah disetujui', function (string $state) {
    taskWith($this, $state);

    uploadCorrection($this)->assertForbidden();
})->with(['sentToAuthor', 'approvedByAuthor']);

it('mengunci berkas yang sudah dikirim ke author selama fase perbaikan', function () {
    taskWith($this, 'changesRequested');
    $sent       = copyeditFileFor($this->submission, ['visible_to_author' => true]);
    $correction = copyeditFileFor($this->submission, ['visible_to_author' => false, 'version_number' => 2]);

    $this->actingAs($this->copyEditor)->delete(route('journal.copyediting.files.destroy', [$this->journal, $this->submission, $sent]))
        ->assertSessionHasErrors('file');
    $this->actingAs($this->copyEditor)->delete(route('journal.copyediting.files.destroy', [$this->journal, $this->submission, $correction]))
        ->assertSessionHasNoErrors();

    expect(SubmissionFile::find($sent->id))->not->toBeNull()
        ->and(SubmissionFile::find($correction->id))->toBeNull();
});

it('mengirim perbaikan ke Section Editor sekali saja dengan notifikasi dan log', function () {
    taskWith($this, 'changesRequested');
    copyeditFileFor($this->submission, ['visible_to_author' => false, 'version_number' => 2]);
    $url = route('journal.copyediting.send-revision', [$this->journal, $this->submission]);

    $this->actingAs($this->copyEditor)->post($url)->assertSessionHasNoErrors();

    expect($this->copyediting->fresh()->revision_sent_at)->not->toBeNull()
        ->and($this->copyediting->fresh()->phase())->toBe(Copyediting::PHASE_AWAITING_CLOSE);

    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->sectionEd->id, 'type' => 'copyedit_revision_sent']);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'copyedit_revision_sent']);

    $this->actingAs($this->copyEditor)->post($url)->assertForbidden();
    uploadCorrection($this)->assertForbidden();

    expect(UserNotification::where('type', 'copyedit_revision_sent')->count())->toBe(2)
        ->and(UserNotification::where('type', 'copyedit_revision_sent')->where('user_id', $this->author->id)->count())->toBe(1);
});

it('menolak kirim perbaikan tanpa berkas perbaikan baru', function () {
    taskWith($this, 'changesRequested');
    copyeditFileFor($this->submission, ['visible_to_author' => true]);

    $this->actingAs($this->copyEditor)->post(route('journal.copyediting.send-revision', [$this->journal, $this->submission]))
        ->assertSessionHasErrors('file');

    expect($this->copyediting->fresh()->revision_sent_at)->toBeNull();
});

it('menolak kirim perbaikan bila author tidak meminta perbaikan', function () {
    taskWith($this, 'inProgress');
    copyeditFileFor($this->submission, ['visible_to_author' => false, 'version_number' => 2]);

    $this->actingAs($this->copyEditor)->post(route('journal.copyediting.send-revision', [$this->journal, $this->submission]))
        ->assertSessionHasErrors('copyedit');

    expect($this->copyediting->fresh()->revision_sent_at)->toBeNull();
});

it('menolak kirim perbaikan oleh pihak lain', function () {
    taskWith($this, 'changesRequested');
    copyeditFileFor($this->submission, ['visible_to_author' => false, 'version_number' => 2]);

    foreach ([userWithRole(RoleSlug::CopyEditor, $this->journal), $this->sectionEd, $this->author] as $user) {
        $this->actingAs($user)->post(route('journal.copyediting.send-revision', [$this->journal, $this->submission]))->assertForbidden();
    }
});

it('menampilkan permintaan author dan form perbaikan kepada Copy Editor', function () {
    taskWith($this, 'changesRequested');

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.show', [$this->journal, $this->submission]))
        ->assertOk()
        ->assertSee('Author meminta perbaikan')
        ->assertSee('Mohon periksa kembali istilah teknis di bagian metode.')
        ->assertSee('Kirim perbaikan ke Section Editor');
});

it('menampilkan Pemeriksaan author dengan catatan Copy Editor dan jawaban author di ketiga halaman copyediting', function () {
    taskWith($this, 'approvedByAuthor');

    $pages = [
        [$this->sectionEd, route('journal.editorial.assigned.show', [$this->journal, $this->submission])],
        [$this->copyEditor, route('journal.copyediting.show', [$this->journal, $this->submission])],
        [$this->author, route('submissions.show', $this->submission)],
    ];

    foreach ($pages as [$user, $url]) {
        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSeeInOrder(['Pemeriksaan author', 'Dikirim ke author', 'Jawaban author', 'Disetujui', 'Dijawab', 'Perubahan utama pada tata bahasa abstrak.', 'Menyetujui hasil sunting']);
    }
});

it('tidak menampilkan Pemeriksaan author sebelum hasil sunting dikirim ke author', function () {
    taskWith($this, 'inProgress');

    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertOk()
        ->assertDontSee('Pemeriksaan author');
});
