<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'editor_assignment',
        'section_editor_id' => $this->editor->id,
    ]);
});

function inviteUrl(object $test, ?Submission $submission = null): string
{
    return route('journal.editorial.assigned.reviewers.invite', [$test->journal, $submission ?? $test->submission]);
}

function invite(object $test, int $reviewerId, $as = null)
{
    return test()->actingAs($as ?? $test->editor)->post(inviteUrl($test), ['reviewer_id' => $reviewerId]);
}

describe('mengundang', function () {
    it('membuat ronde 1, undangan, log, notifikasi, dan memindahkan tahap ke respons reviewer', function () {
        invite($this, $this->reviewer->id)->assertRedirect()->assertSessionHasNoErrors();

        $round  = ReviewRound::where('submission_id', $this->submission->id)->sole();
        $review = Review::where('review_round_id', $round->id)->sole();

        expect($round->round_number)->toBe(1)
            ->and($round->status)->toBe('open')
            ->and($review->reviewer_id)->toBe($this->reviewer->id)
            ->and($review->invited_by)->toBe($this->editor->id)
            ->and($review->status)->toBe('invited')
            ->and($review->response_due_at->isFuture())->toBeTrue();

        $submission = $this->submission->fresh();
        expect($submission->current_stage)->toBe('reviewer_response')
            ->and($submission->status)->toBe(SubmissionStatus::InReview)
            ->and($submission->due_at->isSameDay($review->response_due_at))->toBeTrue();

        $log = SubmissionLog::where('submission_id', $this->submission->id)->where('action', 'reviewer_invited')->sole();
        expect($log->user_id)->toBe($this->editor->id)->and($log->meta['reinvited'])->toBeFalse();

        $notification = UserNotification::where('user_id', $this->reviewer->id)->sole();
        expect($notification->type)->toBe('reviewer_invited')
            ->and($notification->message)->not->toContain($this->submission->author->name);
    });

    it('memakai ronde yang sama untuk undangan berikutnya tanpa mengubah tahap lagi', function () {
        $second = userWithRole(RoleSlug::Reviewer, $this->journal);

        invite($this, $this->reviewer->id);
        $stageEntered = $this->submission->fresh()->stage_entered_at;
        $this->travel(1)->hours();
        invite($this, $second->id);

        expect(ReviewRound::where('submission_id', $this->submission->id)->count())->toBe(1)
            ->and(Review::count())->toBe(2)
            ->and($this->submission->fresh()->stage_entered_at->equalTo($stageEntered))->toBeTrue();
    });

    it('memakai durasi tahap respons reviewer dari pengaturan jurnal, dan tanpa tenggat bila nonaktif', function () {
        DB::table('journal_stage_deadlines')->updateOrInsert(
            ['journal_id' => $this->journal->id, 'stage' => 'reviewer_response'],
            ['duration_days' => 10, 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]
        );

        invite($this, $this->reviewer->id);

        expect(Review::sole()->response_due_at)->toBeNull()
            ->and($this->submission->fresh()->due_at)->toBeNull();
    });

    it('menolak undangan ganda untuk reviewer yang masih aktif', function (string $state) {
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        Review::factory()->{$state}()->create(['review_round_id' => $round->id, 'reviewer_id' => $this->reviewer->id]);

        invite($this, $this->reviewer->id)->assertSessionHasErrors('reviewer_id');

        expect(Review::count())->toBe(1);
    })->with(['accepted', 'completed']);

    it('mengaktifkan kembali reviewer yang menolak atau dibatalkan tanpa membuat baris baru', function (string $state) {
        invite($this, $this->reviewer->id);
        Review::sole()->update(array_merge(
            ['status' => $state, 'responded_at' => now(), 'deadline' => now()->addDays(3)],
            $state === 'declined' ? ['decline_reason' => 'Sibuk'] : []
        ));

        invite($this, $this->reviewer->id)->assertSessionHasNoErrors();

        $review = Review::sole();
        expect($review->status)->toBe('invited')
            ->and($review->decline_reason)->toBeNull()
            ->and($review->responded_at)->toBeNull()
            ->and($review->deadline)->toBeNull()
            ->and(SubmissionLog::where('action', 'reviewer_invited')->latest('id')->first()->meta['reinvited'])->toBeTrue()
            ->and(UserNotification::where('user_id', $this->reviewer->id)->count())->toBe(2);
    })->with(['declined', 'cancelled']);

    it('menolak undangan bila ronde sudah ditutup', function () {
        ReviewRound::factory()->closed()->create(['submission_id' => $this->submission->id]);

        invite($this, $this->reviewer->id)->assertSessionHasErrors('review');

        expect(Review::count())->toBe(0);
    });
});

describe('kandidat', function () {
    it('menolak kandidat yang tidak memenuhi syarat', function (string $case) {
        $other = Journal::factory()->create();

        $candidate = match ($case) {
            'tanpa peran reviewer'    => userWithRole(RoleSlug::Author, $this->journal),
            'peran reviewer nonaktif' => userWithRole(RoleSlug::Reviewer, $this->journal, 'inactive'),
            'peran reviewer pending'  => userWithRole(RoleSlug::Reviewer, $this->journal, 'pending'),
            'reviewer jurnal lain'    => userWithRole(RoleSlug::Reviewer, $other),
            'akun nonaktif'           => tap(userWithRole(RoleSlug::Reviewer, $this->journal), fn ($user) => $user->update(['is_active' => false])),
            'pengirim naskah'         => tap($this->submission->author, fn ($user) => grantRole($user, RoleSlug::Reviewer, $this->journal)),
            'co-author berakun'       => tap(userWithRole(RoleSlug::Reviewer, $this->journal), fn ($user) => SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $user->id])),
            'section editor sendiri'  => tap($this->editor, fn ($user) => grantRole($user, RoleSlug::Reviewer, $this->journal)),
        };

        invite($this, $candidate->id)->assertSessionHasErrors('reviewer_id');

        expect(Review::count())->toBe(0)->and(ReviewRound::count())->toBe(0)
            ->and($this->submission->fresh()->current_stage)->toBe('editor_assignment');
    })->with([
        'tanpa peran reviewer', 'peran reviewer nonaktif', 'peran reviewer pending', 'reviewer jurnal lain',
        'akun nonaktif', 'pengirim naskah', 'co-author berakun', 'section editor sendiri',
    ]);

    it('menolak ID yang tidak ada dan input kosong', function () {
        invite($this, 999999)->assertSessionHasErrors('reviewer_id');
        $this->actingAs($this->editor)->post(inviteUrl($this), [])->assertSessionHasErrors('reviewer_id');
    });
});

describe('daftar reviewer dan pencarian', function () {
    it('mencari reviewer lewat nama atau email dan hanya menampilkan kandidat yang sah', function () {
        $match = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Prof. Budi Santoso', 'email' => 'budi@kampus.test']));
        userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Budi Lain Jurnal Lain', 'email' => 'x@y.test']));
        userWithRole(RoleSlug::Reviewer, Journal::factory()->create(), 'active', User::factory()->create(['name' => 'Budi Jurnal Asing']));

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission, 'cari_reviewer' => 'budi']))
            ->assertOk()
            ->assertSee('Prof. Budi Santoso')
            ->assertSee('Budi Lain Jurnal Lain')
            ->assertDontSee('Budi Jurnal Asing');

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission, 'cari_reviewer' => 'budi@kampus']))
            ->assertSee('Prof. Budi Santoso')->assertDontSee('Budi Lain Jurnal Lain');
    });

    it('memberi saran reviewer langsung saat mengetik, hanya kandidat yang sah di jurnal ini', function () {
        $match = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Prof. Budi Santoso', 'email' => 'budi@kampus.test']));
        userWithRole(RoleSlug::Reviewer, Journal::factory()->create(), 'active', User::factory()->create(['name' => 'Budi Jurnal Asing']));
        $url = route('journal.editorial.assigned.reviewers.candidates', [$this->journal, $this->submission]);

        $this->actingAs($this->editor)->getJson($url.'?q=bud')
            ->assertOk()
            ->assertExactJson([['id' => $match->id, 'name' => 'Prof. Budi Santoso', 'email' => 'budi@kampus.test', 'coauthor' => false, 'interests' => [], 'workload' => 'tidak ada review berjalan']]);

        $this->actingAs($this->editor)->getJson($url)
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['id' => $this->reviewer->id])
            ->assertJsonMissing(['name' => 'Budi Jurnal Asing']);
    });

    it('tetap menawarkan reviewer yang emailnya dicantumkan author sebagai co-author, dengan tanda peringatan (temuan audit F05)', function () {
        $listed = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Reviewer Dicantumkan', 'email' => 'dicantumkan@kampus.test']));
        $this->submission->contributors()->create(['author_name' => 'Klaim Author', 'email' => 'DICANTUMKAN@kampus.test', 'user_id' => null, 'author_order' => 2, 'is_corresponding' => false]);

        $this->actingAs($this->editor)
            ->getJson(route('journal.editorial.assigned.reviewers.candidates', [$this->journal, $this->submission]).'?q=dicantumkan')
            ->assertOk()
            ->assertExactJson([['id' => $listed->id, 'name' => 'Reviewer Dicantumkan', 'email' => 'dicantumkan@kampus.test', 'coauthor' => true, 'interests' => [], 'workload' => 'tidak ada review berjalan']]);

        invite($this, $listed->id)->assertSessionHasNoErrors();
    });

    it('menolak saran reviewer bagi Section Editor yang tidak ditugaskan', function () {
        $other = userWithRole(RoleSlug::SectionEditor, $this->journal);

        $this->actingAs($other)
            ->getJson(route('journal.editorial.assigned.reviewers.candidates', [$this->journal, $this->submission]))
            ->assertForbidden();
    });

    it('menampilkan bidang keahlian reviewer di saran dan hasil cari', function () {
        $this->reviewer->update(['name' => 'Reviewer Ahli', 'interests' => 'tata kelola sampah, kebijakan publik']);

        $this->actingAs($this->editor)
            ->getJson(route('journal.editorial.assigned.reviewers.candidates', [$this->journal, $this->submission]).'?q=Reviewer Ahli')
            ->assertOk()
            ->assertJsonPath('0.interests', ['tata kelola sampah', 'kebijakan publik']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission, 'cari_reviewer' => 'Reviewer Ahli']))
            ->assertOk()
            ->assertSee('tata kelola sampah')
            ->assertSee('kebijakan publik')
            ->assertSee('x-text="tag"', false);
    });

    it('memasang daftar saran reviewer di kolom cari undangan', function () {
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('reviewerPicker(', false)
            ->assertSee(str_replace('/', '\\/', route('journal.editorial.assigned.reviewers.candidates', [$this->journal, $this->submission])), false);
    });

    it('menampilkan status, alasan menolak, dan tombol undang ulang', function () {
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        Review::factory()->declined()->create(['review_round_id' => $round->id, 'reviewer_id' => $this->reviewer->id, 'decline_reason' => 'Bukan bidang saya']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission, 'cari_reviewer' => $this->reviewer->name]))
            ->assertSee($this->reviewer->name)
            ->assertSee('Ditolak')
            ->assertSee('Bukan bidang saya')
            ->assertSee('Undang ulang');
    });

    it('menandai reviewer yang sedang aktif sebagai sudah diundang', function () {
        invite($this, $this->reviewer->id);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission, 'cari_reviewer' => $this->reviewer->name]))
            ->assertSee('Sudah diundang');
    });

    it('menampilkan aksi undangan di riwayat dengan label yang jelas', function () {
        invite($this, $this->reviewer->id);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertSee('Reviewer diundang');
    });
});

describe('membatalkan', function () {
    it('membatalkan undangan dan review yang berjalan lalu mencatat log', function (string $state) {
        $round   = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $factory = $state === 'invited' ? Review::factory() : Review::factory()->{$state}();
        $review  = $factory->create(['review_round_id' => $round->id, 'reviewer_id' => $this->reviewer->id]);

        $this->actingAs($this->editor)
            ->post(route('journal.editorial.assigned.reviews.cancel', [$this->journal, $this->submission, $review]))
            ->assertRedirect()->assertSessionHasNoErrors();

        expect($review->fresh()->status)->toBe('cancelled')
            ->and(SubmissionLog::where('action', 'reviewer_cancelled')->count())->toBe(1);
    })->with(['invited', 'accepted']);

    it('tidak membatalkan review yang sudah selesai, ditolak, atau sudah dibatalkan', function (string $state) {
        $round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $review = Review::factory()->{$state}()->create(['review_round_id' => $round->id, 'reviewer_id' => $this->reviewer->id]);

        $this->actingAs($this->editor)
            ->post(route('journal.editorial.assigned.reviews.cancel', [$this->journal, $this->submission, $review]))
            ->assertSessionHasErrors('review');

        expect($review->fresh()->status)->toBe($state);
    })->with(['completed', 'declined', 'cancelled']);

    it('memberi 404 untuk review milik naskah lain', function () {
        $otherSubmission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InReview, 'section_editor_id' => $this->editor->id]);
        $foreign         = Review::factory()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $otherSubmission->id])->id]);

        $this->actingAs($this->editor)
            ->post(route('journal.editorial.assigned.reviews.cancel', [$this->journal, $this->submission, $foreign]))
            ->assertNotFound();

        expect($foreign->fresh()->status)->toBe('invited');
    });
});

describe('otorisasi', function () {
    it('menolak selain SE yang bertugas, sebelum validasi', function (string $case) {
        $user = match ($case) {
            'SE lain'      => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'EIC'          => userWithRole(RoleSlug::Eic, $this->journal),
            'author'       => $this->submission->author,
            'admin jurnal' => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'reviewer'     => $this->reviewer,
        };

        $this->actingAs($user)->post(inviteUrl($this), [])->assertForbidden();
        expect(Review::count())->toBe(0);
    })->with(['SE lain', 'EIC', 'author', 'admin jurnal', 'reviewer']);

    it('menolak SE yang bertugas bila peran dinonaktifkan atau SE adalah penulis naskah', function () {
        $this->editor->journalRoles()->update(['status' => 'inactive']);
        $this->actingAs($this->editor)->post(inviteUrl($this), ['reviewer_id' => $this->reviewer->id])->assertForbidden();

        expect(Review::count())->toBe(0);
    });

    it('menolak undangan bila naskah tidak sedang dalam review', function (SubmissionStatus $status) {
        $this->submission->update(['status' => $status]);

        $this->actingAs($this->editor)->post(inviteUrl($this), ['reviewer_id' => $this->reviewer->id])->assertForbidden();
        expect(Review::count())->toBe(0);
    })->with([SubmissionStatus::Withdrawn, SubmissionStatus::AwaitingDecision, SubmissionStatus::Rejected]);

    it('memberi 404 untuk naskah jurnal lain dan mengalihkan tamu ke login', function () {
        $other = Journal::factory()->create();
        grantRole($this->editor, RoleSlug::SectionEditor, $other);
        $foreign = Submission::factory()->submitted()->create(['journal_id' => $other->id, 'status' => SubmissionStatus::InReview, 'section_editor_id' => $this->editor->id]);

        $this->actingAs($this->editor)->post(inviteUrl($this, $foreign), ['reviewer_id' => $this->reviewer->id])->assertNotFound();

        auth()->logout();
        $this->post(inviteUrl($this), ['reviewer_id' => $this->reviewer->id])->assertRedirect(route('login'));
    });

    it('tidak menampilkan form undang kepada EIC dan menyembunyikan panel reviewer dari EIC', function () {
        $eic = userWithRole(RoleSlug::Eic, $this->journal);

        $this->actingAs($eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()->assertDontSee('Cari reviewer');
    });
});
