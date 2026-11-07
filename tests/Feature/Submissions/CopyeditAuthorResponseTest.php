<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal    = Journal::factory()->create();
    $this->copyEditor = userWithRole(RoleSlug::CopyEditor, $this->journal);
    $this->sectionEd  = userWithRole(RoleSlug::SectionEditor, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InCopyediting,
        'current_stage'     => 'copyediting',
        'section_editor_id' => $this->sectionEd->id,
    ]);
    $this->author      = $this->submission->author;
    $this->copyediting = Copyediting::factory()->sentToAuthor()->create([
        'submission_id' => $this->submission->id,
        'copyeditor_id' => $this->copyEditor->id,
        'assigned_by'   => $this->sectionEd->id,
    ]);
    $this->file = authorCopyeditFile($this->submission, ['visible_to_author' => true, 'file_name' => 'hasil-sunting.docx']);
});

function authorCopyeditFile(Submission $submission, array $attributes = []): SubmissionFile
{
    $path = "journals/{$submission->journal_id}/submissions/{$submission->id}/".str()->uuid().'.docx';
    Storage::disk('s3')->put($path, 'isi');

    return SubmissionFile::factory()->create($attributes + [
        'submission_id' => $submission->id, 'storage_path' => $path, 'disk' => 's3',
        'file_stage'    => 'copyedit', 'file_type' => 'copyedited', 'file_name' => 'berkas.docx',
    ]);
}

function respondUrl(object $test): string
{
    return route('submissions.copyedit.respond', $test->submission);
}

it('menampilkan blok Copyediting kepada author setelah Copy Editor mengirim', function () {
    $this->copyediting->update(['copyeditor_notes' => 'Perhatikan istilah di bab dua.']);

    $this->actingAs($this->author)
        ->get(route('submissions.show', $this->submission))
        ->assertOk()
        ->assertSee('hasil-sunting.docx')
        ->assertSee('Perhatikan istilah di bab dua.')
        ->assertSee('Setuju dengan hasil sunting')
        ->assertSee(route('submissions.copyedit-files.download', [$this->submission, $this->file]), false);
});

it('tidak menampilkan apa pun tentang copyediting sebelum hasil sunting dikirim', function () {
    $this->copyediting->update(['sent_to_author_at' => null]);
    $this->file->update(['visible_to_author' => false]);

    $this->actingAs($this->author)
        ->get(route('submissions.show', $this->submission))
        ->assertOk()
        ->assertDontSee('hasil-sunting.docx')
        ->assertDontSee('Jawaban Anda');

    $this->actingAs($this->author)
        ->get(route('submissions.copyedit-files.download', [$this->submission, $this->file]))
        ->assertForbidden();
});

it('menyetujui hasil sunting dengan notifikasi ke Copy Editor dan Section Editor serta log', function () {
    $this->actingAs($this->author)
        ->post(respondUrl($this), ['author_response' => 'approved'])
        ->assertRedirect(route('submissions.show', $this->submission))
        ->assertSessionHasNoErrors();

    $copyediting = $this->copyediting->fresh();

    expect($copyediting->author_response)->toBe('approved')
        ->and($copyediting->author_responded_at)->not->toBeNull()
        ->and($copyediting->status)->toBe(Copyediting::STATUS_IN_PROGRESS)
        ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::InCopyediting);

    foreach ([$this->copyEditor, $this->sectionEd] as $recipient) {
        $this->assertDatabaseHas('user_notifications', ['user_id' => $recipient->id, 'submission_id' => $this->submission->id, 'type' => 'copyedit_author_responded']);
    }
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'copyedit_author_responded', 'user_id' => $this->author->id]);
});

it('meminta perbaikan dengan catatan wajib', function () {
    $this->actingAs($this->author)
        ->post(respondUrl($this), ['author_response' => 'changes_requested'])
        ->assertSessionHasErrors('author_response_notes');

    expect($this->copyediting->fresh()->author_response)->toBeNull();

    $this->actingAs($this->author)
        ->post(respondUrl($this), ['author_response' => 'changes_requested', 'author_response_notes' => 'Periksa kembali istilah di bagian metode.'])
        ->assertSessionHasNoErrors();

    $copyediting = $this->copyediting->fresh();
    expect($copyediting->author_response)->toBe('changes_requested')
        ->and($copyediting->author_response_notes)->toBe('Periksa kembali istilah di bagian metode.');
});

it('menolak jawaban yang tidak dikenal atau kosong', function (array $payload) {
    $this->actingAs($this->author)->post(respondUrl($this), $payload)->assertSessionHasErrors('author_response');

    expect($this->copyediting->fresh()->author_response)->toBeNull();
})->with([[[]], [['author_response' => 'mungkin']]]);

it('menjadikan jawaban final dan tidak ganda', function () {
    $this->actingAs($this->author)->post(respondUrl($this), ['author_response' => 'approved'])->assertSessionHasNoErrors();
    $this->actingAs($this->author)->post(respondUrl($this), ['author_response' => 'changes_requested', 'author_response_notes' => 'Berubah pikiran.'])->assertForbidden();

    expect($this->copyediting->fresh()->author_response)->toBe('approved')
        ->and(UserNotification::where('type', 'copyedit_author_responded')->count())->toBe(2);
});

it('menolak jawaban sebelum hasil sunting dikirim', function () {
    $this->copyediting->update(['sent_to_author_at' => null]);

    $this->actingAs($this->author)->post(respondUrl($this), ['author_response' => 'approved'])->assertForbidden();
});

it('menolak jawaban dari pengguna lain', function (string $actor) {
    $user = match ($actor) {
        'other-author'   => userWithRole(RoleSlug::Author, $this->journal),
        'copy-editor'    => $this->copyEditor,
        'section-editor' => $this->sectionEd,
        'eic'            => userWithRole(RoleSlug::Eic, $this->journal),
    };

    $this->actingAs($user)->post(respondUrl($this), ['author_response' => 'approved'])->assertForbidden();

    expect($this->copyediting->fresh()->author_response)->toBeNull();
})->with(['other-author', 'copy-editor', 'section-editor', 'eic']);

it('menolak jawaban bila naskah tidak lagi di copyediting', function () {
    $this->submission->update(['status' => SubmissionStatus::InProduction]);

    $this->actingAs($this->author)->post(respondUrl($this), ['author_response' => 'approved'])->assertForbidden();
});

it('hanya menyajikan hasil sunting yang sudah dikirim kepada pemilik naskah', function () {
    $this->actingAs($this->author)
        ->get(route('submissions.copyedit-files.download', [$this->submission, $this->file]))
        ->assertOk()
        ->assertDownload('hasil-sunting.docx');

    $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))
        ->get(route('submissions.copyedit-files.download', [$this->submission, $this->file]))
        ->assertForbidden();
});

it('tidak menyajikan berkas yang bukan hasil sunting atau belum terlihat author', function () {
    $hidden     = authorCopyeditFile($this->submission, ['visible_to_author' => false]);
    $manuscript = authorCopyeditFile($this->submission, ['file_stage' => 'submission', 'file_type' => 'manuscript', 'visible_to_author' => true]);

    foreach ([$hidden, $manuscript] as $file) {
        $this->actingAs($this->author)
            ->get(route('submissions.copyedit-files.download', [$this->submission, $file]))
            ->assertNotFound();
    }
});

it('tidak menyajikan hasil sunting naskah lain lewat URL naskah sendiri', function () {
    $mine = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id, 'status' => SubmissionStatus::InCopyediting]);
    Copyediting::factory()->sentToAuthor()->create(['submission_id' => $mine->id, 'copyeditor_id' => $this->copyEditor->id]);
    $foreign = authorCopyeditFile(Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]), ['visible_to_author' => true]);

    $this->actingAs($this->author)
        ->get(route('submissions.copyedit-files.download', [$mine, $foreign]))
        ->assertNotFound();
});

it('menautkan notifikasi ke Copy Editor dan Section Editor ke halaman masing-masing', function () {
    $this->actingAs($this->author)->post(respondUrl($this), ['author_response' => 'approved']);

    $this->actingAs($this->copyEditor)->get(route('notifications.index'))
        ->assertSee(route('journal.copyediting.show', [$this->journal, $this->submission]), false);
    $this->actingAs($this->sectionEd)->get(route('notifications.index'))
        ->assertSee(route('journal.editorial.assigned.show', [$this->journal, $this->submission]), false);
});

it('menampilkan jawaban author kepada EIC dan Section Editor', function () {
    $eic = userWithRole(RoleSlug::Eic, $this->journal);
    $this->actingAs($this->author)->post(respondUrl($this), ['author_response' => 'changes_requested', 'author_response_notes' => 'Istilah metode perlu diperbaiki.']);

    $this->actingAs($eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
        ->assertSee('Meminta perbaikan')->assertSee('Istilah metode perlu diperbaiki.');
    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertSee('Meminta perbaikan');
});

it('menampilkan jawaban yang sudah diberikan kepada author tanpa formulir lagi', function () {
    $this->copyediting->update(['author_response' => 'approved', 'author_responded_at' => now()]);

    $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
        ->assertSee('Anda menyetujui hasil sunting')
        ->assertDontSee('Kirim jawaban');
});
