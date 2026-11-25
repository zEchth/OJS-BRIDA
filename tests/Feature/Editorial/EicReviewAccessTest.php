<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\UserNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic      = userWithRole(RoleSlug::Eic, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'review',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
});

function eicShowUrl(object $test): string
{
    return route('journal.editorial.submissions.show', [$test->journal, $test->submission]);
}

function assignedShowUrl(object $test): string
{
    return route('journal.editorial.assigned.show', [$test->journal, $test->submission]);
}

/** Review yang diterima lalu dikirim lewat alur HTTP sungguhan, dengan satu lampiran. */
function sentReview(object $test, $reviewer = null, string $attachment = 'anotasi.pdf'): Review
{
    $reviewer ??= $test->reviewer;
    $review = Review::factory()->accepted()->create(['review_round_id' => $test->round->id, 'reviewer_id' => $reviewer->id, 'invited_by' => $test->editor->id]);

    test()->actingAs($reviewer)->post(route('journal.review.attachments.store', [$test->journal, $review]), ['file' => UploadedFile::fake()->create($attachment, 50, 'application/pdf')]);
    test()->actingAs($reviewer)->post(route('journal.review.submit', [$test->journal, $review]), [
        'recommendation'     => 'major_revision',
        'comments_to_author' => 'Komentar untuk author versi pertama.',
        'comments_to_editor' => 'Catatan rahasia versi pertama.',
    ])->assertSessionHasNoErrors();

    return $review->fresh();
}

describe('EIC membaca review', function () {
    it('menampilkan reviewer, rekomendasi, kedua komentar, dan lampiran secara baca-saja', function () {
        sentReview($this);

        $this->actingAs($this->eic)->get(eicShowUrl($this))
            ->assertOk()
            ->assertSee($this->reviewer->name)
            ->assertSee('Revisi mayor')
            ->assertSee('Komentar untuk author versi pertama.')
            ->assertSee('Catatan rahasia versi pertama.')
            ->assertSee('anotasi.pdf')
            ->assertDontSee('Cari reviewer')
            ->assertDontSee('Batalkan');
    });

    it('memisahkan ruang diskusi per ronde dan menampilkan waktu dalam WITA', function () {
        $review = sentReview($this);
        $review->forceFill(['submitted_at' => '2026-11-07 16:30:00'])->save();

        $this->actingAs($this->eic)->get(eicShowUrl($this))
            ->assertOk()
            ->assertSee('Proses review')
            ->assertSee('Ruang diskusi')
            ->assertSee('Ronde 1')
            ->assertSee('Rahasia: hanya untuk editor')
            ->assertSee('8 Nov 2026 00.30 WITA');
    });

    it('menampilkan riwayat versi review kepada EIC', function () {
        $review = sentReview($this);
        $this->actingAs($this->reviewer)->put(route('journal.review.update', [$this->journal, $review]), [
            'recommendation' => 'reject', 'comments_to_author' => 'Komentar untuk author versi kedua.', 'comments_to_editor' => 'Catatan rahasia versi kedua.',
        ]);

        $this->actingAs($this->eic)->get(eicShowUrl($this))
            ->assertSee('Riwayat versi (2)')
            ->assertSee('Komentar untuk author versi pertama.')
            ->assertSee('Catatan rahasia versi kedua.');

        expect(UserNotification::where('user_id', $this->eic->id)->where('type', 'review_updated')->count())->toBe(0);
    });

    it('tidak menampilkan panel reviewer bila belum ada reviewer dan tidak ada tombol undang', function () {
        $this->round->delete();

        $this->actingAs($this->eic)->get(eicShowUrl($this))->assertOk()->assertDontSee('Daftar reviewer');
    });

    it('menampilkan undangan yang belum dikirim tanpa isi review', function () {
        Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $this->reviewer->id, 'comments_to_author' => 'Draft tersembunyi di kolom.']);

        $this->actingAs($this->eic)->get(eicShowUrl($this))->assertSee($this->reviewer->name)->assertSee('Diterima')->assertDontSee('Draft tersembunyi di kolom.');
    });

    it('mengizinkan EIC mengunduh lampiran yang sudah dikirim, termasuk yang sudah dihapus dari versi terbaru', function () {
        $review = sentReview($this, null, 'terkirim.pdf');
        $file   = SubmissionFile::where('review_id', $review->id)->sole();
        $this->actingAs($this->reviewer)->delete(route('journal.review.attachments.destroy', [$this->journal, $review, $file]));

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.reviews.files.download', [$this->journal, $this->submission, $review, $file]))
            ->assertOk()->assertDownload('terkirim.pdf');
    });

    it('tidak mengizinkan unduh lampiran draft atau lampiran review lain', function () {
        $draft = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $this->reviewer->id]);
        $this->actingAs($this->reviewer)->post(route('journal.review.attachments.store', [$this->journal, $draft]), ['file' => UploadedFile::fake()->create('draft.pdf', 10, 'application/pdf')]);
        $draftFile = SubmissionFile::where('review_id', $draft->id)->sole();

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.reviews.files.download', [$this->journal, $this->submission, $draft, $draftFile]))->assertNotFound();

        $sent = sentReview($this, userWithRole(RoleSlug::Reviewer, $this->journal));
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.reviews.files.download', [$this->journal, $this->submission, $draft, SubmissionFile::where('review_id', $sent->id)->sole()]))->assertNotFound();
    });

    it('menolak peran lain dan EIC jurnal lain mengakses review', function (string $case) {
        $review = sentReview($this);
        $file   = SubmissionFile::where('review_id', $review->id)->sole();

        $user = match ($case) {
            'author'          => $this->submission->author,
            'admin jurnal'    => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'admin sistem'    => userWithRole(RoleSlug::SystemAdmin),
            'reviewer lain'   => userWithRole(RoleSlug::Reviewer, $this->journal),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic),
            'EIC nonaktif'    => userWithRole(RoleSlug::Eic, $this->journal, 'inactive'),
        };

        $this->actingAs($user)->get(eicShowUrl($this))->assertForbidden();
        $this->actingAs($user)->get(route('journal.editorial.submissions.reviews.files.download', [$this->journal, $this->submission, $review, $file]))->assertForbidden();
    })->with(['author', 'admin jurnal', 'admin sistem', 'reviewer lain', 'EIC jurnal lain', 'EIC nonaktif']);

    it('memberi 404 untuk review naskah lain lewat URL naskah ini', function () {
        $otherSubmission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InReview]);
        $foreign         = Review::factory()->completed()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $otherSubmission->id])->id]);
        $file            = SubmissionFile::factory()->create(['submission_id' => $otherSubmission->id, 'review_id' => $foreign->id, 'file_stage' => 'review', 'file_type' => 'review_attachment']);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.reviews.files.download', [$this->journal, $this->submission, $foreign, $file]))->assertNotFound();
    });
});

describe('penanda Siap dievaluasi', function () {
    it('muncul bila semua undangan aktif selesai dan tidak mengubah status atau tahap', function () {
        sentReview($this);
        sentReview($this, userWithRole(RoleSlug::Reviewer, $this->journal));

        expect($this->submission->fresh()->isReadyForEvaluation())->toBeTrue();

        foreach ([eicShowUrl($this), assignedShowUrl($this)] as $url) {
            $this->actingAs($url === eicShowUrl($this) ? $this->eic : $this->editor)->get($url)->assertSee('Siap dievaluasi');
        }

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))->assertSee('Siap dievaluasi');

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::InReview)->and($submission->current_stage)->toBe('review');
    });

    it('tidak muncul bila belum ada review selesai', function (string $case) {
        match ($case) {
            'tanpa reviewer'   => null,
            'hanya diundang'   => Review::factory()->create(['review_round_id' => $this->round->id]),
            'hanya diterima'   => Review::factory()->accepted()->create(['review_round_id' => $this->round->id]),
            'hanya ditolak'    => Review::factory()->declined()->create(['review_round_id' => $this->round->id]),
            'hanya dibatalkan' => Review::factory()->cancelled()->create(['review_round_id' => $this->round->id]),
        };

        expect($this->submission->fresh()->isReadyForEvaluation())->toBeFalse();
        $this->actingAs($this->editor)->get(assignedShowUrl($this))->assertDontSee('Siap dievaluasi');
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))->assertDontSee('Siap dievaluasi');
    })->with(['tanpa reviewer', 'hanya diundang', 'hanya diterima', 'hanya ditolak', 'hanya dibatalkan']);

    it('tidak muncul bila masih ada review diterima yang belum dikirim di samping review selesai', function (string $running) {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        Review::factory()->{$running}()->create(['review_round_id' => $this->round->id]);

        expect($this->submission->fresh()->isReadyForEvaluation())->toBeFalse();
    })->with(['accepted']);

    it('tidak muncul bila masih ada undangan yang menunggu jawaban', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        Review::factory()->create(['review_round_id' => $this->round->id]);

        expect($this->submission->fresh()->isReadyForEvaluation())->toBeFalse();
    });

    it('mengabaikan undangan yang ditolak atau dibatalkan di samping review selesai', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        Review::factory()->declined()->create(['review_round_id' => $this->round->id]);
        Review::factory()->cancelled()->create(['review_round_id' => $this->round->id]);

        expect($this->submission->fresh()->isReadyForEvaluation())->toBeTrue();
    });

    it('tidak muncul bila ronde ditutup atau naskah tidak dalam review', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);

        $this->round->update(['status' => 'closed']);
        expect($this->submission->fresh()->isReadyForEvaluation())->toBeFalse();

        $this->round->update(['status' => 'open']);
        $this->submission->update(['status' => SubmissionStatus::Withdrawn]);
        expect($this->submission->fresh()->isReadyForEvaluation())->toBeFalse();
    });

    it('hilang lagi saat reviewer diundang ulang atau ditambah', function () {
        sentReview($this);
        expect($this->submission->fresh()->isReadyForEvaluation())->toBeTrue();

        $extra = userWithRole(RoleSlug::Reviewer, $this->journal);
        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.reviewers.invite', [$this->journal, $this->submission]), ['reviewer_id' => $extra->id]);

        expect($this->submission->fresh()->isReadyForEvaluation())->toBeFalse();
    });
});

describe('EIC yang juga penulis naskah (temuan audit F04)', function () {
    it('membuka naskahnya di sisi editorial tanpa identitas reviewer, komentar rahasia, atau lampiran review', function (string $link) {
        $authorEic = userWithRole(RoleSlug::Eic, $this->journal);
        $link === 'pengirim'
            ? $this->submission->update(['author_id' => $authorEic->id])
            : $this->submission->contributors()->create(['author_name' => $authorEic->name, 'email' => $authorEic->email, 'user_id' => $authorEic->id, 'author_order' => 2, 'is_corresponding' => false]);

        $review = sentReview($this, null, 'anotasi-rahasia.pdf');
        $review->update(['comments_to_editor' => 'KOMENTAR-RAHASIA-EDITOR']);
        $file = SubmissionFile::where('review_id', $review->id)->sole();

        $this->actingAs($authorEic)->get(eicShowUrl($this))
            ->assertOk()
            ->assertSee('Anda adalah penulis naskah ini')
            ->assertDontSee($this->reviewer->name)
            ->assertDontSee($this->reviewer->email)
            ->assertDontSee('KOMENTAR-RAHASIA-EDITOR')
            ->assertDontSee('anotasi-rahasia.pdf');

        $this->actingAs($authorEic)->get(route('journal.editorial.submissions.reviews.files.download', [$this->journal, $this->submission, $review, $file]))
            ->assertForbidden();

        // EIC lain tetap melihat semuanya
        $this->actingAs($this->eic)->get(eicShowUrl($this))->assertSee($this->reviewer->name)->assertSee('KOMENTAR-RAHASIA-EDITOR');
    })->with(['pengirim', 'co-author tertaut']);

    it('tidak menampilkan naskahnya sendiri di antrean Menunggu Keputusan', function () {
        $authorEic = userWithRole(RoleSlug::Eic, $this->journal);
        $this->submission->update(['author_id' => $authorEic->id, 'status' => SubmissionStatus::AwaitingDecision, 'title' => 'Naskah Milik EIC Sendiri']);

        $this->actingAs($authorEic)->get(route('journal.editorial.decisions', $this->journal))
            ->assertOk()->assertDontSee('Naskah Milik EIC Sendiri');
        $this->actingAs($this->eic)->get(route('journal.editorial.decisions', $this->journal))
            ->assertOk()->assertSee('Naskah Milik EIC Sendiri');
    });
});
