<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\ReviewRound;
use App\Models\Submission;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

function roundPage(object $test, SubmissionStatus $status, callable $rounds)
{
    $submission = Submission::factory()->submitted()->create(['journal_id' => $test->journal->id, 'status' => $status]);
    $rounds($submission);

    return test()->actingAs($test->eic)->get(route('journal.editorial.submissions.show', [$test->journal, $submission]))->assertOk();
}

it('tidak menandai ronde yang sudah ditutup sebagai berjalan', function () {
    roundPage($this, SubmissionStatus::InCopyediting, fn (Submission $s) => ReviewRound::factory()->closed()->create(['submission_id' => $s->id]))
        ->assertDontSee('Berjalan')
        ->assertDontSee('(berjalan)')
        ->assertSee('Ronde 1');
});

it('menandai hanya ronde yang masih terbuka sebagai berjalan', function () {
    roundPage($this, SubmissionStatus::InReview, function (Submission $s) {
        ReviewRound::factory()->closed()->create(['submission_id' => $s->id, 'round_number' => 1]);
        ReviewRound::factory()->create(['submission_id' => $s->id, 'round_number' => 2]);
    })
        ->assertSee('Ronde 2 (berjalan)')
        ->assertDontSee('Ronde 1 (berjalan)');
});

it('tidak menandai ronde terakhir berjalan setelah ditutup oleh keputusan', function () {
    roundPage($this, SubmissionStatus::RevisionRequired, function (Submission $s) {
        ReviewRound::factory()->closed()->create(['submission_id' => $s->id, 'round_number' => 1]);
        ReviewRound::factory()->closed()->create(['submission_id' => $s->id, 'round_number' => 2]);
    })->assertDontSee('(berjalan)');
});
