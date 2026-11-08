<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRevision;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'review',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
    $this->review = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $this->reviewer->id, 'invited_by' => $this->editor->id]);
});

function attachUrl(object $test, ?Review $review = null): string
{
    return route('journal.review.attachments.store', [$test->journal, $review ?? $test->review]);
}

function attach(object $test, string $name = 'anotasi.pdf', $as = null, ?Review $review = null)
{
    return test()->actingAs($as ?? $test->reviewer)->post(attachUrl($test, $review), ['file' => UploadedFile::fake()->create($name, 100, 'application/pdf')]);
}

function submitReview(object $test): void
{
    test()->actingAs($test->reviewer)->post(route('journal.review.submit', [$test->journal, $test->review]), [
        'recommendation'     => 'minor_revision',
        'comments_to_author' => 'Komentar untuk author yang cukup panjang.',
    ])->assertSessionHasNoErrors();
}

function reviewFiles(object $test): Collection
{
    return SubmissionFile::where('review_id', $test->review->id)->orderBy('id')->get();
}

function snapshotNames(object $test, int $version): array
{
    return collect(ReviewRevision::where('review_id', $test->review->id)->where('version_number', $version)->firstOrFail()->files)->pluck('file_name')->all();
}

describe('sebelum review dikirim (draft)', function () {
    it('menyimpan lampiran ke S3 tanpa versi, log, atau notifikasi', function () {
        attach($this)->assertRedirect(route('journal.review.show', [$this->journal, $this->review]))->assertSessionHasNoErrors();

        $file = reviewFiles($this)->sole();
        expect($file->file_name)->toBe('anotasi.pdf')
            ->and($file->file_stage)->toBe('review')
            ->and($file->file_type)->toBe('review_attachment')
            ->and($file->review_round_id)->toBe($this->round->id)
            ->and($file->submission_id)->toBe($this->submission->id)
            ->and($file->uploaded_by)->toBe($this->reviewer->id)
            ->and($file->visible_to_reviewer)->toBeFalse()
            ->and($file->visible_to_author)->toBeFalse();
        Storage::disk('s3')->assertExists($file->storage_path);

        expect(ReviewRevision::count())->toBe(0)
            ->and(SubmissionLog::where('action', 'review_updated')->count())->toBe(0)
            ->and(UserNotification::where('type', 'review_updated')->count())->toBe(0);

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))->assertSee('anotasi.pdf');
    });

    it('menghapus lampiran draft sungguhan dari tabel dan S3', function () {
        attach($this);
        $file = reviewFiles($this)->sole();

        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, $file]))
            ->assertSessionHasNoErrors();

        expect(SubmissionFile::count())->toBe(0);
        Storage::disk('s3')->assertMissing($file->storage_path);
    });

    it('menyertakan lampiran draft di versi 1 saat review dikirim', function () {
        attach($this, 'satu.pdf');
        attach($this, 'dua.pdf');
        submitReview($this);

        expect(snapshotNames($this, 1))->toBe(['satu.pdf', 'dua.pdf']);
    });

    it('tidak terlihat oleh Section Editor sebelum review dikirim', function () {
        attach($this);
        $file = reviewFiles($this)->sole();

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.reviews.files.download', [$this->journal, $this->submission, $this->review, $file]))
            ->assertNotFound();
    });
});

describe('sesudah review dikirim', function () {
    it('menambah lampiran menambah versi, log, dan notifikasi tanpa mengubah versi lama', function () {
        attach($this, 'awal.pdf');
        submitReview($this);

        attach($this, 'tambahan.pdf')->assertSessionHasNoErrors();

        expect(snapshotNames($this, 1))->toBe(['awal.pdf'])
            ->and(snapshotNames($this, 2))->toBe(['awal.pdf', 'tambahan.pdf'])
            ->and(SubmissionLog::where('action', 'review_updated')->count())->toBe(1)
            ->and(UserNotification::where('user_id', $this->editor->id)->where('type', 'review_updated')->count())->toBe(1)
            ->and($this->review->fresh()->comments_to_author)->toBe('Komentar untuk author yang cukup panjang.');
    });

    it('menghapus lampiran menambah versi tanpa menghapus baris atau objek S3', function () {
        attach($this, 'awal.pdf');
        attach($this, 'tetap.pdf');
        submitReview($this);
        $file = reviewFiles($this)->firstWhere('file_name', 'awal.pdf');

        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, $file]))
            ->assertSessionHasNoErrors();

        expect(snapshotNames($this, 1))->toBe(['awal.pdf', 'tetap.pdf'])
            ->and(snapshotNames($this, 2))->toBe(['tetap.pdf'])
            ->and(SubmissionFile::count())->toBe(2);
        Storage::disk('s3')->assertExists($file->storage_path);
    });

    it('menolak menghapus lampiran terakhir pada review yang sudah dikirim', function () {
        attach($this, 'satu-satunya.pdf');
        submitReview($this);
        $file = reviewFiles($this)->sole();

        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, $file]))
            ->assertSessionHasErrors('review');

        expect($this->review->revisions()->count())->toBe(1);

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSee('Unggah pengganti dahulu');
    });

    it('mengganti lampiran (unggah pengganti lalu hapus yang lama) menghasilkan dua versi dan lampiran lama tetap bisa diunduh dari riwayat', function () {
        attach($this, 'lama.pdf');
        submitReview($this);
        $old = reviewFiles($this)->sole();

        attach($this, 'baru.pdf');
        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, $old]));

        expect(snapshotNames($this, 3))->toBe(['baru.pdf']);

        $this->actingAs($this->reviewer)->get(route('journal.review.attachments.download', [$this->journal, $this->review, $old]))
            ->assertOk()->assertDownload('lama.pdf');
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.reviews.files.download', [$this->journal, $this->submission, $this->review, $old]))
            ->assertOk()->assertDownload('lama.pdf');
    });

    it('menampilkan lampiran terkini kepada Section Editor dan lampiran terhapus hanya di riwayat versi', function () {
        attach($this, 'terkini.pdf');
        attach($this, 'terhapus.pdf');
        submitReview($this);
        $removed = reviewFiles($this)->firstWhere('file_name', 'terhapus.pdf');
        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, $removed]));

        $page = $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]));
        $page->assertSee('terkini.pdf')->assertSee('terhapus.pdf');
        expect(substr_count($page->getContent(), route('journal.editorial.assigned.reviews.files.download', [$this->journal, $this->submission, $this->review, $removed])))->toBe(0);
    });

    it('menolak lampiran yang dihapus dua kali', function () {
        attach($this, 'satu.pdf');
        attach($this, 'dua.pdf');
        submitReview($this);
        $file = reviewFiles($this)->firstWhere('file_name', 'satu.pdf');
        $url  = route('journal.review.attachments.destroy', [$this->journal, $this->review, $file]);

        $this->actingAs($this->reviewer)->delete($url);
        $this->actingAs($this->reviewer)->delete($url)->assertSessionHasErrors('review');

        expect(ReviewRevision::count())->toBe(2);
    });

    it('terkunci saat ronde ditutup atau naskah keluar dari review', function (string $case) {
        attach($this);
        submitReview($this);
        $file = reviewFiles($this)->sole();

        match ($case) {
            'ronde ditutup'  => $this->round->update(['status' => 'closed']),
            'naskah ditarik' => $this->submission->update(['status' => SubmissionStatus::Withdrawn]),
        };

        $this->actingAs($this->reviewer->fresh())->post(attachUrl($this), ['file' => UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf')])->assertForbidden();
        $this->actingAs($this->reviewer->fresh())->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, $file]))->assertForbidden();

        expect(ReviewRevision::count())->toBe(1);
    })->with(['ronde ditutup', 'naskah ditarik']);
});

describe('validasi', function () {
    it('menolak format tidak diizinkan, ukuran berlebih, dan input kosong, sebelum menyimpan apa pun', function () {
        $this->actingAs($this->reviewer)->post(attachUrl($this), ['file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');
        $this->actingAs($this->reviewer)->post(attachUrl($this), ['file' => UploadedFile::fake()->create('besar.pdf', SubmissionFile::SUPPLEMENTARY_MAX_KB + 1, 'application/pdf')])->assertSessionHasErrors('file');
        $this->actingAs($this->reviewer)->post(attachUrl($this), [])->assertSessionHasErrors('file');

        expect(SubmissionFile::count())->toBe(0);
    });

    it('membatasi jumlah lampiran dan menghitung hanya lampiran yang berlaku', function () {
        foreach (range(1, SubmissionFile::REVIEW_ATTACHMENT_MAX_COUNT) as $i) {
            attach($this, "lampiran-{$i}.pdf")->assertSessionHasNoErrors();
        }

        attach($this, 'kelebihan.pdf')->assertSessionHasErrors('file');
        expect(SubmissionFile::count())->toBe(SubmissionFile::REVIEW_ATTACHMENT_MAX_COUNT);

        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, reviewFiles($this)->first()]));
        attach($this, 'pengganti.pdf')->assertSessionHasNoErrors();
    });
});

describe('otorisasi', function () {
    it('menolak unggah dan hapus bila undangan belum diterima, ditolak, atau dibatalkan', function (string $state) {
        $this->review->update(['status' => $state]);

        attach($this)->assertForbidden();
        expect(SubmissionFile::count())->toBe(0);
    })->with(['invited', 'declined', 'cancelled']);

    it('memberi 404 untuk review milik reviewer lain, sebelum validasi', function () {
        $other = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($other)->post(attachUrl($this), [])->assertNotFound();
        expect(SubmissionFile::count())->toBe(0);
    });

    it('menolak peran lain', function (string $case) {
        $user = match ($case) {
            'SE'     => $this->editor,
            'EIC'    => userWithRole(RoleSlug::Eic, $this->journal),
            'author' => $this->submission->author,
        };

        $this->actingAs($user)->post(attachUrl($this), [])->assertForbidden();
    })->with(['SE', 'EIC', 'author']);

    it('tidak membiarkan reviewer menghapus atau mengunduh lampiran review lain', function () {
        $other       = userWithRole(RoleSlug::Reviewer, $this->journal);
        $otherReview = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $other->id]);
        attach($this, 'rahasia.pdf', $other, $otherReview);
        $theirs = SubmissionFile::where('review_id', $otherReview->id)->sole();

        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $this->review, $theirs]))->assertSessionHasErrors('review');
        $this->actingAs($this->reviewer)->get(route('journal.review.attachments.download', [$this->journal, $this->review, $theirs]))->assertNotFound();
        $this->actingAs($this->reviewer)->get(route('journal.review.attachments.download', [$this->journal, $otherReview, $theirs]))->assertNotFound();

        expect(SubmissionFile::count())->toBe(1);
    });

    it('menolak Section Editor lain, author, dan reviewer lain mengunduh lampiran review', function (string $case) {
        attach($this);
        submitReview($this);
        $file = reviewFiles($this)->sole();

        $user = match ($case) {
            'SE lain'      => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'author'       => $this->submission->author,
            'admin jurnal' => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        };

        $this->actingAs($user)->get(route('journal.editorial.assigned.reviews.files.download', [$this->journal, $this->submission, $this->review, $file]))->assertForbidden();
    })->with(['SE lain', 'author', 'admin jurnal']);

    it('mengizinkan SE yang bertugas mengunduh lampiran yang sudah dikirim', function () {
        attach($this, 'terkirim.pdf');
        submitReview($this);
        $file = reviewFiles($this)->sole();

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.reviews.files.download', [$this->journal, $this->submission, $this->review, $file]))
            ->assertOk()->assertDownload('terkirim.pdf');
    });

    it('tidak menampilkan lampiran review di halaman naskah author', function () {
        attach($this, 'rahasia-reviewer.pdf');
        submitReview($this);

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertDontSee('rahasia-reviewer.pdf');
    });
});
