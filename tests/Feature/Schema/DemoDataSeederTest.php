<?php

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\JournalAccreditation;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
    $snapshot = fn () => collect(['review_rounds', 'reviews', 'review_revisions', 'editor_recommendations', 'editorial_decisions', 'submission_revisions', 'submission_files', 'submissions', 'submission_authors', 'production_files', 'issues', 'issue_articles', 'article_metadata', 'copyediting', 'submission_logs', 'user_notifications'])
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

it('menyiapkan naskah demo di tiap tahap Fase 8', function () {
    $waiting = demoSubmission('Evaluasi Efektivitas Sistem Informasi Perizinan Daerah');
    expect($waiting->status)->toBe(SubmissionStatus::InCopyediting)
        ->and($waiting->copyediting->phase())->toBe('awaiting_author');

    $ready = demoSubmission('Integrasi Data Spasial untuk Perencanaan Tata Ruang Kota');
    expect($ready->status)->toBe(SubmissionStatus::InProduction)
        ->and($ready->productionFiles)->toHaveCount(1)
        ->and($ready->issueArticle->issue->status)->toBe('draft');

    expect(demoSubmission('Pemodelan Genangan Banjir Perkotaan Berbasis Data Satelit')->productionFiles)->toHaveCount(0);

    $published = demoSubmission('Pemetaan Risiko Banjir Rob di Kawasan Pesisir Makassar dengan Sistem Informasi Geografis');
    expect($published->status)->toBe(SubmissionStatus::Published)
        ->and($published->issueArticle->issue->status)->toBe('published')
        ->and($published->contributors)->toHaveCount(2)
        ->and($published->publicGalleys)->toHaveCount(1)
        ->and($published->metadata->doi)->not->toBeNull();

    $stopped = demoSubmission('Sistem Pelaporan Kerusakan Jalan Berbasis Aplikasi Seluler');
    expect($stopped->status)->toBe(SubmissionStatus::Withdrawn)
        ->and($stopped->copyediting->status)->toBe('cancelled')
        ->and(DB::table('submission_logs')->where('submission_id', $stopped->id)->where('action', 'terminated')->exists())->toBeTrue();
});

it('menampilkan data demo di halaman publik, pencarian, dan halaman Fase 8 tanpa galat', function () {
    $published = demoSubmission('Pemetaan Risiko Banjir Rob di Kawasan Pesisir Makassar dengan Sistem Informasi Geografis');
    $journal   = $published->journal;
    $issue     = $published->issueArticle->issue;

    $this->get(route('journal.home', $journal))->assertOk()->assertSee('Current Issue:');
    $this->get(route('journal.archive', $journal))->assertOk()->assertSee('Vol. 1 No. 1 (2026)')->assertSee('Vol. 1 No. 2 (2026)');
    $this->get(route('journal.issue', [$journal, $issue]))->assertOk()->assertSee($published->title)->assertSee('1–12');
    $this->get(route('journal.article', [$journal, $published->id]))->assertOk()->assertSee('Nur Aisyah')->assertSee('citation_author', false);
    $this->get(route('portal', ['type' => 'penulis', 'q' => 'Aisyah']))->assertOk()->assertSee($published->title);
    $this->get(route('portal', ['type' => 'artikel', 'q' => 'banjir']))->assertOk()->assertSee($published->title);

    $this->get(route('journal.article', [$journal, demoSubmission('Integrasi Data Spasial untuk Perencanaan Tata Ruang Kota')->id]))->assertNotFound();
    $this->get(route('journal.article', [$journal, demoSubmission('Sistem Pelaporan Kerusakan Jalan Berbasis Aplikasi Seluler')->id]))->assertNotFound();

    $eic   = User::where('email', 'eic@ojs.test')->first();
    $admin = User::where('email', 'admin.jurnal@ojs.test')->first() ?? User::whereHas('journalRoles.role', fn ($q) => $q->where('slug', 'journal_admin'))->first();
    $this->actingAs($eic)->get(route('journal.editorial.issues.index', $journal))->assertOk();
    $this->actingAs($eic)->get(route('journal.editorial.submissions.show', [$journal, demoSubmission('Integrasi Data Spasial untuk Perencanaan Tata Ruang Kota')]))->assertOk()->assertSee('Hentikan naskah');
    $this->actingAs($admin)->get(route('journal.manage.accepted.index', $journal))->assertOk()->assertSee('Evaluasi Efektivitas Sistem Informasi Perizinan Daerah');
});

it('menyiapkan data demo Fase 9 yang diproses perintah terjadwal', function () {
    Mail::fake();

    $expired = demoSubmission('Pemantauan Kualitas Udara Perkotaan dengan Sensor Berbiaya Rendah');
    $late    = demoSubmission('Optimasi Rute Pengangkutan Sampah Kota dengan Algoritma Genetika');
    $due     = demoSubmission('Pemanfaatan Citra Satelit untuk Pemantauan Tutupan Mangrove');
    $stale   = demoSubmission('Rancangan Awal Sistem Informasi Arsip Digital Daerah');

    expect(DB::table('deadline_extensions')->count())->toBe(1);

    $this->artisan('reviews:cancel-expired-invitations')->assertSuccessful();
    expect($expired->reviews()->first()->status)->toBe('cancelled');

    $this->artisan('reminders:send-deadline')->assertSuccessful();
    $reviewer = User::where('email', 'reviewer@ojs.test')->first();
    expect(DB::table('reminder_logs')->where('submission_id', $late->id)->where('user_id', $reviewer->id)->where('reminder_type', 'overdue')->exists())->toBeTrue();

    $this->artisan('issues:publish-due')->assertSuccessful();
    expect($due->fresh()->status)->toBe(SubmissionStatus::Published);

    $this->artisan('drafts:cleanup')->assertSuccessful();
    expect($stale->fresh()->draft_warned_at)->not->toBeNull();
});

it('menyiapkan contoh status akreditasi dan pengingatnya, tanpa menggandakan saat dijalankan ulang', function () {
    Mail::fake();

    $status = fn (string $slug) => Journal::where('slug', $slug)->firstOrFail()->latestAccreditation->status();

    expect($status('jurnal-riset-teknologi-daerah'))->toBe('valid')
        ->and($status('journal-of-sustainable-ecology'))->toBe('expiring')
        ->and($status('jurnal-kebijakan-daerah'))->toBe('expired')
        ->and($status('jurnal-pendidikan-ipa-indonesia'))->toBe('incomplete');

    $before = JournalAccreditation::count();
    $this->seed(DemoDataSeeder::class);
    expect(JournalAccreditation::count())->toBe($before);

    $this->artisan('accreditation:send-expiry-reminders')->assertSuccessful();

    $types = UserNotification::whereIn('type', ['accreditation_expiring', 'accreditation_expired'])->pluck('type')->unique()->sort()->values()->all();

    expect($types)->toBe(['accreditation_expired', 'accreditation_expiring']);
});
