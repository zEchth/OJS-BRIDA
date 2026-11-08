<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;
use App\Models\UserNotification;
use App\Services\SubmissionNotifier;
use App\Support\SubmissionProgress;
use App\Support\Wita;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->issue   = Issue::factory()->create(['journal_id' => $this->journal->id]);
});

/** Artikel siap terbit yang sudah ditempatkan di edisi. */
function placedArticle(object $test, ?Issue $issue = null, array $attributes = [], bool $galley = true): Submission
{
    $issue ??= $test->issue;
    $submission = Submission::factory()->submitted()->create($attributes + [
        'journal_id' => $test->journal->id,
        'status'     => $issue->status === Issue::STATUS_SCHEDULED ? SubmissionStatus::Scheduled : SubmissionStatus::InProduction,
    ]);
    $galley && ProductionFile::factory()->create(['submission_id' => $submission->id]);
    ProductionProof::factory()->approved()->create(['submission_id' => $submission->id]);
    ArticleMetadata::factory()->create(['submission_id' => $submission->id]);
    IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id, 'sequence' => $issue->articles()->count() + 1]);

    return $submission;
}

function releaseUrl(object $test, string $name, ?Issue $issue = null): string
{
    return route("journal.editorial.issues.{$name}", [$test->journal, $issue ?? $test->issue]);
}

function tomorrowWita(): string
{
    return Carbon::now(Wita::TIMEZONE)->addDay()->toDateString();
}

it('menjadwalkan edisi dan semua artikelnya dalam satu langkah dengan log dan notifikasi author', function () {
    $a = placedArticle($this);
    $b = placedArticle($this);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'schedule'), ['scheduled_for' => tomorrowWita()])
        ->assertRedirect(releaseUrl($this, 'show'))->assertSessionHasNoErrors();

    $issue = $this->issue->fresh();

    expect($issue->status)->toBe(Issue::STATUS_SCHEDULED)
        ->and($issue->published_at->setTimezone(Wita::TIMEZONE)->toDateString())->toBe(tomorrowWita())
        ->and($issue->published_at->setTimezone(Wita::TIMEZONE)->format('H:i'))->toBe('00:00');

    foreach ([$a, $b] as $submission) {
        expect($submission->fresh()->status)->toBe(SubmissionStatus::Scheduled);
        $this->assertDatabaseHas('submission_logs', ['submission_id' => $submission->id, 'action' => 'scheduled', 'from_status' => 'in_production', 'to_status' => 'scheduled', 'user_id' => $this->eic->id]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $submission->author_id, 'submission_id' => $submission->id, 'type' => 'article_scheduled']);
    }
});

it('mengizinkan tanggal hari ini menurut WITA tetapi menolak yang lewat atau kosong', function () {
    placedArticle($this);
    $today = Carbon::now(Wita::TIMEZONE)->toDateString();

    $this->actingAs($this->eic)->post(releaseUrl($this, 'schedule'), ['scheduled_for' => Carbon::now(Wita::TIMEZONE)->subDay()->toDateString()])->assertSessionHasErrors('scheduled_for');
    $this->actingAs($this->eic)->post(releaseUrl($this, 'schedule'), [])->assertSessionHasErrors('scheduled_for');
    $this->actingAs($this->eic)->post(releaseUrl($this, 'schedule'), ['scheduled_for' => 'bukan-tanggal'])->assertSessionHasErrors('scheduled_for');
    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_DRAFT);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'schedule'), ['scheduled_for' => $today])->assertSessionHasNoErrors();
    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_SCHEDULED);
});

it('menolak menjadwalkan atau menerbitkan edisi kosong', function () {
    $this->actingAs($this->eic)->post(releaseUrl($this, 'schedule'), ['scheduled_for' => tomorrowWita()])->assertSessionHasErrors('issue');
    $this->actingAs($this->eic)->post(releaseUrl($this, 'publish'))->assertSessionHasErrors('issue');

    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_DRAFT)
        ->and(session('errors')->first('issue'))->toContain('masih kosong');
});

it('menolak seluruh edisi bila ada artikel tanpa galley dan menyebut artikelnya', function () {
    $ok  = placedArticle($this);
    $bad = placedArticle($this, null, [], galley: false);

    foreach (['schedule' => ['scheduled_for' => tomorrowWita()], 'publish' => []] as $action => $payload) {
        $this->actingAs($this->eic)->post(releaseUrl($this, $action), $payload)->assertSessionHasErrors('issue');
        expect(session('errors')->first('issue'))->toContain($bad->display_id)->toContain('galley PDF');
    }

    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_DRAFT)
        ->and($ok->fresh()->status)->toBe(SubmissionStatus::InProduction)
        ->and($bad->fresh()->status)->toBe(SubmissionStatus::InProduction);
});

it('menolak bila ada artikel yang tidak lagi di production', function () {
    placedArticle($this);
    $withdrawn = placedArticle($this, null, ['status' => SubmissionStatus::Withdrawn]);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'publish'))->assertSessionHasErrors('issue');

    expect(session('errors')->first('issue'))->toContain($withdrawn->display_id)->and($this->issue->fresh()->status)->toBe(Issue::STATUS_DRAFT);
});

it('menolak EIC menjadwalkan atau menerbitkan edisi yang memuat naskah yang ia tulis', function () {
    placedArticle($this);
    placedArticle($this, null, ['author_id' => $this->eic->id]);
    $co = placedArticle($this);
    SubmissionAuthor::factory()->create(['submission_id' => $co->id, 'user_id' => $this->eic->id]);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'publish'))->assertSessionHasErrors('issue');
    expect(session('errors')->first('issue'))->toContain('EIC lain');

    $otherEic = userWithRole(RoleSlug::Eic, $this->journal);
    $this->actingAs($otherEic)->post(releaseUrl($this, 'publish'))->assertSessionHasNoErrors();
    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED);
});

it('menerbitkan edisi draf sekarang: edisi dan artikel terbit dengan tanggal, log, dan notifikasi', function () {
    $a = placedArticle($this);
    $b = placedArticle($this);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'publish'))->assertRedirect(releaseUrl($this, 'show'))->assertSessionHasNoErrors();

    $issue = $this->issue->fresh();
    expect($issue->status)->toBe(Issue::STATUS_PUBLISHED)->and($issue->published_at)->not->toBeNull()
        ->and($issue->published_at->diffInSeconds(now(), true))->toBeLessThan(30);

    foreach ([$a, $b] as $submission) {
        $fresh = $submission->fresh();
        expect($fresh->status)->toBe(SubmissionStatus::Published)
            ->and($fresh->published_at->equalTo($issue->published_at))->toBeTrue()
            ->and($fresh->current_stage)->toBeNull()
            ->and($fresh->due_at)->toBeNull();
        $this->assertDatabaseHas('submission_logs', ['submission_id' => $submission->id, 'action' => 'published', 'from_status' => 'in_production', 'to_status' => 'published']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $submission->author_id, 'type' => 'published']);
    }
});

it('menerbitkan edisi terjadwal dan memajukan progress author', function () {
    $this->issue->update(['status' => Issue::STATUS_SCHEDULED, 'published_at' => now()->addWeek()]);
    $article = placedArticle($this);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'publish'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('submission_logs', ['submission_id' => $article->id, 'action' => 'published', 'from_status' => 'scheduled', 'to_status' => 'published']);

    $current = collect(SubmissionProgress::for($article->fresh())['stages'])->firstWhere('state', 'current');
    expect($current['key'])->toBe('published');

    $this->actingAs($article->author)->get(route('submissions.show', $article))->assertOk()->assertSee('Terbit');
});

it('hanya menerbitkan sekali bila dikirim dua kali berturut-turut', function () {
    placedArticle($this);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'publish'))->assertSessionHasNoErrors();
    $this->actingAs($this->eic)->post(releaseUrl($this, 'publish'))->assertForbidden();

    expect(UserNotification::where('type', 'published')->count())->toBe(1);
    expect(SubmissionLog::where('action', 'published')->count())->toBe(1);
});

it('membatalkan semua perubahan bila terjadi kegagalan di tengah penerbitan', function () {
    $a = placedArticle($this);
    $b = placedArticle($this);

    $this->mock(SubmissionNotifier::class, function ($mock) {
        $mock->shouldReceive('articlePublished')->once()->andReturnNull();
        $mock->shouldReceive('articlePublished')->once()->andThrow(new RuntimeException('gagal kirim notifikasi'));
    });

    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs($this->eic)->post(releaseUrl($this, 'publish')))->toThrow(RuntimeException::class);

    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_DRAFT)
        ->and($a->fresh()->status)->toBe(SubmissionStatus::InProduction)
        ->and($b->fresh()->status)->toBe(SubmissionStatus::InProduction)
        ->and(SubmissionLog::where('action', 'published')->count())->toBe(0);
});

it('membatalkan jadwal: edisi kembali draf dan artikel kembali ke production', function () {
    $this->issue->update(['status' => Issue::STATUS_SCHEDULED, 'published_at' => now()->addWeek()]);
    $article = placedArticle($this);

    $this->actingAs($this->eic)->post(releaseUrl($this, 'unschedule'))->assertSessionHasNoErrors();

    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_DRAFT)->and($this->issue->fresh()->published_at)->toBeNull()
        ->and($article->fresh()->status)->toBe(SubmissionStatus::InProduction);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $article->id, 'action' => 'unscheduled', 'from_status' => 'scheduled', 'to_status' => 'in_production']);
});

it('menolak aksi rilis pada status edisi yang tidak sesuai', function () {
    placedArticle($this);

    // Jadwalkan hanya untuk draf; batalkan hanya untuk terjadwal; terbitkan untuk draf atau terjadwal
    $this->actingAs($this->eic)->post(releaseUrl($this, 'unschedule'))->assertForbidden();

    $scheduled = Issue::factory()->scheduled()->create(['journal_id' => $this->journal->id]);
    $this->actingAs($this->eic)->post(releaseUrl($this, 'schedule', $scheduled), ['scheduled_for' => tomorrowWita()])->assertForbidden();

    foreach (['published', 'archived'] as $state) {
        $issue = Issue::factory()->{$state}()->create(['journal_id' => $this->journal->id]);
        foreach (['schedule', 'publish', 'unschedule'] as $action) {
            $this->actingAs($this->eic)->post(releaseUrl($this, $action, $issue), ['scheduled_for' => tomorrowWita()])->assertForbidden();
        }
    }
});

it('menolak peran lain dan EIC jurnal lain untuk semua aksi rilis', function (string $actor) {
    placedArticle($this);
    $user = match ($actor) {
        'section-editor'    => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'journal-admin'     => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'copy-editor'       => userWithRole(RoleSlug::CopyEditor, $this->journal),
        'author'            => userWithRole(RoleSlug::Author, $this->journal),
        'eic-other-journal' => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    foreach (['schedule', 'publish', 'unschedule'] as $action) {
        $this->actingAs($user)->post(releaseUrl($this, $action), ['scheduled_for' => tomorrowWita()])->assertForbidden();
    }

    expect($this->issue->fresh()->status)->toBe(Issue::STATUS_DRAFT);
})->with(['section-editor', 'journal-admin', 'copy-editor', 'author', 'eic-other-journal']);

it('menampilkan tombol rilis sesuai status edisi', function () {
    placedArticle($this);
    $url = releaseUrl($this, 'show');

    $this->actingAs($this->eic)->get($url)->assertOk()->assertSee('Jadwalkan')->assertSee('Terbitkan sekarang')->assertDontSee('Batalkan jadwal');

    $this->issue->update(['status' => Issue::STATUS_SCHEDULED, 'published_at' => now()->addWeek()]);
    $this->actingAs($this->eic)->get($url)->assertSee('Terbitkan sekarang')->assertSee('Batalkan jadwal')->assertDontSee('Tanggal terbit');

    $this->issue->update(['status' => Issue::STATUS_PUBLISHED]);
    $this->actingAs($this->eic)->get($url)->assertDontSee('Terbitkan sekarang')->assertDontSee('Batalkan jadwal');
});

it('mengizinkan penerbitan langsung dari production sebagai transisi sah', function () {
    expect(SubmissionStatus::InProduction->canTransitionTo(SubmissionStatus::Published))->toBeTrue();
});
