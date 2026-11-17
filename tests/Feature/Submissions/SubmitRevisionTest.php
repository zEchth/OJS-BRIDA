<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\UserNotification;
use App\Services\RevisionBlockedException;
use App\Services\RevisionManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::RevisionRequired,
        'current_stage'     => 'revision',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->author   = $this->submission->author;
    $this->original = SubmissionFile::factory()->create(['submission_id' => $this->submission->id]);

    $round    = ReviewRound::factory()->closed()->create(['submission_id' => $this->submission->id]);
    $decision = EditorialDecision::factory()->create([
        'submission_id'  => $this->submission->id, 'review_round_id' => $round->id,
        'decision_stage' => 'review', 'decision' => 'minor_revision',
    ]);
    $this->revision = SubmissionRevision::factory()->create([
        'submission_id' => $this->submission->id, 'editorial_decision_id' => $decision->id,
    ]);
});

function uploadRevisionFile(object $test, string $kind, ?UploadedFile $file = null, $as = null)
{
    return test()->actingAs($as ?? $test->author)->post(
        route('revision.files.store', [$test->submission, $kind]),
        ['file' => $file ?? UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf')]
    );
}

function submitRevision(object $test, array $data = [], $as = null)
{
    return test()->actingAs($as ?? $test->author)->post(route('revision.submit', $test->submission), $data + ['author_response' => 'Semua masukan reviewer sudah kami tindaklanjuti.']);
}

describe('menyiapkan draft revisi', function () {
    it('menampilkan form revisi dengan tenggat bagi author', function () {
        $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertSee('Kirim revisi')
            ->assertSee('Revisi ke-1')
            ->assertSee('Naskah revisi (wajib)');
    });

    it('menyimpan naskah revisi di tahap revision, terkait revisi, dan terlihat reviewer', function () {
        uploadRevisionFile($this, 'manuscript')->assertRedirect()->assertSessionHasNoErrors();

        $file = SubmissionFile::where('revision_id', $this->revision->id)->sole();
        expect($file->file_stage)->toBe('revision')
            ->and($file->file_type)->toBe('manuscript')
            ->and($file->visible_to_reviewer)->toBeTrue()
            ->and($file->uploaded_by)->toBe($this->author->id)
            ->and($file->file_name)->toBe('revisi.pdf');
        Storage::disk('s3')->assertExists($file->storage_path);
        expect($this->original->fresh()->file_stage)->toBe('submission');
    });

    it('mengganti naskah revisi tanpa baris ganda dan menghapus objek lama', function () {
        uploadRevisionFile($this, 'manuscript');
        $old     = SubmissionFile::where('revision_id', $this->revision->id)->sole();
        $oldPath = $old->storage_path;

        uploadRevisionFile($this, 'manuscript', UploadedFile::fake()->create('revisi-baru.pdf', 100, 'application/pdf'));

        $current = SubmissionFile::where('revision_id', $this->revision->id)->sole();
        expect($current->id)->toBe($old->id)->and($current->file_name)->toBe('revisi-baru.pdf')->and($current->storage_path)->not->toBe($oldPath);
        Storage::disk('s3')->assertMissing($oldPath);
        Storage::disk('s3')->assertExists($current->storage_path);
    });

    it('menyimpan naskah dengan tanda perubahan: satu per revisi, terlihat reviewer, bisa diganti dan dihapus', function () {
        uploadRevisionFile($this, 'tracked_changes', UploadedFile::fake()->create('tracked.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'))->assertSessionHasNoErrors();

        $file = SubmissionFile::where('revision_id', $this->revision->id)->sole();
        expect($file->file_type)->toBe('tracked_changes')->and($file->visible_to_reviewer)->toBeTrue()
            ->and($file->revisionLabel())->toBe('Naskah dengan tanda perubahan');

        uploadRevisionFile($this, 'tracked_changes', UploadedFile::fake()->create('tracked-2.pdf', 100, 'application/pdf'))->assertSessionHasNoErrors();
        $same = SubmissionFile::where('revision_id', $this->revision->id)->sole();
        expect($same->id)->toBe($file->id)->and($same->file_name)->toBe('tracked-2.pdf');

        $this->actingAs($this->author)->delete(route('revision.files.destroy', [$this->submission, $same]))->assertSessionHasNoErrors();
        expect(SubmissionFile::where('revision_id', $this->revision->id)->count())->toBe(0);
    });

    it('menolak format tracked changes yang bukan dokumen naskah', function () {
        uploadRevisionFile($this, 'tracked_changes', UploadedFile::fake()->create('data.csv', 10, 'text/csv'))->assertSessionHasErrors('file');
    });

    it('menambah dan menghapus berkas pendukung, tersembunyi dari reviewer', function () {
        uploadRevisionFile($this, 'supplementary', UploadedFile::fake()->create('data.csv', 10, 'text/csv'))->assertSessionHasNoErrors();

        $file = SubmissionFile::where('revision_id', $this->revision->id)->sole();
        expect($file->file_type)->toBe('supplementary')->and($file->visible_to_reviewer)->toBeFalse();

        $this->actingAs($this->author)->delete(route('revision.files.destroy', [$this->submission, $file]))->assertRedirect()->assertSessionHasNoErrors();

        expect(SubmissionFile::where('revision_id', $this->revision->id)->count())->toBe(0);
        Storage::disk('s3')->assertMissing($file->storage_path);
    });

    it('membatasi jumlah berkas pendukung', function () {
        foreach (range(1, SubmissionFile::SUPPLEMENTARY_MAX_COUNT) as $i) {
            uploadRevisionFile($this, 'supplementary', UploadedFile::fake()->create("data{$i}.csv", 10, 'text/csv'))->assertSessionHasNoErrors();
        }

        uploadRevisionFile($this, 'supplementary', UploadedFile::fake()->create('lebih.csv', 10, 'text/csv'))->assertSessionHasErrors();

        expect(SubmissionFile::where('revision_id', $this->revision->id)->count())->toBe(SubmissionFile::SUPPLEMENTARY_MAX_COUNT);
    });

    it('menolak format dan ukuran yang tidak sesuai tanpa meninggalkan berkas', function (string $kind, UploadedFile $file) {
        uploadRevisionFile($this, $kind, $file)->assertSessionHasErrors('file');

        expect(SubmissionFile::where('revision_id', $this->revision->id)->count())->toBe(0);
    })->with([
        'naskah txt'           => ['manuscript', fn () => UploadedFile::fake()->create('revisi.txt', 10, 'text/plain')],
        'naskah terlalu besar' => ['manuscript', fn () => UploadedFile::fake()->create('besar.pdf', 20481, 'application/pdf')],
        'pendukung exe'        => ['supplementary', fn () => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
        'pendukung svg'        => ['supplementary', fn () => UploadedFile::fake()->create('gambar.svg', 10, 'image/svg+xml')],
    ]);

    it('menampilkan galat unggah hanya di bawah kolom yang dikirim, dengan id kolom yang unik', function () {
        $html = $this->actingAs($this->author)->from(route('submissions.show', $this->submission))->followingRedirects()
            ->post(route('revision.files.store', [$this->submission, 'tracked_changes']), [
                'upload_kind' => 'tracked_changes',
                'file'        => UploadedFile::fake()->create('revisi.txt', 10, 'text/plain'),
            ])
            ->assertOk()
            ->getContent();

        expect(substr_count($html, 'Naskah dengan tanda perubahan harus berformat'))->toBe(1)
            ->and($html)->toContain('id="file-tracked-changes-error"')
            ->and(substr_count($html, 'id="file-zone"'))->toBe(0)
            ->and($html)->toContain('id="file-manuscript-zone"')->toContain('id="file-supplementary-zone"');
    });

    it('menolak menghapus naskah revisi atau berkas milik revisi/naskah lain', function () {
        uploadRevisionFile($this, 'manuscript');
        $manuscript = SubmissionFile::where('revision_id', $this->revision->id)->sole();

        $this->actingAs($this->author)->delete(route('revision.files.destroy', [$this->submission, $manuscript]))->assertSessionHasErrors('file');
        $this->actingAs($this->author)->delete(route('revision.files.destroy', [$this->submission, $this->original]))->assertSessionHasErrors('file');
        expect($manuscript->fresh())->not->toBeNull()->and($this->original->fresh())->not->toBeNull();

        $foreign = SubmissionFile::factory()->create();
        $this->actingAs($this->author)->delete(route('revision.files.destroy', [$this->submission, $foreign]))->assertNotFound();
    });
});

describe('mengirim revisi', function () {
    it('mengirim revisi: status, tahap, log, notifikasi ke SE, dan final', function () {
        uploadRevisionFile($this, 'manuscript');
        uploadRevisionFile($this, 'supplementary', UploadedFile::fake()->create('data.csv', 10, 'text/csv'));

        submitRevision($this)->assertRedirect(route('submissions.show', $this->submission))->assertSessionHasNoErrors();

        $revision = $this->revision->fresh();
        expect($revision->status)->toBe('submitted')
            ->and($revision->author_response)->toBe('Semua masukan reviewer sudah kami tindaklanjuti.')
            ->and($revision->submitted_at)->not->toBeNull();

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::RevisionSubmitted)
            ->and($submission->current_stage)->toBe('revision_check')
            ->and($submission->due_at)->not->toBeNull()
            ->and($submission->id)->toBe($this->submission->id);

        $log = SubmissionLog::where('action', 'revision_uploaded')->sole();
        expect($log->user_id)->toBe($this->author->id)->and($log->from_status)->toBe('revision_required')->and($log->to_status)->toBe('revision_submitted');

        $notification = UserNotification::where('user_id', $this->editor->id)->where('type', 'revision_submitted')->sole();
        expect($notification->submission_id)->toBe($this->submission->id);
    });

    it('tidak mengubah berkas naskah lama', function () {
        Storage::disk('s3')->put($this->original->storage_path, 'naskah lama');
        uploadRevisionFile($this, 'manuscript');
        submitRevision($this);

        expect($this->original->fresh()->file_stage)->toBe('submission')
            ->and($this->original->fresh()->revision_id)->toBeNull();
        Storage::disk('s3')->assertExists($this->original->fresh()->storage_path);
    });

    it('menolak kirim tanpa naskah revisi atau tanpa balasan yang cukup', function (array $data, bool $withFile, string $field) {
        if ($withFile) {
            uploadRevisionFile($this, 'manuscript');
        }

        submitRevision($this, $data)->assertSessionHasErrors($field);

        expect($this->revision->fresh()->status)->toBe('awaiting_author')
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::RevisionRequired);
    })->with([
        'tanpa berkas'   => [[], false, 'file'],
        'balasan kosong' => [['author_response' => ''], true, 'author_response'],
        'balasan pendek' => [['author_response' => 'ok'], true, 'author_response'],
    ]);

    it('tetap boleh mengirim setelah tenggat', function () {
        $this->revision->update(['due_date' => now()->subDays(5)]);
        uploadRevisionFile($this, 'manuscript');

        submitRevision($this)->assertSessionHasNoErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::RevisionSubmitted);
    });

    it('bersifat final: tidak bisa mengirim, mengunggah, atau menghapus lagi', function () {
        uploadRevisionFile($this, 'manuscript');
        uploadRevisionFile($this, 'supplementary', UploadedFile::fake()->create('data.csv', 10, 'text/csv'));
        submitRevision($this);
        $supplementary = SubmissionFile::where('file_type', 'supplementary')->where('revision_id', $this->revision->id)->sole();

        submitRevision($this, ['author_response' => 'Balasan kedua yang seharusnya ditolak.'])->assertForbidden();
        uploadRevisionFile($this, 'manuscript')->assertForbidden();
        uploadRevisionFile($this, 'supplementary')->assertForbidden();
        $this->actingAs($this->author)->delete(route('revision.files.destroy', [$this->submission, $supplementary]))->assertForbidden();

        expect($this->revision->fresh()->author_response)->toBe('Semua masukan reviewer sudah kami tindaklanjuti.')
            ->and(SubmissionLog::where('action', 'revision_uploaded')->count())->toBe(1)
            ->and(UserNotification::where('type', 'revision_submitted')->count())->toBe(1)
            ->and(SubmissionFile::where('revision_id', $this->revision->id)->count())->toBe(2);
    });

    it('menolak kirim kedua walau pemeriksaan kebijakan terlewati (penjaga di transaksi)', function () {
        uploadRevisionFile($this, 'manuscript');
        $manager = app(RevisionManager::class);
        $manager->submit($this->submission, $this->author, 'Balasan pertama yang cukup panjang.');

        expect(fn () => $manager->submit($this->submission, $this->author, 'Balasan kedua yang cukup panjang.'))
            ->toThrow(RevisionBlockedException::class);
        expect(SubmissionLog::where('action', 'revision_uploaded')->count())->toBe(1);
    });

    it('menampilkan revisi terkirim tanpa form di halaman author', function () {
        uploadRevisionFile($this, 'manuscript');
        submitRevision($this);
        $this->flushSession();

        $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertSee('Revisi ke-1')
            ->assertSee('Semua masukan reviewer sudah kami tindaklanjuti.')
            ->assertSee('revisi.pdf')
            ->assertSee('Revisi dikirim')
            ->assertDontSee('Kirim revisi');
    });
});

describe('otorisasi dan status', function () {
    it('menolak selain pemilik naskah', function (string $who) {
        $user = match ($who) {
            'author lain' => userWithRole(RoleSlug::Author, $this->journal),
            'SE'          => $this->editor,
            'EIC'         => userWithRole(RoleSlug::Eic, $this->journal),
            'reviewer'    => userWithRole(RoleSlug::Reviewer, $this->journal),
        };

        uploadRevisionFile($this, 'manuscript', null, $user)->assertForbidden();
        $this->actingAs($user)->post(route('revision.submit', $this->submission), ['author_response' => 'Balasan yang cukup panjang.'])->assertForbidden();

        expect(SubmissionFile::where('revision_id', $this->revision->id)->count())->toBe(0)
            ->and($this->revision->fresh()->status)->toBe('awaiting_author');
    })->with(['author lain', 'SE', 'EIC', 'reviewer']);

    it('mengarahkan tamu ke login', function () {
        $this->post(route('revision.submit', $this->submission), [])->assertRedirect(route('login'));
    });

    it('menolak bila naskah bukan revision_required', function (SubmissionStatus $status) {
        $this->submission->update(['status' => $status]);

        uploadRevisionFile($this, 'manuscript')->assertForbidden();
        submitRevision($this)->assertForbidden();
    })->with([SubmissionStatus::InReview, SubmissionStatus::AwaitingDecision, SubmissionStatus::RevisionSubmitted, SubmissionStatus::InCopyediting, SubmissionStatus::Withdrawn]);

    it('menolak bila tidak ada putaran revisi yang menunggu', function () {
        $this->revision->update(['status' => 'checked']);

        uploadRevisionFile($this, 'manuscript')->assertForbidden();
    });

    it('tidak menampilkan form revisi ke author lain', function () {
        $other = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($other)->get(route('submissions.show', $this->submission))->assertForbidden();
    });
});

describe('menarik naskah saat revisi', function () {
    it('boleh menarik pada revision_required dan revision_submitted, lalu revisi tidak bisa dilanjutkan', function (SubmissionStatus $status) {
        $this->submission->update(['status' => $status]);

        $this->actingAs($this->author)->post(route('submissions.withdraw', $this->submission), ['reason' => 'Memilih jurnal lain.'])
            ->assertRedirect(route('submissions.show', $this->submission));

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Withdrawn)
            ->and($this->submission->fresh()->due_at)->toBeNull();

        $this->submission->update(['status' => SubmissionStatus::Withdrawn]);
        uploadRevisionFile($this, 'manuscript')->assertForbidden();
        submitRevision($this)->assertForbidden();
    })->with([SubmissionStatus::RevisionRequired, SubmissionStatus::RevisionSubmitted]);
});

describe('unduh berkas revisi', function () {
    it('mengunduh berkas revisi milik sendiri, tidak oleh author lain', function () {
        uploadRevisionFile($this, 'manuscript');
        $file = SubmissionFile::where('revision_id', $this->revision->id)->sole();

        $this->actingAs($this->author)->get(route('submissions.files.download', [$this->submission, $file]))->assertOk();
        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->get(route('submissions.files.download', [$this->submission, $file]))->assertForbidden();
    });

    it('tidak membocorkan lampiran review lewat rute unduh berkas naskah', function () {
        $review     = Review::factory()->completed()->create(['review_round_id' => ReviewRound::where('submission_id', $this->submission->id)->value('id')]);
        $attachment = SubmissionFile::factory()->create([
            'submission_id' => $this->submission->id, 'file_stage' => 'review', 'file_type' => 'review_attachment',
            'review_id'     => $review->id, 'visible_to_author' => false,
        ]);
        Storage::disk('s3')->put($attachment->storage_path, 'isi');

        $this->actingAs($this->author)->get(route('submissions.files.download', [$this->submission, $attachment]))->assertNotFound();
    });
});
