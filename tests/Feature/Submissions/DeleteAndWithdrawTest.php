<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
});

function ownSubmission(object $test, SubmissionStatus $status = SubmissionStatus::Draft): Submission
{
    $factory = Submission::factory()->state(['journal_id' => $test->journal->id, 'author_id' => $test->author->id, 'status' => $status]);

    if ($status !== SubmissionStatus::Draft) {
        $factory = $factory->submitted()->state(['status' => $status]);
    }

    return $factory->create();
}

/** Baris berkas + objek nyata di disk palsu. */
function fileFor(Submission $submission, string $type = SubmissionFile::TYPE_MANUSCRIPT): SubmissionFile
{
    $path = "journals/{$submission->journal_id}/submissions/{$submission->id}/".fake()->uuid().'.pdf';
    Storage::disk('s3')->put($path, 'isi');

    return SubmissionFile::factory()->for($submission)->create(['uploaded_by' => $submission->author_id, 'file_type' => $type, 'storage_path' => $path]);
}

describe('hapus draft', function () {
    it('menghapus baris, penulis, berkas, log, dan semua objek S3-nya', function () {
        $draft = ownSubmission($this);
        $files = [fileFor($draft), fileFor($draft, SubmissionFile::TYPE_SUPPLEMENTARY)];
        SubmissionAuthor::factory()->for($draft)->create();
        SubmissionLog::factory()->for($draft)->create();

        $this->actingAs($this->author)
            ->delete(route('submissions.destroy', $draft))
            ->assertRedirect(route('submissions.index'))
            ->assertSessionHas('status', 'Draft dihapus.');

        expect(Submission::count())->toBe(0)
            ->and(SubmissionFile::count())->toBe(0)
            ->and(SubmissionAuthor::count())->toBe(0)
            ->and(SubmissionLog::count())->toBe(0);

        foreach ($files as $file) {
            Storage::disk('s3')->assertMissing($file->storage_path);
        }
    });

    it('tidak menyentuh berkas naskah lain', function () {
        $draft = ownSubmission($this);
        fileFor($draft);
        $other     = ownSubmission($this);
        $otherFile = fileFor($other);

        $this->actingAs($this->author)->delete(route('submissions.destroy', $draft));

        expect(Submission::whereKey($other->id)->exists())->toBeTrue();
        Storage::disk('s3')->assertExists($otherFile->storage_path);
    });

    it('menolak menghapus naskah yang sudah dikirim, lengkap dengan berkasnya', function (SubmissionStatus $status) {
        $submission = ownSubmission($this, $status);
        $file       = fileFor($submission);

        $this->actingAs($this->author)->delete(route('submissions.destroy', $submission))->assertForbidden();

        expect(Submission::whereKey($submission->id)->exists())->toBeTrue();
        Storage::disk('s3')->assertExists($file->storage_path);
    })->with([SubmissionStatus::Submitted, SubmissionStatus::InReview, SubmissionStatus::Withdrawn, SubmissionStatus::Published]);

    it('menolak pengguna lain', function () {
        $draft = ownSubmission($this);

        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->delete(route('submissions.destroy', $draft))->assertForbidden();
        expect(Submission::whereKey($draft->id)->exists())->toBeTrue();
    });
});

describe('tarik naskah', function () {
    it('menarik pada setiap status yang mengizinkan, mengosongkan tahap dan tenggat, serta mencatat log', function (SubmissionStatus $status) {
        $submission = ownSubmission($this, $status);
        $submission->update(['current_stage' => 'review', 'due_at' => now()->addDays(5)]);
        $file = fileFor($submission);

        $this->actingAs($this->author)
            ->post(route('submissions.withdraw', $submission), ['reason' => 'Ingin memperbaiki data.'])
            ->assertRedirect(route('submissions.show', $submission));

        $fresh = $submission->fresh();
        expect($fresh->status)->toBe(SubmissionStatus::Withdrawn)
            ->and($fresh->current_stage)->toBeNull()
            ->and($fresh->due_at)->toBeNull();

        $log = SubmissionLog::sole();
        expect($log->action)->toBe('withdrawn')
            ->and($log->user_id)->toBe($this->author->id)
            ->and($log->from_status)->toBe($status->value)
            ->and($log->to_status)->toBe('withdrawn')
            ->and($log->description)->toBe('Ingin memperbaiki data.');

        // Berkas tetap ada: naskah ditarik, bukan dihapus
        Storage::disk('s3')->assertExists($file->storage_path);
    })->with([
        SubmissionStatus::Submitted, SubmissionStatus::InReview, SubmissionStatus::AwaitingDecision,
        SubmissionStatus::RevisionRequired, SubmissionStatus::RevisionSubmitted,
    ]);

    it('menjadikan alasan opsional', function () {
        $submission = ownSubmission($this, SubmissionStatus::Submitted);

        $this->actingAs($this->author)->post(route('submissions.withdraw', $submission))->assertSessionHasNoErrors();

        expect(SubmissionLog::sole()->description)->toBeNull();
    });

    it('menolak alasan lebih dari 1000 karakter tanpa mengubah naskah', function () {
        $submission = ownSubmission($this, SubmissionStatus::Submitted);

        $this->actingAs($this->author)
            ->post(route('submissions.withdraw', $submission), ['reason' => str_repeat('x', 1001)])
            ->assertSessionHasErrors('reason');

        expect($submission->fresh()->status)->toBe(SubmissionStatus::Submitted)->and(SubmissionLog::count())->toBe(0);
    });

    it('menolak menarik naskah yang sudah diterima atau berstatus akhir', function (SubmissionStatus $status) {
        $submission = ownSubmission($this, $status);

        $this->actingAs($this->author)->post(route('submissions.withdraw', $submission))->assertForbidden();

        expect($submission->fresh()->status)->toBe($status)->and(SubmissionLog::count())->toBe(0);
    })->with([
        SubmissionStatus::InCopyediting, SubmissionStatus::InProduction, SubmissionStatus::Scheduled,
        SubmissionStatus::Published, SubmissionStatus::Rejected, SubmissionStatus::DeskRejected,
    ]);

    it('menolak menarik draft (draft dihapus, bukan ditarik)', function () {
        $draft = ownSubmission($this);

        $this->actingAs($this->author)->post(route('submissions.withdraw', $draft))->assertForbidden();

        expect($draft->fresh()->status)->toBe(SubmissionStatus::Draft);
    });

    it('tidak membuat log kedua bila ditarik dua kali', function () {
        $submission = ownSubmission($this, SubmissionStatus::Submitted);

        $this->actingAs($this->author)->post(route('submissions.withdraw', $submission), ['reason' => 'Pertama']);
        $this->actingAs($this->author)
            ->post(route('submissions.withdraw', $submission), ['reason' => 'Kedua'])
            ->assertRedirect(route('submissions.show', $submission));

        expect(SubmissionLog::count())->toBe(1)->and(SubmissionLog::sole()->description)->toBe('Pertama');
    });

    it('menolak pengguna lain walau datanya tidak valid', function () {
        $submission = ownSubmission($this, SubmissionStatus::Submitted);
        $stranger   = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($stranger)->post(route('submissions.withdraw', $submission), ['reason' => str_repeat('x', 1001)])->assertForbidden();
        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $this->journal))->post(route('submissions.withdraw', $submission))->assertForbidden();

        expect($submission->fresh()->status)->toBe(SubmissionStatus::Submitted);
    });

    it('mengarahkan tamu ke login', function () {
        $this->post(route('submissions.withdraw', ownSubmission($this, SubmissionStatus::Submitted)))->assertRedirect(route('login'));
    });
});

describe('tampilan tombol', function () {
    it('menampilkan Hapus draft hanya untuk draft dan Tarik naskah hanya saat diizinkan', function (SubmissionStatus $status, bool $canDelete, bool $canWithdraw) {
        $submission = ownSubmission($this, $status);
        $response   = $this->actingAs($this->author)->get(route('submissions.show', $submission))->assertOk();

        $canDelete ? $response->assertSee('Hapus draft') : $response->assertDontSee('Hapus draft');
        $canWithdraw ? $response->assertSee('Tarik naskah') : $response->assertDontSee('Tarik naskah');
    })->with([
        'draft'       => [SubmissionStatus::Draft, true, false],
        'terkirim'    => [SubmissionStatus::Submitted, false, true],
        'revisi'      => [SubmissionStatus::RevisionRequired, false, true],
        'copyediting' => [SubmissionStatus::InCopyediting, false, false],
        'terbit'      => [SubmissionStatus::Published, false, false],
        'ditarik'     => [SubmissionStatus::Withdrawn, false, false],
    ]);

    it('menampilkan naskah yang ditarik dengan status Ditarik di daftar dan alasan di riwayat', function () {
        $submission = ownSubmission($this, SubmissionStatus::Submitted);
        $this->actingAs($this->author)->post(route('submissions.withdraw', $submission), ['reason' => 'Alasan pribadi saya.']);

        $this->actingAs($this->author)->get(route('submissions.index'))->assertSee('Ditarik');
        $this->actingAs($this->author)->get(route('submissions.show', $submission))
            ->assertSee('Naskah ditarik')
            ->assertSee('Alasan pribadi saya.');
    });
});
