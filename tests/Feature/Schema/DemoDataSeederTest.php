<?php

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoDataSeeder::class);
});

function demoSubmission(string $title): Submission
{
    return Submission::where('title', $title)->firstOrFail();
}

it('menyiapkan riwayat review, rekomendasi, dan keputusan untuk naskah demo Fase 5-7', function () {
    $awaiting = demoSubmission('Evaluasi Jaringan Sensor Lingkungan Kota Pesisir');
    expect($awaiting->status)->toBe(SubmissionStatus::AwaitingDecision)
        ->and($awaiting->recommendations)->toHaveCount(1)
        ->and($awaiting->editorialDecisions)->toHaveCount(0)
        ->and($awaiting->reviewRounds->first()->status)->toBe('closed')
        ->and($awaiting->reviews()->where('reviews.status', 'completed')->count())->toBe(1);

    $revising = demoSubmission('Rancang Bangun Sistem Informasi Aset Daerah');
    expect($revising->editorialDecisions->first()->decision)->toBe('minor_revision')
        ->and($revising->revisions->first()->status)->toBe('awaiting_author')
        ->and($revising->revisions->first()->due_date->isFuture())->toBeTrue()
        ->and($revising->reviews()->first()->forward_to_author)->toBeTrue();

    $revised = demoSubmission('Kajian Teknologi Pengolahan Air Limbah Rumah Tangga');
    expect($revised->editorialDecisions->first()->decision)->toBe('major_revision')
        ->and($revised->revisions->first()->status)->toBe('submitted')
        ->and($revised->revisions->first()->author_response)->not->toBeEmpty()
        ->and($revised->revisions->first()->files)->toHaveCount(1);

    expect(demoSubmission('Penerapan Drone untuk Pemetaan Kawasan Kumuh')->editorialDecisions->first()->decision)->toBe('accept')
        ->and(demoSubmission('Studi Kelayakan Aplikasi Pengaduan Warga Berbasis Seluler')->editorialDecisions->first()->decision)->toBe('reject');
});

it('aman dijalankan ulang tanpa menggandakan data', function () {
    $snapshot = fn () => collect(['review_rounds', 'reviews', 'review_revisions', 'editor_recommendations', 'editorial_decisions', 'submission_revisions', 'submission_files', 'submissions'])
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all();

    $before = $snapshot();
    $this->seed(DemoDataSeeder::class);

    expect($snapshot())->toBe($before);
});

it('menampilkan halaman EIC, SE, dan author dengan data demo tanpa galat', function () {
    $eic     = User::where('email', 'eic@ojs.test')->first();
    $editor  = User::where('email', 'editor@ojs.test')->first();
    $author  = User::where('email', 'author@ojs.test')->first();
    $journal = demoSubmission('Evaluasi Jaringan Sensor Lingkungan Kota Pesisir')->journal;

    $this->actingAs($eic)->get(route('journal.editorial.decisions', $journal))->assertOk()->assertSee('Evaluasi Jaringan Sensor Lingkungan Kota Pesisir');
    $this->actingAs($eic)->get(route('journal.editorial.submissions.show', [$journal, demoSubmission('Evaluasi Jaringan Sensor Lingkungan Kota Pesisir')]))->assertOk()->assertSee('Putuskan naskah');

    $this->actingAs($editor)->get(route('journal.editorial.assigned.show', [$journal, demoSubmission('Kajian Teknologi Pengolahan Air Limbah Rumah Tangga')]))
        ->assertOk()->assertSee('Periksa revisi');
    $this->actingAs($editor)->get(route('journal.editorial.assigned.index', [$journal, 'filter' => 'revisi_diperiksa']))
        ->assertOk()->assertSee('Kajian Teknologi Pengolahan Air Limbah Rumah Tangga');

    $this->actingAs($author)->get(route('submissions.show', demoSubmission('Rancang Bangun Sistem Informasi Aset Daerah')))
        ->assertOk()->assertSee('Keputusan: Revisi minor')->assertSee('Kirim revisi')->assertSee('Reviewer 1');
    $this->actingAs($author)->get(route('submissions.show', demoSubmission('Studi Kelayakan Aplikasi Pengaduan Warga Berbasis Seluler')))
        ->assertOk()->assertSee('Keputusan: Ditolak');
});
