<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionRevision;
use App\Models\UserNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal    = Journal::factory()->create();
    $this->copyEditor = userWithRole(RoleSlug::CopyEditor, $this->journal);
    $this->eic        = userWithRole(RoleSlug::Eic, $this->journal);
    $this->sectionEd  = userWithRole(RoleSlug::SectionEditor, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InCopyediting,
        'current_stage'     => 'copyediting',
        'section_editor_id' => $this->sectionEd->id,
    ]);
    $this->copyediting = Copyediting::factory()->create([
        'submission_id' => $this->submission->id,
        'copyeditor_id' => $this->copyEditor->id,
        'assigned_by'   => $this->sectionEd->id,
    ]);
});

function copyeditStoredFile(Submission $submission, array $attributes = []): SubmissionFile
{
    $path = "journals/{$submission->journal_id}/submissions/{$submission->id}/".str()->uuid().'.docx';
    Storage::disk('s3')->put($path, 'isi berkas');

    return SubmissionFile::factory()->create($attributes + [
        'submission_id' => $submission->id, 'storage_path' => $path, 'disk' => 's3', 'file_name' => 'berkas.docx',
    ]);
}

function uploadCopyeditFile(object $test, ?UploadedFile $file = null, $as = null)
{
    return test()->actingAs($as ?? $test->copyEditor)->post(
        route('journal.copyediting.files.store', [$test->journal, $test->submission]),
        ['file' => $file ?? UploadedFile::fake()->create('sunting.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')]
    );
}

it('menampilkan tugas hanya kepada Copy Editor yang ditugaskan', function () {
    $this->actingAs($this->copyEditor)
        ->get(route('journal.copyediting.show', [$this->journal, $this->submission]))
        ->assertOk()
        ->assertSee($this->submission->display_title)
        ->assertSee('Hasil sunting');
});

it('menolak tugas bagi pengguna lain', function (string $actor) {
    $user = match ($actor) {
        'other-copy-editor'         => userWithRole(RoleSlug::CopyEditor, $this->journal),
        'copy-editor-other-journal' => userWithRole(RoleSlug::CopyEditor, Journal::factory()->create()),
        'journal-admin'             => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'section-editor'            => $this->sectionEd,
        'author'                    => $this->submission->author,
    };

    $this->actingAs($user)->get(route('journal.copyediting.show', [$this->journal, $this->submission]))->assertForbidden();
    uploadCopyeditFile($this, null, $user)->assertForbidden();
})->with(['other-copy-editor', 'copy-editor-other-journal', 'journal-admin', 'section-editor', 'author']);

it('menolak Copy Editor yang juga penulis naskah itu', function () {
    $this->submission->update(['author_id' => $this->copyEditor->id]);

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.show', [$this->journal, $this->submission]))->assertForbidden();
});

it('menyimpan hasil sunting di S3 dan mengubah status tugas menjadi dikerjakan', function () {
    uploadCopyeditFile($this)->assertSessionHasNoErrors();

    $file = SubmissionFile::where('submission_id', $this->submission->id)->where('file_stage', 'copyedit')->firstOrFail();

    expect($file->file_type)->toBe('copyedited')
        ->and($file->file_name)->toBe('sunting.docx')
        ->and($file->uploaded_by)->toBe($this->copyEditor->id)
        ->and($file->visible_to_author)->toBeFalse()
        ->and($file->visible_to_reviewer)->toBeFalse()
        ->and($file->storage_path)->toStartWith("journals/{$this->journal->id}/submissions/{$this->submission->id}/");

    Storage::disk('s3')->assertExists($file->storage_path);
    expect($this->copyediting->fresh()->status)->toBe(Copyediting::STATUS_IN_PROGRESS);
});

it('menolak berkas dengan tipe isi atau ukuran yang tidak sah', function (callable $make) {
    uploadCopyeditFile($this, $make())->assertSessionHasErrors('file');

    expect(SubmissionFile::where('file_stage', 'copyedit')->count())->toBe(0)
        ->and($this->copyediting->fresh()->status)->toBe(Copyediting::STATUS_ASSIGNED);
})->with([
    'ekstensi tak diizinkan' => [fn () => UploadedFile::fake()->create('sunting.exe', 10, 'application/octet-stream')],
    'terlalu besar'          => [fn () => UploadedFile::fake()->create('sunting.docx', 20481, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
]);

it('membatasi jumlah berkas hasil sunting', function () {
    foreach (range(1, SubmissionFile::COPYEDIT_MAX_COUNT) as $i) {
        copyeditStoredFile($this->submission, ['file_stage' => 'copyedit', 'file_type' => 'copyedited']);
    }

    uploadCopyeditFile($this)->assertSessionHasErrors('file');

    expect(SubmissionFile::where('file_stage', 'copyedit')->count())->toBe(SubmissionFile::COPYEDIT_MAX_COUNT);
});

it('menghapus berkas hasil sunting sendiri sebelum dikirim', function () {
    $file = copyeditStoredFile($this->submission, ['file_stage' => 'copyedit', 'file_type' => 'copyedited']);

    $this->actingAs($this->copyEditor)
        ->delete(route('journal.copyediting.files.destroy', [$this->journal, $this->submission, $file]))
        ->assertSessionHasNoErrors();

    expect(SubmissionFile::find($file->id))->toBeNull();
    Storage::disk('s3')->assertMissing($file->storage_path);
});

it('tidak menghapus berkas selain hasil sunting naskah ini', function () {
    $manuscript = copyeditStoredFile($this->submission, ['file_stage' => 'submission', 'file_type' => 'manuscript']);

    $this->actingAs($this->copyEditor)
        ->delete(route('journal.copyediting.files.destroy', [$this->journal, $this->submission, $manuscript]))
        ->assertSessionHasErrors('file');

    expect(SubmissionFile::find($manuscript->id))->not->toBeNull();
});

it('mengirim hasil sunting ke author dengan notifikasi, log, dan berkas terlihat author', function () {
    $file = copyeditStoredFile($this->submission, ['file_stage' => 'copyedit', 'file_type' => 'copyedited']);

    $this->actingAs($this->copyEditor)
        ->post(route('journal.copyediting.send', [$this->journal, $this->submission]), ['copyeditor_notes' => 'Perubahan utama di abstrak.'])
        ->assertSessionHasNoErrors();

    $copyediting = $this->copyediting->fresh();

    expect($copyediting->sent_to_author_at)->not->toBeNull()
        ->and($copyediting->copyeditor_notes)->toBe('Perubahan utama di abstrak.')
        ->and($copyediting->status)->toBe(Copyediting::STATUS_IN_PROGRESS)
        ->and($file->fresh()->visible_to_author)->toBeTrue();

    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->submission->author_id, 'submission_id' => $this->submission->id, 'type' => 'copyedit_sent']);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'copyedit_sent', 'user_id' => $this->copyEditor->id]);
});

it('menolak kirim tanpa berkas', function () {
    $this->actingAs($this->copyEditor)
        ->post(route('journal.copyediting.send', [$this->journal, $this->submission]), [])
        ->assertSessionHasErrors('file');

    expect($this->copyediting->fresh()->sent_to_author_at)->toBeNull()
        ->and(UserNotification::where('type', 'copyedit_sent')->count())->toBe(0);
});

it('mengunci unggah, hapus, dan kirim setelah dikirim ke author', function () {
    $file = copyeditStoredFile($this->submission, ['file_stage' => 'copyedit', 'file_type' => 'copyedited']);
    $this->copyediting->update(['sent_to_author_at' => now()]);

    uploadCopyeditFile($this)->assertForbidden();
    $this->actingAs($this->copyEditor)->delete(route('journal.copyediting.files.destroy', [$this->journal, $this->submission, $file]))->assertForbidden();
    $this->actingAs($this->copyEditor)->post(route('journal.copyediting.send', [$this->journal, $this->submission]), [])->assertForbidden();

    expect(SubmissionFile::find($file->id))->not->toBeNull()
        ->and(UserNotification::where('type', 'copyedit_sent')->count())->toBe(0);
});

it('tidak mengubah tugas bila naskah tidak lagi di copyediting', function () {
    $this->submission->update(['status' => SubmissionStatus::InProduction]);

    uploadCopyeditFile($this)->assertForbidden();
    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.show', [$this->journal, $this->submission]))->assertOk();
});

it('menolak tugas bagi naskah yang dihentikan', function () {
    $this->submission->update(['status' => SubmissionStatus::Withdrawn]);

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.show', [$this->journal, $this->submission]))->assertForbidden();
});

it('mengizinkan unduh naskah awal sebagai naskah final bila tidak pernah direvisi', function () {
    $manuscript = copyeditStoredFile($this->submission, ['file_stage' => 'submission', 'file_type' => 'manuscript']);

    $this->actingAs($this->copyEditor)
        ->get(route('journal.copyediting.files.download', [$this->journal, $this->submission, $manuscript]))
        ->assertOk()
        ->assertDownload('berkas.docx');
});

it('memakai naskah revisi terakhir sebagai naskah final', function () {
    $original = copyeditStoredFile($this->submission, ['file_stage' => 'submission', 'file_type' => 'manuscript', 'file_name' => 'awal.docx']);
    $revision = SubmissionRevision::factory()->submitted()->create(['submission_id' => $this->submission->id]);
    $revised  = copyeditStoredFile($this->submission, ['file_stage' => 'revision', 'file_type' => 'manuscript', 'revision_id' => $revision->id, 'file_name' => 'revisi.docx']);

    expect($this->submission->finalManuscript()->is($revised))->toBeTrue();

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.files.download', [$this->journal, $this->submission, $revised]))->assertOk();
    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.files.download', [$this->journal, $this->submission, $original]))->assertNotFound();
});

it('tidak menyajikan berkas lain naskah kepada Copy Editor', function (string $stage, string $type) {
    copyeditStoredFile($this->submission, ['file_stage' => 'submission', 'file_type' => 'manuscript']);
    $other = copyeditStoredFile($this->submission, ['file_stage' => $stage, 'file_type' => $type]);

    $this->actingAs($this->copyEditor)
        ->get(route('journal.copyediting.files.download', [$this->journal, $this->submission, $other]))
        ->assertNotFound();
})->with([
    'pendukung'       => ['submission', 'supplementary'],
    'lampiran review' => ['review', 'review_attachment'],
]);

it('menolak unduh berkas naskah lain walau lewat URL naskah ini', function () {
    $foreign = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InCopyediting]);
    $file    = copyeditStoredFile($foreign, ['file_stage' => 'submission', 'file_type' => 'manuscript']);

    $this->actingAs($this->copyEditor)
        ->get(route('journal.copyediting.files.download', [$this->journal, $this->submission, $file]))
        ->assertNotFound();
});

it('menampilkan hasil sunting dan catatan kepada EIC dan Section Editor, bukan kepada pihak lain', function () {
    $file = copyeditStoredFile($this->submission, ['file_stage' => 'copyedit', 'file_type' => 'copyedited', 'file_name' => 'hasil-sunting.docx']);
    $this->copyediting->update(['sent_to_author_at' => now(), 'copyeditor_notes' => 'Catatan rahasia sunting.']);

    $this->actingAs($this->eic)
        ->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
        ->assertSee('hasil-sunting.docx')->assertSee('Catatan rahasia sunting.');

    $this->actingAs($this->sectionEd)
        ->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertSee('hasil-sunting.docx');

    $this->actingAs($this->eic)->get(route('journal.editorial.copyediting.files.download', [$this->journal, $this->submission, $file]))->assertOk();
    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.files.download', [$this->journal, $this->submission, $file]))->assertOk();
    $this->actingAs(userWithRole(RoleSlug::Eic, Journal::factory()->create()))
        ->get(route('journal.editorial.copyediting.files.download', [$this->journal, $this->submission, $file]))->assertForbidden();
});

it('hanya menyajikan berkas tahap copyedit lewat unduhan editorial', function () {
    $manuscript = copyeditStoredFile($this->submission, ['file_stage' => 'submission', 'file_type' => 'manuscript']);

    $this->actingAs($this->eic)
        ->get(route('journal.editorial.copyediting.files.download', [$this->journal, $this->submission, $manuscript]))
        ->assertNotFound();
});

it('menyamakan kartu di atas tab Copyediting dengan daftar tugas, dan Selesai kini menjadi tab', function () {
    $mk = fn (string $state, ?int $dueDays) => Copyediting::factory()->{$state}()->create([
        'submission_id' => Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InCopyediting])->id,
        'copyeditor_id' => $this->copyEditor->id,
        'due_date'      => $dueDays === null ? null : now()->addDays($dueDays),
    ]);
    $mk('inProgress', -2);
    $mk('inProgress', 5);
    $mk('completed', -9);
    // tugas milik Copy Editor lain dan jurnal lain tidak ikut terhitung
    Copyediting::factory()->create(['submission_id' => Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InCopyediting])->id]);

    $response = $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', $this->journal))->assertOk();
    $stats    = collect($response->viewData('stats'))->keyBy('label');

    expect($stats)->not->toHaveKey('Selesai');

    foreach (['Ditugaskan' => 'assigned', 'Dikerjakan' => 'in_progress', 'Terlambat' => 'terlambat'] as $label => $filter) {
        expect($stats[$label]['href'])->toBe(route('journal.copyediting.index', [$this->journal, 'filter' => $filter]));

        $list = $this->actingAs($this->copyEditor)->get($stats[$label]['href'])->assertOk()->viewData('tasks');
        expect($list->total())->toBe($stats[$label]['value'], "kartu {$label}");
    }

    expect($stats['Ditugaskan']['value'])->toBe(1)
        ->and($stats['Dikerjakan']['value'])->toBe(2)
        ->and($stats['Terlambat']['value'])->toBe(1);

    $completed = $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', [$this->journal, 'filter' => 'completed']))->assertOk()->viewData('tasks');
    expect($completed->total())->toBe(1);
});

it('menampilkan tugas yang berjalan secara bawaan dan menyembunyikan yang selesai', function () {
    $done = Copyediting::factory()->completed()->create([
        'submission_id' => Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InProduction])->id,
        'copyeditor_id' => $this->copyEditor->id,
    ]);

    $ids = $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', $this->journal))->assertOk()->viewData('tasks')->pluck('id')->all();

    expect($ids)->toContain($this->copyediting->id)->not->toContain($done->id);
});

it('mencari tugas berdasarkan judul', function () {
    $this->submission->update(['title' => 'Analisis Kolam Retensi Banjir']);

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', [$this->journal, 'q' => 'Kolam Retensi']))
        ->assertSee('Analisis Kolam Retensi Banjir');

    expect($this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', [$this->journal, 'q' => 'tidak-ada-judul-ini']))->viewData('tasks')->total())->toBe(0);
});

it('menolak area Copy Editor bagi peran lain', function () {
    $this->actingAs($this->eic)->get(route('journal.copyediting.index', $this->journal))->assertForbidden();
});

it('menautkan notifikasi penugasan langsung ke halaman tugas dan notifikasi kirim ke detail naskah author', function () {
    UserNotification::create(['user_id' => $this->copyEditor->id, 'submission_id' => $this->submission->id, 'type' => 'copyedit_assigned', 'title' => 'Anda ditugaskan sebagai Copy Editor', 'message' => 'x']);
    expect(notificationDestinations($this->copyEditor))->toContain(route('journal.copyediting.show', [$this->journal, $this->submission]));

    UserNotification::create(['user_id' => $this->submission->author_id, 'submission_id' => $this->submission->id, 'type' => 'copyedit_sent', 'title' => 'Hasil copyediting siap diperiksa', 'message' => 'x']);
    expect(notificationDestinations($this->submission->author))->toContain(route('submissions.show', $this->submission));
});

it('menyalakan menu Penugasan atau Selesai di sidebar dan menandai tab yang sama sesuai halaman', function () {
    $nav = fn (string $url) => collect($this->actingAs($this->copyEditor)->get($url)->viewData('navItems'))->where('active', true)->pluck('label')->all();

    $items = collect($this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', $this->journal))->viewData('navItems'));

    expect($items->pluck('label')->all())->toBe(['Penugasan', 'Selesai', 'Pengaturan'])
        ->and($nav(route('journal.copyediting.index', $this->journal)))->toBe(['Penugasan'])
        ->and($nav(route('journal.copyediting.index', [$this->journal, 'filter' => 'terlambat'])))->toBe(['Penugasan'])
        ->and($nav(route('journal.copyediting.index', [$this->journal, 'filter' => 'completed'])))->toBe(['Selesai'])
        ->and($nav(route('journal.copyediting.show', [$this->journal, $this->submission])))->toBe(['Penugasan']);

    $tasksTab = route('journal.copyediting.index', $this->journal);
    $doneTab  = route('journal.copyediting.index', [$this->journal, 'filter' => 'completed']);

    $activeTab = function (string $url): string {
        $tabNav = Str::between($this->actingAs($this->copyEditor)->get($url)->assertOk()->getContent(), 'aria-label="Copyediting">', '</nav>');

        preg_match('/<a href="([^"]*)"[^>]*aria-current="page"[^>]*>\s*([^<]+?)\s*</', $tabNav, $match);

        return ($match[1] ?? '').' '.($match[2] ?? '');
    };

    expect($activeTab($tasksTab))->toBe($tasksTab.' Penugasan')
        ->and($activeTab($doneTab))->toBe($doneTab.' Selesai');
});

it('menyembunyikan dropdown dan chip filter di tab Selesai, dengan pencarian tetap di tab itu', function () {
    $doneTab = route('journal.copyediting.index', [$this->journal, 'filter' => 'completed']);

    $this->actingAs($this->copyEditor)->get($doneTab)->assertOk()
        ->assertDontSee('aria-label="Filter"', false)
        ->assertDontSee('Filter: Selesai')
        ->assertSee('<input type="hidden" name="filter" value="completed">', false)
        ->assertSee('Belum ada tugas selesai');

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', [$this->journal, 'filter' => 'completed', 'q' => 'tidak-ada']))->assertOk()
        ->assertSee('Cari: tidak-ada')
        ->assertSee('href="'.$doneTab.'"', false);
});

it('tidak menawarkan Selesai di dropdown filter tab Penugasan', function () {
    $html = $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', $this->journal))->assertOk()->getContent();

    expect(Str::between($html, 'aria-label="Filter"', '</select>'))->toContain('Dikerjakan')->not->toContain('Selesai');
});

it('mengarahkan /dashboard Copy Editor ke Penugasan dan tidak menampilkan menu Dasbor', function () {
    $this->actingAs($this->copyEditor)->get(route('dashboard'))->assertRedirect(route('journal.copyediting.index', $this->journal));

    $this->actingAs($this->copyEditor)->get(route('journal.copyediting.index', $this->journal))
        ->assertOk()
        ->assertDontSee('href="'.route('dashboard').'"', false);
});
