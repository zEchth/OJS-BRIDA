<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\UserNotification;
use App\Support\Navigation;
use App\Support\ReviewerQueueCounts;

beforeEach(function () {
    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);
});

/** @return array<string, int> nilai kartu dasbor menurut label, dibaca dari data view */
function dashboardStats($response): array
{
    return collect($response->viewData('stats'))->pluck('value', 'label')->all();
}

function assignedTo(object $test, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create($attributes + [
        'journal_id'        => $test->journal->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'editor_assignment',
        'section_editor_id' => $test->editor->id,
    ]);
}

describe('kartu Section Editor di halaman Naskah', function () {
    it('mengarahkan /dashboard Section Editor ke Naskah dan tidak menampilkan menu Dasbor', function () {
        $this->actingAs($this->editor)->get(route('dashboard'))->assertRedirect(route('journal.editorial.assigned.index', $this->journal));

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
            ->assertDontSee('href="'.route('dashboard').'"', false);
    });

    it('menghitung kartu dengan definisi yang sama dengan filter daftar Naskah', function () {
        $needs   = assignedTo($this);
        $ready   = assignedTo($this);
        $running = assignedTo($this);
        $late    = assignedTo($this, ['due_at' => now()->subDays(2)]);

        $readyRound = ReviewRound::factory()->create(['submission_id' => $ready->id]);
        Review::factory()->completed()->create(['review_round_id' => $readyRound->id]);
        Review::factory()->declined()->create(['review_round_id' => $readyRound->id]);

        Review::factory()->accepted()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $running->id])->id]);
        Review::factory()->declined()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $late->id])->id]);

        $stats = dashboardStats($this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal)));

        expect($stats['Naskah Aktif'])->toBe(4)
            ->and($stats['Perlu Reviewer'])->toBe(2)
            ->and($stats['Perlu Evaluasi'])->toBe(1)
            ->and($stats['Terlambat'])->toBe(1);

        $list = fn (string $filter) => $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', [$this->journal, 'filter' => $filter]));

        $list('perlu_reviewer')->assertSee($needs->display_title)->assertSee($late->display_title)->assertDontSee($ready->display_title)->assertDontSee($running->display_title);
        $list('siap_dievaluasi')->assertSee($ready->display_title)->assertDontSee($needs->display_title);
        $list('terlambat')->assertSee($late->display_title)->assertDontSee($needs->display_title);
        $list('aktif')->assertSee($running->display_title);
    });

    it('menaut kartu ke daftar yang sesuai dan judul naskah ke detail', function () {
        $submission = assignedTo($this);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
            ->assertSee(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'perlu_reviewer']), false)
            ->assertSee(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'siap_dievaluasi']), false)
            ->assertSee(route('journal.editorial.assigned.show', [$this->journal, $submission]), false);
    });

    it('hanya menghitung naskah milik SE itu di jurnal aktif, dan mengabaikan naskah tulisannya sendiri', function () {
        assignedTo($this);
        assignedTo($this, ['section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id]);
        assignedTo($this, ['author_id' => $this->editor->id]);
        $coAuthored = assignedTo($this);
        SubmissionAuthor::factory()->create(['submission_id' => $coAuthored->id, 'user_id' => $this->editor->id]);

        $otherJournal = Journal::factory()->create();
        grantRole($this->editor, RoleSlug::SectionEditor, $otherJournal);
        Submission::factory()->submitted()->create(['journal_id' => $otherJournal->id, 'status' => SubmissionStatus::InReview, 'section_editor_id' => $this->editor->id]);

        $stats = dashboardStats($this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal)));

        expect($stats['Naskah Aktif'])->toBe(1)->and($stats['Perlu Reviewer'])->toBe(1);
    });

    it('tidak menghitung ronde yang sudah ditutup sebagai reviewer yang ada', function () {
        $submission = assignedTo($this);
        Review::factory()->completed()->create(['review_round_id' => ReviewRound::factory()->closed()->create(['submission_id' => $submission->id])->id]);

        $stats = dashboardStats($this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal)));

        expect($stats['Perlu Reviewer'])->toBe(1)->and($stats['Perlu Evaluasi'])->toBe(0);
    });

    it('mencari di dalam filter dan menampilkan chip filter', function () {
        assignedTo($this, ['title' => 'Irigasi Pintar']);
        assignedTo($this, ['title' => 'Tanaman Obat']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'perlu_reviewer', 'q' => 'Irigasi']))
            ->assertSee('Irigasi Pintar')->assertDontSee('Tanaman Obat')->assertSee('Filter: Perlu reviewer');
    });
});

describe('menu Review Reviewer', function () {
    function reviewFor(object $test, string $state, array $round = [], array $attributes = [], array $submission = []): Review
    {
        $naskah  = Submission::factory()->submitted()->create($submission + ['journal_id' => $test->journal->id, 'status' => SubmissionStatus::InReview]);
        $factory = $state === 'invited' ? Review::factory() : Review::factory()->{$state}();

        return $factory->create($attributes + ['review_round_id' => ReviewRound::factory()->create($round + ['submission_id' => $naskah->id])->id, 'reviewer_id' => $test->reviewer->id]);
    }

    it('menghitung jumlah tab dan kartu dengan definisi yang sama dengan halaman Undangan, Review Berjalan, dan Riwayat', function () {
        reviewFor($this, 'invited');
        reviewFor($this, 'invited');
        reviewFor($this, 'accepted', attributes: ['deadline' => now()->addDays(10)]);
        reviewFor($this, 'accepted', attributes: ['deadline' => now()->addDays(2)]);
        reviewFor($this, 'accepted', attributes: ['deadline' => now()->subDay()]);
        reviewFor($this, 'completed');
        reviewFor($this, 'declined');

        // tidak dihitung: ronde ditutup, naskah ditarik, jurnal lain
        reviewFor($this, 'invited', round: ['status' => 'closed']);
        reviewFor($this, 'accepted', submission: ['status' => SubmissionStatus::Withdrawn]);
        $otherJournal = Journal::factory()->create();
        grantRole($this->reviewer, RoleSlug::Reviewer, $otherJournal);
        reviewFor($this, 'invited', submission: ['journal_id' => $otherJournal->id]);

        $stats = dashboardStats($this->actingAs($this->reviewer)->get(route('journal.review.invitations', $this->journal)));

        expect($stats)->toBe(['Mendekati Tenggat' => 2, 'Selesai' => 1])
            ->and(ReviewerQueueCounts::for($this->reviewer, $this->journal))->toBe(['invitations' => 2, 'active' => 3]);

        $this->actingAs($this->reviewer)->get(route('journal.review.invitations', $this->journal))
            ->assertSee('Menampilkan 1–2 dari 2');
        $this->actingAs($this->reviewer)->get(route('journal.review.active', [$this->journal, 'mendekati' => 1]))
            ->assertSee('Menampilkan 1–2 dari 2');
        $this->actingAs($this->reviewer)->get(route('journal.review.active', $this->journal))
            ->assertSee('Menampilkan 1–3 dari 3');
    });

    it('menaut kartu dan tab ke halaman terkait tanpa menampilkan nama author', function () {
        $invited  = reviewFor($this, 'invited', submission: ['title' => 'Naskah Diundang']);
        $accepted = reviewFor($this, 'accepted', submission: ['title' => 'Naskah Diterima']);

        $this->actingAs($this->reviewer)->get(route('journal.review.invitations', $this->journal))
            ->assertSee('Naskah Diundang')
            ->assertSee(route('journal.review.invitations', $this->journal), false)
            ->assertSee(route('journal.review.active', $this->journal), false)
            ->assertSee(route('journal.review.active', [$this->journal, 'mendekati' => 1]), false)
            ->assertSee(route('journal.review.history', $this->journal), false)
            ->assertDontSee($invited->round->submission->author->name);

        $this->actingAs($this->reviewer)->get(route('journal.review.active', $this->journal))
            ->assertSee('Naskah Diterima')
            ->assertSee(route('journal.review.show', [$this->journal, $accepted]), false)
            ->assertDontSee($accepted->round->submission->author->name);
    });

    it('tidak menghitung review milik reviewer lain', function () {
        $other = userWithRole(RoleSlug::Reviewer, $this->journal);
        Review::factory()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InReview])->id])->id, 'reviewer_id' => $other->id]);

        expect(ReviewerQueueCounts::for($this->reviewer, $this->journal))->toBe(['invitations' => 0, 'active' => 0]);
    });

    it('mengarahkan /dashboard Reviewer ke Undangan dan menyatukan menu sidebar menjadi satu item Review', function (string $route) {
        $this->actingAs($this->reviewer)->get(route('dashboard'))->assertRedirect(route('journal.review.invitations', $this->journal));

        $this->actingAs($this->reviewer)->get(route($route, $this->journal))->assertOk()->assertSee('aria-label="Review"', false);

        $assignment = $this->reviewer->journalRoles()->with(['role', 'journal'])->first();
        $items      = collect(Navigation::for($assignment));

        expect($items->pluck('label')->all())->toContain('Review')->not->toContain('Dasbor')->not->toContain('Undangan')->not->toContain('Riwayat')
            ->and($items->where('active', true)->pluck('label')->all())->toBe(['Review']);
    })->with(['journal.review.invitations', 'journal.review.active', 'journal.review.history']);

    it('menampilkan jumlah pada tab Undangan dan Berjalan', function () {
        reviewFor($this, 'invited');
        reviewFor($this, 'invited');
        reviewFor($this, 'invited');
        reviewFor($this, 'accepted');

        $this->actingAs($this->reviewer)->get(route('journal.review.history', $this->journal))
            ->assertOk()
            ->assertSeeInOrder(['aria-label="Review"', 'Undangan', '>3</span>', 'Berjalan', '>1</span>', 'Riwayat'], false);
    });
});

describe('tautan notifikasi', function () {
    function notify(object $test, $user, string $type, Submission $submission): void
    {
        UserNotification::create(['user_id' => $user->id, 'submission_id' => $submission->id, 'type' => $type, 'title' => "Notif {$type}"]);
    }

    it('menaut notifikasi ke halaman sesuai jenis dan peran penerima', function (string $type, string $who, string $route) {
        $eic        = userWithRole(RoleSlug::Eic, $this->journal);
        $submission = assignedTo($this);

        $user = match ($who) {
            'eic'      => $eic,
            'se'       => $this->editor,
            'author'   => $submission->author,
            'reviewer' => $this->reviewer,
        };

        notify($this, $user, $type, $submission);

        $expected = match ($route) {
            'eic'         => route('journal.editorial.submissions.show', [$this->journal, $submission]),
            'assigned'    => route('journal.editorial.assigned.show', [$this->journal, $submission]),
            'author'      => route('submissions.show', $submission),
            'invitations' => route('journal.review.invitations', $this->journal),
        };

        $this->actingAs($user)->get(route('notifications.index'))->assertSee($expected, false);
    })->with([
        'naskah masuk ke EIC'       => ['submission_received', 'eic', 'eic'],
        'ditugaskan ke SE'          => ['editor_assigned', 'se', 'assigned'],
        'review diterima'           => ['review_accepted', 'se', 'assigned'],
        'review ditolak'            => ['review_declined', 'se', 'assigned'],
        'review dikirim'            => ['review_submitted', 'se', 'assigned'],
        'review diperbarui'         => ['review_updated', 'se', 'assigned'],
        'lolos screening ke author' => ['submission_in_review', 'author', 'author'],
        'desk reject ke author'     => ['desk_rejected', 'author', 'author'],
        'undangan ke reviewer'      => ['reviewer_invited', 'reviewer', 'invitations'],
    ]);

    it('tidak memberi tautan bila penerima tidak lagi berhak membuka halamannya', function () {
        $submission = assignedTo($this);
        notify($this, $this->editor, 'review_submitted', $submission);
        $submission->update(['section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id]);

        $this->actingAs($this->editor)->get(route('notifications.index'))
            ->assertSee('Notif review_submitted')
            ->assertDontSee(route('journal.editorial.assigned.show', [$this->journal, $submission]), false);
    });

    it('tidak memberi tautan untuk jenis tanpa halaman tujuan atau tanpa naskah', function () {
        UserNotification::create(['user_id' => $this->editor->id, 'type' => 'role_assigned', 'title' => 'Peran ditambahkan']);

        $this->actingAs($this->editor)->get(route('notifications.index'))->assertOk()->assertSee('Peran ditambahkan');
    });
});
