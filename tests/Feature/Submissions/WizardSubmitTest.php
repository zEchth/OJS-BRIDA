<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\UserJournalRole;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Carbon::setTestNow('2026-11-10 09:00:00');

    $this->journal = Journal::factory()->create();
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
    $this->draft   = completeDraft($this->journal, $this->author);
});

afterEach(fn () => Carbon::setTestNow());

/** Draft yang memenuhi semua syarat kirim. */
function completeDraft(Journal $journal, $author): Submission
{
    $draft = Submission::factory()->create([
        'journal_id'             => $journal->id,
        'author_id'              => $author->id,
        'title'                  => 'Mikrohidro untuk Desa',
        'abstract'               => 'Abstrak lengkap.',
        'keywords'               => ['energi', 'desa', 'mikrohidro'],
        'requirements_agreed_at' => now(),
        'requirements_snapshot'  => [['content' => 'Naskah orisinal', 'is_required' => true]],
    ]);
    SubmissionFile::factory()->for($draft)->create(['uploaded_by' => $author->id]);
    $draft->ensureSubmitterContributor();

    return $draft;
}

function setScreeningDeadline(Journal $journal, int $days, bool $active = true): void
{
    DB::table('journal_stage_deadlines')->insert([
        'journal_id'           => $journal->id, 'stage' => 'screening', 'duration_days' => $days,
        'reminder_days_before' => 3, 'overdue_reminder_every_days' => 2, 'is_active' => $active,
        'created_at'           => now(), 'updated_at' => now(),
    ]);
}

function finish(object $test, Submission $submission, $as = null)
{
    return $test->actingAs($as ?? $submission->author)->post(route('wizard.submit', $submission));
}

describe('mengirim naskah lengkap', function () {
    it('mengubah status, mengisi tahap Screening dan tenggat, serta menulis satu log', function () {
        setScreeningDeadline($this->journal, 5);

        finish($this, $this->draft)->assertRedirect(route('wizard.done', $this->draft));

        $draft = $this->draft->fresh();

        expect($draft->status)->toBe(SubmissionStatus::Submitted)
            ->and($draft->current_stage)->toBe('screening')
            ->and($draft->stage_entered_at->toDateTimeString())->toBe('2026-11-10 09:00:00')
            ->and($draft->submitted_at->toDateTimeString())->toBe('2026-11-10 09:00:00')
            ->and($draft->due_at->toDateTimeString())->toBe('2026-11-15 09:00:00');

        $log = SubmissionLog::sole();
        expect($log->submission_id)->toBe($draft->id)
            ->and($log->user_id)->toBe($this->author->id)
            ->and($log->action)->toBe('submitted')
            ->and($log->from_status)->toBe('draft')
            ->and($log->to_status)->toBe('submitted');
    });

    it('memakai durasi bawaan 3 hari bila baris tenggat Screening tidak ada', function () {
        finish($this, $this->draft);

        expect($this->draft->fresh()->due_at->toDateTimeString())->toBe('2026-11-13 09:00:00');
    });

    it('tidak mengisi tenggat bila tahap Screening dinonaktifkan, namun tetap terkirim', function () {
        setScreeningDeadline($this->journal, 5, active: false);

        finish($this, $this->draft)->assertRedirect(route('wizard.done', $this->draft));

        $draft = $this->draft->fresh();
        expect($draft->status)->toBe(SubmissionStatus::Submitted)
            ->and($draft->current_stage)->toBe('screening')
            ->and($draft->due_at)->toBeNull();
    });

    it('menampilkan layar sukses dengan nomor BR dan tombol berikutnya', function () {
        finish($this, $this->draft);

        $this->actingAs($this->author)
            ->get(route('wizard.done', $this->draft))
            ->assertOk()
            ->assertSee($this->draft->display_id)
            ->assertSee('Apa yang terjadi selanjutnya?');
    });

    it('menampilkan ringkasan dan badge Siap dikirim sebelum dikirim', function () {
        $this->actingAs($this->author)
            ->get(route('wizard.confirm', $this->draft))
            ->assertOk()
            ->assertSee('Siap dikirim')
            ->assertSee('Mikrohidro untuk Desa')
            ->assertSee('Naskah orisinal');
    });
});

describe('menolak naskah yang belum siap', function () {
    it('menolak tiap penghalang tanpa mengubah naskah dan tanpa log', function (Closure $break) {
        $break($this->draft, $this->journal, $this->author);

        finish($this, $this->draft)->assertRedirect(route('wizard.confirm', $this->draft))->assertSessionHasErrors('submit');

        expect($this->draft->fresh()->status)->toBe(SubmissionStatus::Draft)
            ->and($this->draft->fresh()->submitted_at)->toBeNull()
            ->and($this->draft->fresh()->current_stage)->toBeNull()
            ->and(SubmissionLog::count())->toBe(0);
    })->with([
        'persyaratan belum disetujui' => [fn ($d) => $d->update(['requirements_agreed_at' => null])],
        'tanpa naskah utama'          => [fn ($d) => $d->files()->delete()],
        'judul kosong'                => [fn ($d) => $d->update(['title' => ''])],
        'abstrak kosong'              => [fn ($d) => $d->update(['abstract' => '  '])],
        'kata kunci kurang dari 3'    => [fn ($d) => $d->update(['keywords' => ['a', 'b']])],
        'tanpa kata kunci'            => [fn ($d) => $d->update(['keywords' => null])],
        'kata kunci lebih dari 8'     => [fn ($d) => $d->update(['keywords' => range(1, 9)])],
        'tanpa penulis'               => [fn ($d) => $d->contributors()->delete()],
        'tanpa penulis korespondensi' => [fn ($d) => $d->contributors()->update(['is_corresponding' => false])],
        'dua penulis korespondensi'   => [function ($d) {
            SubmissionAuthor::factory()->for($d)->corresponding()->create(['author_order' => 2]);
        }],
        'jurnal tidak aktif'           => [fn ($d, $j) => $j->update(['status' => Journal::STATUS_ARCHIVED])],
        'jurnal tidak menerima naskah' => [fn ($d, $j) => $j->update(['accepting_submissions' => false])],
        'peran Author dinonaktifkan'   => [fn ($d, $j, $a) => UserJournalRole::where('user_id', $a->id)->update(['status' => 'inactive'])],
        'peran Author dicabut'         => [fn ($d, $j, $a) => UserJournalRole::where('user_id', $a->id)->delete()],
        'seksi dinonaktifkan'          => [fn ($d) => Section::whereKey($d->section_id)->update(['is_active' => false])],
        'jenis naskah dinonaktifkan'   => [fn ($d) => ManuscriptType::whereKey($d->manuscript_type_id)->update(['is_active' => false])],
    ]);

    it('menampilkan hal yang kurang di halaman Konfirmasi dengan tautan perbaikan', function () {
        $this->draft->update(['abstract' => null, 'keywords' => ['a']]);

        $this->actingAs($this->author)
            ->get(route('wizard.confirm', $this->draft))
            ->assertOk()
            ->assertSee('Belum lengkap')
            ->assertSee('Abstrak belum diisi.')
            ->assertSee('Kata kunci harus 3 sampai 8 butir (saat ini 1).')
            ->assertSee(route('wizard.metadata', $this->draft), false);
    });
});

describe('pengiriman ganda', function () {
    it('tidak membuat transisi atau log kedua saat dikirim dua kali', function () {
        finish($this, $this->draft)->assertRedirect(route('wizard.done', $this->draft));
        $submittedAt = $this->draft->fresh()->submitted_at;

        Carbon::setTestNow('2026-11-10 09:05:00');
        finish($this, $this->draft)->assertRedirect(route('wizard.done', $this->draft));

        expect(SubmissionLog::count())->toBe(1)
            ->and($this->draft->fresh()->submitted_at->equalTo($submittedAt))->toBeTrue();
    });
});

describe('urutan langkah dan otorisasi', function () {
    it('mengunci semua langkah wizard setelah dikirim', function () {
        finish($this, $this->draft);

        foreach (['wizard.edit', 'wizard.requirements', 'wizard.upload', 'wizard.metadata', 'wizard.confirm'] as $route) {
            $this->actingAs($this->author)->get(route($route, $this->draft))->assertForbidden();
        }
    });

    it('mengarahkan layar sukses ke Konfirmasi selama masih draft', function () {
        $this->actingAs($this->author)->get(route('wizard.done', $this->draft))->assertRedirect(route('wizard.confirm', $this->draft));
    });

    it('menjawab 403 bagi pengguna lain dan tidak mengubah naskah', function () {
        $stranger = userWithRole(RoleSlug::Author, $this->journal);

        finish($this, $this->draft, $stranger)->assertForbidden();
        $this->actingAs($stranger)->get(route('wizard.confirm', $this->draft))->assertForbidden();
        $this->actingAs($stranger)->get(route('wizard.done', $this->draft))->assertForbidden();

        expect($this->draft->fresh()->status)->toBe(SubmissionStatus::Draft)->and(SubmissionLog::count())->toBe(0);
    });

    it('mengarahkan tamu ke login', function () {
        $this->post(route('wizard.submit', $this->draft))->assertRedirect(route('login'));
    });
});
