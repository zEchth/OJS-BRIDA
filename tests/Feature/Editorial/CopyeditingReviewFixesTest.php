<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\UserNotification;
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

function reviewFixFile(Submission $submission, array $attributes = []): SubmissionFile
{
    $path = "journals/{$submission->journal_id}/submissions/{$submission->id}/".str()->uuid().'.docx';
    Storage::disk('s3')->put($path, 'isi');

    return SubmissionFile::factory()->create($attributes + [
        'submission_id' => $submission->id, 'storage_path' => $path, 'disk' => 's3',
        'file_stage'    => 'copyedit', 'file_type' => 'copyedited', 'file_name' => 'sunting.docx',
    ]);
}

it('memberi tahu EIC bila naskah tidak punya Section Editor', function () {
    $this->submission->update(['section_editor_id' => null]);
    Copyediting::factory()->sentToAuthor()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);

    $this->actingAs($this->author)
        ->post(route('submissions.copyedit.respond', $this->submission), ['author_response' => 'approved'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->eic->id, 'type' => 'copyedit_author_responded']);
});

it('tidak memberi tahu EIC yang menulis naskah itu bila tanpa Section Editor', function () {
    $this->submission->update(['section_editor_id' => null]);
    SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $this->eic->id]);
    Copyediting::factory()->sentToAuthor()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);

    $this->actingAs($this->author)->post(route('submissions.copyedit.respond', $this->submission), ['author_response' => 'approved']);

    expect(UserNotification::where('user_id', $this->eic->id)->where('type', 'copyedit_author_responded')->count())->toBe(0);
});

it('menerima tenggat lama yang terisi ulang walau sudah lewat, tetapi menolak tenggat baru di masa lalu', function () {
    $old = Copyediting::factory()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id, 'due_date' => now()->subDays(3)->endOfDay()]);
    $url = route('journal.editorial.copyediting.assign', [$this->journal, $this->submission]);

    $this->actingAs($this->sectionEd)
        ->post($url, ['copyeditor_id' => $this->copyEditor->id, 'due_date' => $old->due_date->toDateString(), 'notes' => 'Catatan baru.'])
        ->assertSessionHasNoErrors();
    expect($old->fresh()->notes)->toBe('Catatan baru.');

    $this->actingAs($this->sectionEd)
        ->post($url, ['copyeditor_id' => $this->copyEditor->id, 'due_date' => now()->subDay()->toDateString()])
        ->assertSessionHasErrors('due_date');
});

it('memberi tahu Copy Editor lama saat diganti', function () {
    Copyediting::factory()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);
    $replacement = userWithRole(RoleSlug::CopyEditor, $this->journal);

    $this->actingAs($this->sectionEd)
        ->post(route('journal.editorial.copyediting.assign', [$this->journal, $this->submission]), ['copyeditor_id' => $replacement->id])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->copyEditor->id, 'title' => 'Penugasan copyediting dialihkan']);
    $this->assertDatabaseHas('user_notifications', ['user_id' => $replacement->id, 'title' => 'Anda ditugaskan sebagai Copy Editor']);
});

it('mengeluarkan naskah yang dihentikan dari daftar dan kartu dasbor Copy Editor', function () {
    Copyediting::factory()->inProgress()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id, 'due_date' => now()->subDay()]);
    $withdrawn = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::Withdrawn]);
    Copyediting::factory()->inProgress()->create(['submission_id' => $withdrawn->id, 'copyeditor_id' => $this->copyEditor->id, 'due_date' => now()->subDay()]);

    $list = $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', $this->journal))->viewData('tasks');
    expect($list->pluck('submission_id')->all())->toBe([$this->submission->id]);

    $stats = collect($this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', $this->journal))->viewData('stats'))->keyBy('label');
    expect($stats['Dikerjakan']['value'])->toBe(1)->and($stats['Terlambat']['value'])->toBe(1);

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.show', [$this->journal, $withdrawn]))->assertForbidden();
});

it('tidak menampilkan naskah yang ditulis EIC di daftar Copyediting EIC itu', function () {
    $own       = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'author_id' => $this->eic->id, 'status' => SubmissionStatus::InCopyediting]);
    $coWritten = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InCopyediting]);
    SubmissionAuthor::factory()->create(['submission_id' => $coWritten->id, 'user_id' => $this->eic->id]);

    $ids = $this->actingAs($this->eic)->get(route('journal.editorial.copyediting.index', $this->journal))->viewData('submissions')->pluck('id')->all();

    expect($ids)->toContain($this->submission->id)->not->toContain($own->id)->not->toContain($coWritten->id);
});

it('menjadikan berkas perbaikan terlihat dan dapat diunduh author setelah dikirim', function () {
    $copyediting = Copyediting::factory()->changesRequested()->create(['submission_id' => $this->submission->id, 'copyeditor_id' => $this->copyEditor->id]);
    reviewFixFile($this->submission, ['visible_to_author' => true, 'version_number' => 1, 'file_name' => 'awal.docx']);
    $correction = reviewFixFile($this->submission, ['visible_to_author' => false, 'version_number' => 2, 'file_name' => 'perbaikan.docx']);

    $this->actingAs($this->author)->get(route('submissions.show', $this->submission))->assertDontSee('perbaikan.docx');
    $this->actingAs($this->author)->get(route('submissions.copyedit-files.download', [$this->submission, $correction]))->assertNotFound();

    $this->actingAs($this->copyEditor)->post(route('journal.copyediting.send-revision', [$this->journal, $this->submission]))->assertSessionHasNoErrors();

    expect($correction->fresh()->visible_to_author)->toBeTrue();

    $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
        ->assertSee('perbaikan.docx')->assertSee('Copyediting · Perbaikan');
    $this->actingAs($this->author)->get(route('submissions.copyedit-files.download', [$this->submission, $correction]))->assertOk();
    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->author->id, 'type' => 'copyedit_revision_sent']);
});

it('menandai tenggat copyediting terlambat hanya selama tugasnya masih berjalan', function (string $state, bool $overdue) {
    $this->freezeSecond();
    $task = Copyediting::factory()->{$state}()->create([
        'submission_id' => $this->submission->id,
        'copyeditor_id' => $this->copyEditor->id,
        'due_date'      => now()->subDays(18),
    ]);

    $page = $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))->assertOk();

    $overdue
        ? $page->assertSee('Terlambat 18 hari')
        : $page->assertDontSee('Terlambat 18 hari')->assertSee($task->due_date->translatedFormat('d M Y'));
})->with([
    'dikerjakan' => ['inProgress', true],
    'selesai'    => ['completed', false],
]);
