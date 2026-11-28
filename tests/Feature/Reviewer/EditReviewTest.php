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
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'review',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
    $this->review = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $this->reviewer->id, 'invited_by' => $this->editor->id]);

    attachReviewFile($this->review);

    $this->actingAs($this->reviewer)->post(route('journal.review.submit', [$this->journal, $this->review]), [
        'recommendation'     => 'minor_revision',
        'comments_to_author' => 'Versi pertama komentar untuk author.',
        'comments_to_editor' => 'Versi pertama catatan rahasia.',
    ]);
    $this->submittedAt = $this->review->fresh()->submitted_at;
});

function updateUrl(object $test, ?Review $review = null): string
{
    return route('journal.review.update', [$test->journal, $review ?? $test->review]);
}

function updatePayload(array $overrides = []): array
{
    return $overrides + [
        'recommendation'     => 'major_revision',
        'comments_to_author' => 'Versi kedua komentar untuk author.',
        'comments_to_editor' => 'Versi kedua catatan rahasia.',
    ];
}

describe('edit review', function () {
    it('menambah versi, memperbarui review, mempertahankan submitted_at, mencatat log, dan memberi tahu SE', function () {
        $this->travel(2)->hours();

        $this->actingAs($this->reviewer)->put(updateUrl($this), updatePayload())
            ->assertRedirect(route('journal.review.show', [$this->journal, $this->review]))->assertSessionHasNoErrors();

        $review = $this->review->fresh();
        expect($review->recommendation)->toBe('major_revision')
            ->and($review->comments_to_author)->toBe('Versi kedua komentar untuk author.')
            ->and($review->comments_to_editor)->toBe('Versi kedua catatan rahasia.')
            ->and($review->status)->toBe('completed')
            ->and($review->submitted_at->equalTo($this->submittedAt))->toBeTrue();

        $versions = ReviewRevision::where('review_id', $review->id)->orderBy('version_number')->get();
        expect($versions->pluck('version_number')->all())->toBe([1, 2])
            ->and($versions[0]->comments_to_author)->toBe('Versi pertama komentar untuk author.')
            ->and($versions[0]->recommendation)->toBe('minor_revision')
            ->and($versions[1]->comments_to_author)->toBe('Versi kedua komentar untuk author.');

        $log = SubmissionLog::where('action', 'review_updated')->sole();
        expect(json_encode($log->getAttributes()))->not->toContain('Versi kedua');

        $notification = UserNotification::where('user_id', $this->editor->id)->where('type', 'review_updated')->sole();
        expect($notification->message)->toContain($this->reviewer->name)->not->toContain('Versi kedua');
    });

    it('menambah versi lagi pada edit berikutnya', function () {
        $this->actingAs($this->reviewer)->put(updateUrl($this), updatePayload());
        $this->actingAs($this->reviewer)->put(updateUrl($this), updatePayload(['recommendation' => 'reject']));

        expect(ReviewRevision::where('review_id', $this->review->id)->max('version_number'))->toBe(3);
    });

    it('tidak membuat versi, log, atau notifikasi bila isi tidak berubah', function () {
        $this->actingAs($this->reviewer)->put(updateUrl($this), [
            'recommendation'     => 'minor_revision',
            'comments_to_author' => '  Versi pertama komentar untuk author.  ',
            'comments_to_editor' => 'Versi pertama catatan rahasia.',
        ])->assertSessionHasNoErrors()->assertSessionHas('status', 'Tidak ada perubahan pada review.');

        expect(ReviewRevision::count())->toBe(1)
            ->and(SubmissionLog::where('action', 'review_updated')->count())->toBe(0)
            ->and(UserNotification::where('type', 'review_updated')->count())->toBe(0);
    });

    it('menghapus komentar untuk editor dihitung sebagai perubahan', function () {
        $this->actingAs($this->reviewer)->put(updateUrl($this), updatePayload([
            'recommendation' => 'minor_revision', 'comments_to_author' => 'Versi pertama komentar untuk author.', 'comments_to_editor' => '',
        ]));

        expect(ReviewRevision::count())->toBe(2)->and($this->review->fresh()->comments_to_editor)->toBeNull();
    });

    it('memvalidasi isian seperti saat kirim', function (array $input, string $field) {
        $this->actingAs($this->reviewer)->put(updateUrl($this), updatePayload($input))->assertSessionHasErrors($field);

        expect(ReviewRevision::count())->toBe(1);
    })->with([
        'rekomendasi tak dikenal' => [['recommendation' => 'maybe'], 'recommendation'],
        'komentar author kosong'  => [['comments_to_author' => ''], 'comments_to_author'],
        'komentar author pendek'  => [['comments_to_author' => 'pendek'], 'comments_to_author'],
    ]);
});

describe('penguncian dan otorisasi', function () {
    it('mengunci edit saat ronde ditutup atau naskah keluar dari review', function (string $case) {
        match ($case) {
            'ronde ditutup'  => $this->round->update(['status' => 'closed']),
            'naskah ditarik' => $this->submission->update(['status' => SubmissionStatus::Withdrawn]),
        };

        $this->actingAs($this->reviewer)->put(updateUrl($this), updatePayload())->assertForbidden();

        expect($this->review->fresh()->recommendation)->toBe('minor_revision')->and(ReviewRevision::count())->toBe(1);

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertOk()->assertSee('terkunci')->assertDontSee('Simpan perubahan');
    })->with(['ronde ditutup', 'naskah ditarik']);

    it('menolak edit pada review yang belum dikirim atau sudah dibatalkan', function (string $state) {
        $this->review->fresh()->update(['status' => $state]);

        $this->actingAs($this->reviewer->fresh())->put(updateUrl($this), updatePayload())->assertForbidden();
    })->with(['accepted', 'cancelled', 'declined']);

    it('memberi 404 untuk review milik reviewer lain', function () {
        $other = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($other)->put(updateUrl($this), updatePayload())->assertNotFound();
        expect(ReviewRevision::count())->toBe(1);
    });

    it('menolak peran lain dan reviewer yang perannya dinonaktifkan', function (string $case) {
        $user = match ($case) {
            'SE'                => $this->editor,
            'EIC'               => userWithRole(RoleSlug::Eic, $this->journal),
            'author'            => $this->submission->author,
            'reviewer nonaktif' => tap($this->reviewer, fn ($user) => $user->journalRoles()->update(['status' => 'inactive']))->fresh(),
        };

        $this->actingAs($user)->put(updateUrl($this), updatePayload())->assertForbidden();
        expect(ReviewRevision::count())->toBe(1);
    })->with(['SE', 'EIC', 'author', 'reviewer nonaktif']);
});

describe('riwayat versi', function () {
    beforeEach(function () {
        $this->actingAs($this->reviewer)->put(updateUrl($this), updatePayload());
    });

    it('terlihat oleh reviewer pemilik dengan semua versi', function () {
        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSee('Riwayat versi')
            ->assertSee('Versi 1')->assertSee('Versi 2')
            ->assertSee('Versi pertama komentar untuk author.')
            ->assertSee('Versi kedua komentar untuk author.');
    });

    it('terlihat oleh Section Editor yang bertugas beserta komentar rahasia tiap versi', function () {
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertSee('Riwayat versi (2)')
            ->assertSee('Versi pertama catatan rahasia.')
            ->assertSee('Versi kedua catatan rahasia.')
            ->assertSee('Review diperbarui');
    });

    it('tidak terlihat oleh author, dan review reviewer lain tidak terlihat', function () {
        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertDontSee('Versi pertama komentar')
            ->assertDontSee('Versi kedua komentar')
            ->assertDontSee('catatan rahasia');

        $other       = userWithRole(RoleSlug::Reviewer, $this->journal);
        $otherReview = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $other->id]);

        $this->actingAs($other)->get(route('journal.review.show', [$this->journal, $otherReview]))
            ->assertDontSee('Versi pertama komentar')
            ->assertDontSee('Versi kedua komentar');
        $this->actingAs($other)->get(route('journal.review.show', [$this->journal, $this->review]))->assertNotFound();
    });

    it('tidak menampilkan riwayat versi bila hanya ada satu versi', function () {
        $solo = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => userWithRole(RoleSlug::Reviewer, $this->journal)->id]);
        $this->actingAs($solo->reviewer)->post(route('journal.review.submit', [$this->journal, $solo]), updatePayload());

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertSee('Riwayat versi (2)')->assertDontSee('Riwayat versi (1)');
    });
});

it('berhenti menandai tenggat sebagai terlambat setelah review dikirim', function () {
    $this->freezeSecond();
    $this->review->update(['deadline' => now()->subDays(18)]);

    $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $this->review]))
        ->assertOk()
        ->assertSee($this->review->deadline->translatedFormat('d M Y'))
        ->assertDontSee('Terlambat 18 hari');
});
