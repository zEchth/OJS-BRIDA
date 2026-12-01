<?php

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Mail\NotificationMail;
use App\Models\EditorialDecision;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\UserNotification;
use App\Support\NotificationLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
    Mail::fake();

    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->section = Section::factory()->for($this->journal)->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->section->editors()->attach($this->editor->id);
    $this->author     = userWithRole(RoleSlug::Author, $this->journal);
    $this->submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'section_id' => $this->section->id, 'author_id' => $this->author->id, 'submitted_at' => now()->subDays(5)]);

    $this->manuscript = fixableFile($this, 'naskah-bernama.pdf', SubmissionFile::TYPE_MANUSCRIPT, true);
    $this->supplement = fixableFile($this, 'surat-bernama.pdf', SubmissionFile::TYPE_SUPPLEMENTARY);
});

function fixableFile(object $test, string $name, string $type, bool $visible = false): SubmissionFile
{
    $file = SubmissionFile::factory()->create([
        'submission_id' => $test->submission->id, 'uploaded_by' => $test->submission->author_id,
        'file_stage'    => SubmissionFile::STAGE_SUBMISSION, 'file_type' => $type, 'file_name' => $name, 'visible_to_reviewer' => $visible,
    ]);
    Storage::disk($file->disk)->put($file->storage_path, 'isi');

    return $file;
}

function returnForFix(object $test, array $data = [], $as = null)
{
    return $test->actingAs($as ?? $test->eic)->post(
        route('journal.editorial.submissions.return-for-fix', [$test->journal, $test->submission]),
        $data + ['fix_comments' => 'Hapus nama penulis di halaman depan.', 'fix_notes' => 'RAHASIA-INTERNAL']
    );
}

function replaceFixManuscript(object $test, $as = null)
{
    return $test->actingAs($as ?? $test->author)->post(route('submissions.fix.manuscript', $test->submission), ['file' => UploadedFile::fake()->create('bersih.pdf', 20, 'application/pdf')]);
}

function resubmitFix(object $test, $as = null)
{
    return $test->actingAs($as ?? $test->author)->post(route('submissions.fix.resubmit', $test->submission));
}

function fixStatus(object $test): SubmissionStatus
{
    return $test->submission->fresh()->status;
}

describe('EIC mengembalikan naskah', function () {
    it('mengubah status tanpa tahap dan tenggat, mencatat keputusan, riwayat, dan memberi tahu author lewat email', function () {
        returnForFix($this)->assertSessionHasNoErrors()->assertRedirect();

        $fresh    = $this->submission->fresh();
        $decision = EditorialDecision::sole();

        expect($fresh->status)->toBe(SubmissionStatus::ReturnedForFix)
            ->and($fresh->current_stage)->toBeNull()
            ->and($fresh->due_at)->toBeNull()
            ->and($decision->decision)->toBe(EditorialDecision::RETURN_FOR_FIX)
            ->and($decision->decision_stage)->toBe('screening')
            ->and($decision->comments_to_author)->toBe('Hapus nama penulis di halaman depan.')
            ->and($decision->internal_notes)->toBe('RAHASIA-INTERNAL')
            ->and(SubmissionLog::where('action', 'returned_for_fix')->sole()->to_status)->toBe('returned_for_fix')
            ->and(Submission::query()->overdue()->count())->toBe(0);

        $notification = UserNotification::sole();
        expect($notification->user_id)->toBe($this->author->id)
            ->and($notification->type)->toBe('submission_returned')
            ->and($notification->message)->not->toContain('RAHASIA')
            ->and(NotificationLink::for($notification, $this->author))->toBe(route('submissions.show', $this->submission));
        Mail::assertQueued(NotificationMail::class, 1);
    });

    it('mewajibkan catatan untuk author dan membuka lagi modalnya', function () {
        returnForFix($this, ['fix_comments' => 'pendek'])->assertSessionHasErrors('fix_comments');

        expect(fixStatus($this))->toBe(SubmissionStatus::Submitted);

        $this->followingRedirects()->from(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->post(route('journal.editorial.submissions.return-for-fix', [$this->journal, $this->submission]), ['fix_comments' => ''])
            ->assertSee('returnOpen: true', false);
    });

    it('hanya untuk EIC jurnal yang bukan penulis naskah', function () {
        returnForFix($this, as: $this->editor)->assertForbidden();
        returnForFix($this, as: $this->author)->assertForbidden();
        returnForFix($this, as: userWithRole(RoleSlug::Eic, Journal::factory()->create()))->assertForbidden();

        grantRole($this->author, RoleSlug::Eic, $this->journal);
        returnForFix($this, as: $this->author)->assertForbidden();

        expect(fixStatus($this))->toBe(SubmissionStatus::Submitted);
    });

    it('memberi pesan sudah diputuskan bila diulang atau naskah sudah diteruskan', function () {
        returnForFix($this);
        returnForFix($this)->assertSessionHasErrors('screening');

        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.send-to-review', [$this->journal, $this->submission]), ['section_editor_id' => $this->editor->id, 'confirm_anonymized' => '1'])
            ->assertSessionHasErrors('screening');

        expect(EditorialDecision::count())->toBe(1)->and(fixStatus($this))->toBe(SubmissionStatus::ReturnedForFix);
    });

    it('selagi menunggu author hanya menawarkan tombol tolak dan memantau naskah di halaman Screening', function () {
        returnForFix($this);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertSee('Menunggu perbaikan author')
            ->assertSee('Riwayat pengembalian')
            ->assertSee('RAHASIA-INTERNAL')
            ->assertSee('name="awaiting_fix"', false)
            ->assertDontSee(route('journal.editorial.submissions.send-to-review', [$this->journal, $this->submission]), false)
            ->assertDontSee(route('journal.editorial.submissions.return-for-fix', [$this->journal, $this->submission]), false);

        $this->get(route('journal.editorial.screening', $this->journal))
            ->assertSee('Menunggu perbaikan author')
            ->assertViewHas('returned', fn ($returned) => $returned->pluck('id')->all() === [$this->submission->id])
            ->assertViewHas('submissions', fn ($submissions) => $submissions->total() === 0);

        $this->get(route('journal.editorial.screening', [$this->journal, 'terlambat' => 1]))->assertViewHas('returned', fn ($returned) => $returned->isEmpty());
    });

    it('dapat menolak naskah yang tidak kunjung diperbaiki, tetapi tidak lewat form lama', function () {
        returnForFix($this);
        $url  = route('journal.editorial.submissions.desk-reject', [$this->journal, $this->submission]);
        $data = ['comments_to_author' => 'Berkas tidak kunjung diperbaiki.'];

        // Form yang dibuka saat naskah masih di antrean screening
        $this->actingAs($this->eic)->post($url, $data)->assertSessionHasErrors('screening');
        expect(fixStatus($this))->toBe(SubmissionStatus::ReturnedForFix);

        $this->post($url, $data + ['awaiting_fix' => '1'])->assertSessionHasNoErrors();

        expect(fixStatus($this))->toBe(SubmissionStatus::DeskRejected)
            ->and(SubmissionLog::where('action', 'desk_rejected')->sole()->from_status)->toBe('returned_for_fix');
    });
});

describe('author memperbaiki', function () {
    beforeEach(function () {
        returnForFix($this);
    });

    it('melihat catatan editor dan panel perbaikan tanpa catatan internal atau nama EIC', function () {
        $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
            ->assertSee('Perbaiki berkas lalu kirim ulang')
            ->assertSee('Hapus nama penulis di halaman depan.')
            ->assertSee('Hapus identitas penulis sebelum mengunggah')
            ->assertSee('Dikembalikan untuk diperbaiki')
            ->assertDontSee('RAHASIA-INTERNAL')
            ->assertDontSee($this->eic->name)
            ->assertViewHas('fix', fn (array $fix) => $fix['changed'] === false);
    });

    it('menampilkan label status baru di Naskah Saya dan di daftar semua naskah EIC', function () {
        $this->actingAs($this->author)->get(route('submissions.index'))->assertOk()->assertSee('Perlu perbaikan berkas');
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.index', [$this->journal, 'status' => 'returned_for_fix']))->assertOk()->assertSee('Perlu perbaikan berkas');
    });

    it('mengganti naskah utama di baris yang sama dan menghapus berkas lama dari penyimpanan', function () {
        $oldPath = $this->manuscript->storage_path;

        replaceFixManuscript($this)->assertSessionHasNoErrors()->assertRedirect(route('submissions.show', $this->submission));

        $fresh = $this->manuscript->fresh();
        expect($fresh->file_name)->toBe('bersih.pdf')
            ->and($fresh->visible_to_reviewer)->toBeTrue()
            ->and($this->submission->files()->count())->toBe(2);
        Storage::disk($fresh->disk)->assertMissing($oldPath);
        Storage::disk($fresh->disk)->assertExists($fresh->storage_path);
    });

    it('menambah dan menghapus berkas pendukung', function () {
        $this->actingAs($this->author)->post(route('submissions.fix.supplementary', $this->submission), ['file' => UploadedFile::fake()->create('data.csv', 5, 'text/csv')])->assertSessionHasNoErrors();
        $this->delete(route('submissions.fix.files.destroy', [$this->submission, $this->supplement]))->assertSessionHasNoErrors();

        expect($this->submission->files()->where('file_type', 'supplementary')->pluck('file_name')->all())->toBe(['data.csv'])
            ->and($this->submission->files()->where('file_name', 'data.csv')->sole()->visible_to_reviewer)->toBeFalse();
        Storage::disk($this->supplement->disk)->assertMissing($this->supplement->storage_path);
    });

    it('tidak bisa menghapus naskah utama atau berkas naskah lain', function () {
        $other   = Submission::factory()->submitted()->create(['author_id' => $this->author->id]);
        $foreign = SubmissionFile::factory()->supplementary()->create(['submission_id' => $other->id]);

        $this->actingAs($this->author)->delete(route('submissions.fix.files.destroy', [$this->submission, $this->manuscript]))->assertSessionHasErrors('fix');
        $this->delete(route('submissions.fix.files.destroy', [$this->submission, $foreign]))->assertNotFound();

        expect(SubmissionFile::whereKey([$this->manuscript->id, $foreign->id])->count())->toBe(2);
    });

    it('menerapkan aturan jenis berkas yang sama dengan wizard', function () {
        $this->actingAs($this->author)->post(route('submissions.fix.manuscript', $this->submission), ['file' => UploadedFile::fake()->create('gambar.png', 5, 'image/png')])->assertSessionHasErrors('file');

        expect($this->manuscript->fresh()->file_name)->toBe('naskah-bernama.pdf');
    });

    it('tidak bisa mengirim ulang sebelum ada perubahan berkas', function () {
        resubmitFix($this)->assertSessionHasErrors('resubmit');

        expect(fixStatus($this))->toBe(SubmissionStatus::ReturnedForFix);
    });

    it('mengirim ulang ke antrean screening dengan tenggat baru dan memberi tahu EIC', function () {
        $sentAt = $this->submission->fresh()->submitted_at;
        replaceFixManuscript($this);

        resubmitFix($this)->assertSessionHasNoErrors();

        $fresh = $this->submission->fresh();
        expect($fresh->status)->toBe(SubmissionStatus::Submitted)
            ->and($fresh->current_stage)->toBe(DeadlineStage::Screening->value)
            ->and($fresh->due_at->isFuture())->toBeTrue()
            ->and($fresh->submitted_at->equalTo($sentAt))->toBeTrue();

        $notification = UserNotification::where('type', 'submission_resubmitted')->sole();
        expect($notification->user_id)->toBe($this->eic->id)
            ->and(NotificationLink::for($notification, $this->eic))->toBe(route('journal.editorial.submissions.show', [$this->journal, $this->submission]));

        $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))->assertSee('Dikirim ulang')->assertViewHas('returned', fn ($returned) => $returned->isEmpty());
        $this->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))->assertSee('Riwayat pengembalian')->assertSee('Teruskan ke review');
    });

    it('menghitung perubahan hanya sejak pengembalian terakhir', function () {
        replaceFixManuscript($this);
        resubmitFix($this);
        returnForFix($this, ['fix_comments' => 'Masih ada nama di footer.']);

        resubmitFix($this)->assertSessionHasErrors('resubmit');

        expect(fixStatus($this))->toBe(SubmissionStatus::ReturnedForFix)->and(EditorialDecision::count())->toBe(2);
    });

    it('menutup semua aksi perbaikan bagi orang lain dan setelah dikirim ulang', function () {
        $stranger = userWithRole(RoleSlug::Author, $this->journal);

        replaceFixManuscript($this, $stranger)->assertForbidden();
        resubmitFix($this, $stranger)->assertForbidden();
        replaceFixManuscript($this, $this->eic)->assertForbidden();

        replaceFixManuscript($this);
        resubmitFix($this);

        replaceFixManuscript($this)->assertForbidden();
        resubmitFix($this)->assertForbidden();
        $this->actingAs($this->author)->delete(route('submissions.fix.files.destroy', [$this->submission, $this->supplement]))->assertForbidden();
        $this->get(route('submissions.show', $this->submission))->assertDontSee('Perbaiki berkas lalu kirim ulang');
    });

    it('masih bisa menarik naskah, dan sesudahnya tidak bisa diperbaiki', function () {
        $this->actingAs($this->author)->post(route('submissions.withdraw', $this->submission))->assertRedirect();

        expect(fixStatus($this))->toBe(SubmissionStatus::Withdrawn);
        replaceFixManuscript($this)->assertForbidden();
    });
});
