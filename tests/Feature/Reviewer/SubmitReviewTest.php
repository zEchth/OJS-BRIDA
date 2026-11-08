<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRevision;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\UserNotification;

beforeEach(function () {
    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'title'             => 'Irigasi Pintar Berbasis IoT',
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'review',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
    $this->review = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $this->reviewer->id, 'invited_by' => $this->editor->id]);
    attachReviewFile($this->review);
});

function submitUrl(object $test, ?Review $review = null): string
{
    return route('journal.review.submit', [$test->journal, $review ?? $test->review]);
}

function reviewPayload(array $overrides = []): array
{
    return $overrides + [
        'recommendation'     => 'minor_revision',
        'comments_to_author' => 'Metode perlu dijelaskan lebih rinci pada bagian sampel.',
        'comments_to_editor' => 'Naskah cukup layak, tetapi data mentah sebaiknya diminta.',
    ];
}

describe('kirim review', function () {
    it('menyimpan review, versi 1, log tanpa isi, dan memberi tahu SE', function () {
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload())
            ->assertRedirect(route('journal.review.show', [$this->journal, $this->review]))->assertSessionHasNoErrors();

        $review = $this->review->fresh();
        expect($review->status)->toBe('completed')
            ->and($review->recommendation)->toBe('minor_revision')
            ->and($review->comments_to_author)->toContain('Metode perlu dijelaskan')
            ->and($review->comments_to_editor)->toContain('data mentah')
            ->and($review->submitted_at)->not->toBeNull();

        $revision = ReviewRevision::where('review_id', $review->id)->sole();
        expect($revision->version_number)->toBe(1)
            ->and($revision->recommendation)->toBe('minor_revision')
            ->and($revision->comments_to_author)->toBe($review->comments_to_author)
            ->and($revision->comments_to_editor)->toBe($review->comments_to_editor)
            ->and($revision->files)->toHaveCount(1);

        $log = SubmissionLog::where('action', 'review_submitted')->sole();
        expect($log->user_id)->toBe($this->reviewer->id)
            ->and(json_encode($log->getAttributes()))->not->toContain('Metode perlu dijelaskan')->not->toContain('data mentah');

        $notification = UserNotification::where('user_id', $this->editor->id)->where('type', 'review_submitted')->sole();
        expect($notification->message)->toContain($this->reviewer->name)->not->toContain('Metode perlu dijelaskan');

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InReview);
    });

    it('menerima komentar untuk editor kosong', function () {
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload(['comments_to_editor' => '']))->assertSessionHasNoErrors();

        expect($this->review->fresh()->comments_to_editor)->toBeNull();
    });

    it('memvalidasi isian', function (array $input, string $field) {
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload($input))->assertSessionHasErrors($field);

        expect($this->review->fresh()->status)->toBe('accepted')->and(ReviewRevision::count())->toBe(0);
    })->with([
        'rekomendasi kosong'      => [['recommendation' => ''], 'recommendation'],
        'rekomendasi tak dikenal' => [['recommendation' => 'maybe'], 'recommendation'],
        'komentar author kosong'  => [['comments_to_author' => ''], 'comments_to_author'],
        'komentar author pendek'  => [['comments_to_author' => 'terlalu'], 'comments_to_author'],
        'komentar author panjang' => [['comments_to_author' => str_repeat('a', 5001)], 'comments_to_author'],
        'komentar editor panjang' => [['comments_to_editor' => str_repeat('a', 5001)], 'comments_to_editor'],
    ]);

    it('menolak kirim ganda tanpa membuat versi atau notifikasi ganda', function () {
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload());
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload(['recommendation' => 'reject']))->assertForbidden();

        expect($this->review->fresh()->recommendation)->toBe('minor_revision')
            ->and(ReviewRevision::count())->toBe(1)
            ->and(UserNotification::where('type', 'review_submitted')->count())->toBe(1);
    });

    it('menolak kirim bila undangan belum diterima, ditolak, atau dibatalkan', function (string $state) {
        $this->review->update(['status' => $state]);

        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload())->assertForbidden();

        expect(ReviewRevision::count())->toBe(0);
    })->with(['invited', 'declined', 'cancelled']);

    it('menolak kirim bila naskah keluar dari review atau ronde ditutup', function () {
        $this->round->update(['status' => 'closed']);
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload())->assertForbidden();

        $this->round->update(['status' => 'open']);
        $this->submission->update(['status' => SubmissionStatus::Withdrawn]);
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload())->assertForbidden();

        expect($this->review->fresh()->status)->toBe('accepted');
    });

    it('memberi 404 untuk review milik reviewer lain', function () {
        $other = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($other)->post(submitUrl($this), reviewPayload())->assertNotFound();

        expect($this->review->fresh()->status)->toBe('accepted');
    });

    it('menolak peran lain, sebelum validasi', function (string $case) {
        $user = match ($case) {
            'SE'     => $this->editor,
            'EIC'    => userWithRole(RoleSlug::Eic, $this->journal),
            'author' => $this->submission->author,
        };

        $this->actingAs($user)->post(submitUrl($this), [])->assertForbidden();
    })->with(['SE', 'EIC', 'author']);
});

describe('lampiran wajib', function () {
    it('menolak kirim review tanpa lampiran, dan tetap menyimpan status diterima', function () {
        $this->review->files()->delete();

        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload())
            ->assertRedirect(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSessionHasErrors('review');

        expect($this->review->fresh()->status)->toBe('accepted')->and(ReviewRevision::count())->toBe(0);
    });

    it('menonaktifkan tombol Kirim review selama lampiran kosong dan mengaktifkannya setelah ada', function () {
        $this->review->files()->delete();

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSee('Lampiran wajib')
            ->assertSee('Unggah minimal satu lampiran terlebih dahulu');

        attachReviewFile($this->review);

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSee('1 lampiran terlampir')
            ->assertDontSee('Unggah minimal satu lampiran terlebih dahulu');
    });
});

describe('tampilan', function () {
    it('menampilkan form kirim saat review diterima, dan review terkirim setelahnya', function () {
        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSee('Kirim review')->assertSee('Revisi minor');

        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload());

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSee('Review Anda')
            ->assertSee('Metode perlu dijelaskan')
            ->assertDontSee('Kirim review');
    });

    it('menampilkan Riwayat reviewer: selesai, ditolak, dibatalkan, tanpa yang berjalan atau milik orang lain', function () {
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload());

        $declined = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'title' => 'Naskah Ditolak Reviewer', 'status' => SubmissionStatus::InReview]);
        Review::factory()->declined()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $declined->id])->id, 'reviewer_id' => $this->reviewer->id]);

        $running = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'title' => 'Naskah Masih Berjalan', 'status' => SubmissionStatus::InReview]);
        Review::factory()->accepted()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $running->id])->id, 'reviewer_id' => $this->reviewer->id]);

        $theirs = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'title' => 'Naskah Orang Lain', 'status' => SubmissionStatus::InReview]);
        Review::factory()->completed()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $theirs->id])->id]);

        $this->actingAs($this->reviewer)->get(route('journal.review.history', $this->journal))
            ->assertOk()
            ->assertSee('Irigasi Pintar Berbasis IoT')
            ->assertSee('Revisi minor')
            ->assertSee('Naskah Ditolak Reviewer')
            ->assertDontSee('Naskah Masih Berjalan')
            ->assertDontSee('Naskah Orang Lain');
    });

    it('mengaktifkan menu Riwayat dan menampilkan keadaan kosong', function () {
        $fresh = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($fresh)->get(route('journal.review.history', $this->journal))
            ->assertSee('Belum ada riwayat')
            ->assertSee(route('journal.review.history', $this->journal), false);
    });
});

describe('Section Editor melihat review', function () {
    it('menampilkan rekomendasi dan kedua komentar kepada SE yang bertugas', function () {
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload());

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Revisi minor')
            ->assertSee('Metode perlu dijelaskan')
            ->assertSee('data mentah sebaiknya diminta')
            ->assertSee('Review dikirim');
    });

    it('tidak membocorkan isi review ke author lewat halaman naskahnya', function () {
        $this->actingAs($this->reviewer)->post(submitUrl($this), reviewPayload());

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertDontSee('Metode perlu dijelaskan')
            ->assertDontSee('data mentah sebaiknya diminta')
            ->assertDontSee($this->reviewer->name);
    });
});
