<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'title'             => 'Irigasi Pintar Berbasis IoT',
        'abstract'          => 'Abstrak lengkap untuk reviewer.',
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'reviewer_response',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
    $this->review = Review::factory()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $this->reviewer->id, 'invited_by' => $this->editor->id]);
});

function acceptUrl(object $test, ?Review $review = null): string
{
    return route('journal.review.invitations.accept', [$test->journal, $review ?? $test->review]);
}

function declineUrl(object $test, ?Review $review = null): string
{
    return route('journal.review.invitations.decline', [$test->journal, $review ?? $test->review]);
}

describe('halaman Undangan', function () {
    it('menampilkan judul, abstrak, seksi, dan batas menjawab tanpa data author', function () {
        $this->actingAs($this->reviewer)->get(route('journal.review.invitations', $this->journal))
            ->assertOk()
            ->assertSee('Irigasi Pintar Berbasis IoT')
            ->assertSee('Abstrak lengkap untuk reviewer.')
            ->assertSee($this->submission->section->name)
            ->assertDontSee($this->submission->author->name)
            ->assertDontSee($this->submission->author->email);
    });

    it('hanya menampilkan undangan milik reviewer yang menunggu di jurnal URL', function () {
        $other  = userWithRole(RoleSlug::Reviewer, $this->journal);
        $theirs = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'title' => 'Naskah Orang Lain', 'status' => SubmissionStatus::InReview]);
        Review::factory()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $theirs->id])->id, 'reviewer_id' => $other->id]);

        $foreignJournal = Journal::factory()->create();
        grantRole($this->reviewer, RoleSlug::Reviewer, $foreignJournal);
        $foreign = Submission::factory()->submitted()->create(['journal_id' => $foreignJournal->id, 'title' => 'Naskah Jurnal Lain', 'status' => SubmissionStatus::InReview]);
        Review::factory()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $foreign->id])->id, 'reviewer_id' => $this->reviewer->id]);

        $answered = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'title' => 'Naskah Sudah Dijawab', 'status' => SubmissionStatus::InReview]);
        Review::factory()->declined()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $answered->id])->id, 'reviewer_id' => $this->reviewer->id]);

        $this->actingAs($this->reviewer)->get(route('journal.review.invitations', $this->journal))
            ->assertSee('Irigasi Pintar Berbasis IoT')
            ->assertDontSee('Naskah Orang Lain')
            ->assertDontSee('Naskah Jurnal Lain')
            ->assertDontSee('Naskah Sudah Dijawab');
    });

    it('menyembunyikan undangan bila naskah tidak lagi dalam review atau ronde ditutup', function () {
        $this->submission->update(['status' => SubmissionStatus::Withdrawn]);

        $this->actingAs($this->reviewer)->get(route('journal.review.invitations', $this->journal))
            ->assertDontSee('Irigasi Pintar Berbasis IoT')
            ->assertSee('Tidak ada undangan yang menunggu');
    });

    it('menolak peran selain reviewer aktif dan mengalihkan tamu', function (string $case) {
        $user = match ($case) {
            'author'            => userWithRole(RoleSlug::Author, $this->journal),
            'SE'                => $this->editor,
            'reviewer nonaktif' => userWithRole(RoleSlug::Reviewer, $this->journal, 'inactive'),
        };

        $this->actingAs($user)->get(route('journal.review.invitations', $this->journal))->assertForbidden();
    })->with(['author', 'SE', 'reviewer nonaktif']);

    it('mengalihkan tamu ke login', function () {
        $this->get(route('journal.review.invitations', $this->journal))->assertRedirect(route('login'));
    });
});

describe('menerima', function () {
    it('mengubah status, mengisi deadline dari tahap review, memindahkan tahap, mencatat log, dan memberi tahu SE', function () {
        $this->actingAs($this->reviewer)->post(acceptUrl($this))
            ->assertRedirect(route('journal.review.active', $this->journal))->assertSessionHasNoErrors();

        $review = $this->review->fresh();
        expect($review->status)->toBe('accepted')
            ->and($review->responded_at)->not->toBeNull()
            ->and((int) round($review->responded_at->diffInDays($review->deadline)))->toBe(21);

        $submission = $this->submission->fresh();
        expect($submission->current_stage)->toBe('review')
            ->and($submission->status)->toBe(SubmissionStatus::InReview)
            ->and($submission->due_at->isSameDay($review->deadline))->toBeTrue();

        $log = SubmissionLog::where('action', 'reviewer_accepted')->sole();
        expect($log->user_id)->toBe($this->reviewer->id);

        $notification = UserNotification::where('user_id', $this->editor->id)->where('type', 'review_accepted')->sole();
        expect($notification->message)->toContain($this->reviewer->name);
    });

    it('memakai durasi tahap review dari pengaturan jurnal', function () {
        DB::table('journal_stage_deadlines')->updateOrInsert(
            ['journal_id' => $this->journal->id, 'stage' => 'review'],
            ['duration_days' => 10, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );

        $this->actingAs($this->reviewer)->post(acceptUrl($this));

        $review = $this->review->fresh();
        expect((int) round($review->responded_at->diffInDays($review->deadline)))->toBe(10);
    });

    it('tanpa tenggat bila tahap review dinonaktifkan jurnal', function () {
        DB::table('journal_stage_deadlines')->updateOrInsert(
            ['journal_id' => $this->journal->id, 'stage' => 'review'],
            ['duration_days' => 10, 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]
        );

        $this->actingAs($this->reviewer)->post(acceptUrl($this));

        expect($this->review->fresh()->deadline)->toBeNull()->and($this->submission->fresh()->due_at)->toBeNull();
    });

    it('penerimaan kedua oleh reviewer lain tidak memindahkan tahap lagi', function () {
        $second = userWithRole(RoleSlug::Reviewer, $this->journal);
        $other  = Review::factory()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $second->id]);

        $this->actingAs($this->reviewer)->post(acceptUrl($this));
        $entered = $this->submission->fresh()->stage_entered_at;
        $this->travel(1)->hours();
        $this->actingAs($second)->post(acceptUrl($this, $other));

        expect($this->submission->fresh()->stage_entered_at->equalTo($entered))->toBeTrue();
    });
});

describe('menolak', function () {
    it('mengubah status, menyimpan alasan, mencatat log, dan memberi tahu SE', function () {
        $this->actingAs($this->reviewer)->post(declineUrl($this), ['decline_reason' => 'Sedang di luar kota.'])
            ->assertRedirect(route('journal.review.invitations', $this->journal))->assertSessionHasNoErrors();

        $review = $this->review->fresh();
        expect($review->status)->toBe('declined')
            ->and($review->decline_reason)->toBe('Sedang di luar kota.')
            ->and($review->responded_at)->not->toBeNull()
            ->and($this->submission->fresh()->current_stage)->toBe('reviewer_response');

        expect(SubmissionLog::where('action', 'reviewer_declined')->count())->toBe(1)
            ->and(UserNotification::where('user_id', $this->editor->id)->where('type', 'review_declined')->count())->toBe(1);
    });

    it('mewajibkan alasan', function (array $input) {
        $this->actingAs($this->reviewer)->post(declineUrl($this), $input)->assertSessionHasErrors('decline_reason');

        expect($this->review->fresh()->status)->toBe('invited');
    })->with([[[]], [['decline_reason' => '']], [['decline_reason' => 'abc']], [['decline_reason' => str_repeat('a', 2001)]]]);

    it('menampilkan alasan di panel reviewer Section Editor', function () {
        $this->actingAs($this->reviewer)->post(declineUrl($this), ['decline_reason' => 'Bukan bidang saya.']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertSee('Bukan bidang saya.')->assertSee('Reviewer menolak undangan');
    });
});

describe('idempotensi dan otorisasi', function () {
    it('menolak jawaban kedua pada undangan yang sudah dijawab atau dibatalkan', function (string $state) {
        $this->review->update(['status' => $state]);

        $this->actingAs($this->reviewer)->post(acceptUrl($this))->assertSessionHasErrors('invitation');
        $this->actingAs($this->reviewer)->post(declineUrl($this), ['decline_reason' => 'Terlambat menjawab.'])->assertSessionHasErrors('invitation');

        expect($this->review->fresh()->status)->toBe($state)
            ->and(SubmissionLog::whereIn('action', ['reviewer_accepted', 'reviewer_declined'])->count())->toBe(0);
    })->with(['accepted', 'declined', 'cancelled', 'completed']);

    it('menolak jawaban bila naskah tidak sedang dalam review atau ronde ditutup', function () {
        $this->round->update(['status' => 'closed']);

        $this->actingAs($this->reviewer)->post(acceptUrl($this))->assertSessionHasErrors('invitation');
        expect($this->review->fresh()->status)->toBe('invited');
    });

    it('memberi 404 untuk undangan milik reviewer lain dan tidak mengubahnya', function () {
        $other = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($other)->post(acceptUrl($this))->assertNotFound();
        $this->actingAs($other)->post(declineUrl($this), ['decline_reason' => 'Bukan punya saya.'])->assertNotFound();

        expect($this->review->fresh()->status)->toBe('invited');
    });

    it('memberi 404 untuk undangan lewat URL jurnal lain', function () {
        $other = Journal::factory()->create();
        grantRole($this->reviewer, RoleSlug::Reviewer, $other);

        $this->actingAs($this->reviewer)->post(route('journal.review.invitations.accept', [$other, $this->review]))->assertNotFound();
        expect($this->review->fresh()->status)->toBe('invited');
    });

    it('menolak peran selain reviewer', function (string $case) {
        $user = match ($case) {
            'SE'     => $this->editor,
            'author' => $this->submission->author,
            'EIC'    => userWithRole(RoleSlug::Eic, $this->journal),
        };

        $this->actingAs($user)->post(acceptUrl($this))->assertForbidden();
        expect($this->review->fresh()->status)->toBe('invited');
    })->with(['SE', 'author', 'EIC']);

    it('menolak reviewer yang perannya dinonaktifkan sesudah diundang', function () {
        $this->reviewer->journalRoles()->update(['status' => 'inactive']);

        $this->actingAs($this->reviewer)->post(acceptUrl($this))->assertForbidden();
        expect($this->review->fresh()->status)->toBe('invited');
    });
});

describe('Review Berjalan', function () {
    it('memuat review yang diterima dengan tenggat, tanpa data author, dan tanpa undangan yang menunggu', function () {
        $this->actingAs($this->reviewer)->post(acceptUrl($this));

        $pending = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'title' => 'Naskah Masih Menunggu', 'status' => SubmissionStatus::InReview]);
        Review::factory()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $pending->id])->id, 'reviewer_id' => $this->reviewer->id]);

        $this->actingAs($this->reviewer)->get(route('journal.review.active', $this->journal))
            ->assertOk()
            ->assertSee('Irigasi Pintar Berbasis IoT')
            ->assertDontSee('Naskah Masih Menunggu')
            ->assertDontSee($this->submission->author->name);
    });

    it('menandai review yang mendekati atau melewati tenggat', function () {
        $this->review->update(['status' => 'accepted', 'responded_at' => now(), 'deadline' => now()->addDays(2)]);

        $this->actingAs($this->reviewer)->get(route('journal.review.active', $this->journal))->assertSee('hari lagi');

        $this->review->update(['deadline' => now()->subDays(2)]);
        $this->actingAs($this->reviewer)->get(route('journal.review.active', $this->journal))->assertSee('Terlambat');
    });

    it('menampilkan keadaan kosong dan mengaktifkan menu reviewer', function () {
        $fresh = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($fresh)->get(route('journal.review.active', $this->journal))
            ->assertSee('Belum ada review berjalan')
            ->assertSee(route('journal.review.invitations', $this->journal), false);
    });
});
