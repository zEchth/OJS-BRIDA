<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['name' => 'Jurnal Alfa']);
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
});

function mine(object $test, array $attributes = []): Submission
{
    return Submission::factory()->create($attributes + ['journal_id' => $test->journal->id, 'author_id' => $test->author->id]);
}

describe('daftar', function () {
    it('hanya menampilkan naskah milik sendiri dari semua jurnal', function () {
        $otherJournal = Journal::factory()->create(['name' => 'Jurnal Beta']);
        mine($this, ['title' => 'Naskah Alfa Saya']);
        Submission::factory()->create(['journal_id' => $otherJournal->id, 'author_id' => $this->author->id, 'title' => 'Naskah Beta Saya']);
        Submission::factory()->create(['title' => 'Naskah Orang Lain']);

        $this->actingAs($this->author)
            ->get(route('submissions.index'))
            ->assertOk()
            ->assertSee('Naskah Alfa Saya')
            ->assertSee('Naskah Beta Saya')
            ->assertSee('Jurnal Beta')
            ->assertDontSee('Naskah Orang Lain');
    });

    it('menampilkan ID BR, status, dan teks pengganti untuk draft tanpa judul', function () {
        $draft = mine($this, ['title' => '']);

        $this->actingAs($this->author)
            ->get(route('submissions.index'))
            ->assertSee('BR-'.$draft->id)
            ->assertSee('(Draft tanpa judul)')
            ->assertSee('Draft');
    });

    it('memfilter menurut status dan mengabaikan nilai status yang tidak dikenal', function () {
        mine($this, ['title' => 'Masih Draft']);
        mine($this, ['title' => 'Sudah Terkirim', 'status' => SubmissionStatus::Submitted]);

        $this->actingAs($this->author)->get(route('submissions.index', ['status' => 'submitted']))
            ->assertSee('Sudah Terkirim')
            ->assertDontSee('Masih Draft');

        $this->actingAs($this->author)->get(route('submissions.index', ['status' => 'ngawur']))
            ->assertOk()
            ->assertSee('Sudah Terkirim')
            ->assertSee('Masih Draft');
    });

    it('menampilkan keadaan kosong, termasuk saat filter tidak menemukan apa pun', function () {
        $this->actingAs($this->author)->get(route('submissions.index'))->assertSee('Belum ada naskah');

        mine($this);
        $this->actingAs($this->author)->get(route('submissions.index', ['status' => 'published']))
            ->assertSee('Tidak ada naskah yang cocok');
    });

    it('membagi halaman per 10 naskah dan mempertahankan filter di tautan halaman', function () {
        Submission::factory()->count(11)->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id, 'status' => SubmissionStatus::Submitted]);

        $this->actingAs($this->author)
            ->get(route('submissions.index', ['status' => 'submitted']))
            ->assertSee('Menampilkan 1–10 dari 11')
            ->assertSee('status=submitted&amp;page=2', false);
    });

    it('mengaktifkan menu Naskah dan mengarahkan tamu ke login', function () {
        $this->actingAs($this->author)->get(route('settings.profile'))->assertSee(route('submissions.index'), false);

        auth()->logout();
        $this->get(route('submissions.index'))->assertRedirect(route('login'));
    });

    it('tidak bentrok dengan /submissions/new milik wizard', function () {
        $this->actingAs($this->author)->get('/submissions/new')->assertOk()->assertSee('Pilih jurnal tujuan');
    });
});

describe('detail', function () {
    it('menampilkan metadata, penulis, dan berkas dengan tautan unduh', function () {
        $submission = mine($this, ['title' => 'Judul Detail', 'abstract' => 'Abstrak detail.', 'keywords' => ['energi', 'desa'], 'status' => SubmissionStatus::Submitted, 'submitted_at' => now()]);
        SubmissionAuthor::factory()->for($submission)->corresponding()->create(['author_name' => 'Penulis Satu']);
        $manuscript = SubmissionFile::factory()->for($submission)->create(['uploaded_by' => $this->author->id, 'file_name' => 'naskah-detail.pdf']);

        $this->actingAs($this->author)
            ->get(route('submissions.show', $submission))
            ->assertOk()
            ->assertSee('Judul Detail')
            ->assertSee('Abstrak detail.')
            ->assertSee('energi, desa')
            ->assertSee('Penulis Satu')
            ->assertSee('naskah-detail.pdf')
            ->assertSee(route('submissions.files.download', [$submission, $manuscript]), false);
    });

    it('menyembunyikan berkas dari tahap selain pengiriman', function () {
        $submission = mine($this, ['status' => SubmissionStatus::InReview]);
        SubmissionFile::factory()->for($submission)->create(['uploaded_by' => $this->author->id, 'file_name' => 'naskah-terlihat.pdf']);
        SubmissionFile::factory()->for($submission)->create(['uploaded_by' => $this->author->id, 'file_name' => 'lampiran-review-rahasia.pdf', 'file_stage' => 'review']);

        $this->actingAs($this->author)
            ->get(route('submissions.show', $submission))
            ->assertSee('naskah-terlihat.pdf')
            ->assertDontSee('lampiran-review-rahasia.pdf');
    });

    it('menjawab 403 bagi pengguna lain dan mengarahkan tamu ke login', function () {
        $submission = mine($this);

        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->get(route('submissions.show', $submission))->assertForbidden();
        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $this->journal))->get(route('submissions.show', $submission))->assertForbidden();

        auth()->logout();
        $this->get(route('submissions.show', $submission))->assertRedirect(route('login'));
    });
});

describe('melanjutkan draft', function () {
    it('mengarah ke langkah pertama yang belum lengkap', function (Closure $prepare, string $expectedRoute) {
        $draft = mine($this, ['title' => '']);
        $prepare($draft, $this);

        $this->actingAs($this->author)
            ->get(route('submissions.show', $draft))
            ->assertSee('Lanjutkan')
            ->assertSee(route($expectedRoute, $draft), false);
    })->with([
        'persyaratan belum disetujui' => [fn () => null, 'wizard.requirements'],
        'belum ada naskah utama'      => [fn ($d) => $d->update(['requirements_agreed_at' => now()]), 'wizard.upload'],
        'judul masih kosong'          => [function ($d, $t) {
            $d->update(['requirements_agreed_at' => now()]);
            SubmissionFile::factory()->for($d)->create(['uploaded_by' => $t->author->id]);
        }, 'wizard.metadata'],
        'semua terisi' => [function ($d, $t) {
            $d->update(['requirements_agreed_at' => now(), 'title' => 'Sudah berjudul']);
            SubmissionFile::factory()->for($d)->create(['uploaded_by' => $t->author->id]);
        }, 'wizard.confirm'],
    ]);

    it('tidak menawarkan Lanjutkan atau tautan wizard pada naskah yang sudah dikirim', function () {
        $submitted = mine($this, ['status' => SubmissionStatus::Submitted]);

        $this->actingAs($this->author)
            ->get(route('submissions.show', $submitted))
            ->assertDontSee('Lanjutkan')
            ->assertDontSee('/start', false)
            ->assertDontSee('Draft belum dikirim');
    });
});

describe('riwayat untuk author', function () {
    it('hanya menampilkan aksi dalam daftar putih dengan label tetap', function () {
        $submission = mine($this, ['status' => SubmissionStatus::Submitted]);

        SubmissionLog::factory()->for($submission)->create(['action' => 'submitted', 'from_status' => 'draft', 'to_status' => 'submitted']);
        foreach (['editor_assigned', 'reviewer_invited', 'review_submitted', 'recommendation_sent', 'deadline_extended', 'aksi_baru_belum_terdaftar'] as $internal) {
            SubmissionLog::factory()->for($submission)->create([
                'action'      => $internal, 'from_status' => null, 'to_status' => null,
                'description' => "RAHASIA-{$internal}",
            ]);
        }

        $this->actingAs($this->author)
            ->get(route('submissions.show', $submission))
            ->assertSee('Naskah dikirim')
            ->assertSee('Draft')
            ->assertDontSee('RAHASIA-')
            ->assertDontSee('editor_assigned')
            ->assertDontSee('reviewer_invited');
    });

    it('menampilkan deskripsi hanya untuk aksi milik author sendiri', function () {
        $submission = mine($this, ['status' => SubmissionStatus::Withdrawn]);

        SubmissionLog::factory()->for($submission)->create(['action' => 'withdrawn', 'from_status' => 'submitted', 'to_status' => 'withdrawn', 'description' => 'Alasan saya menarik.']);
        SubmissionLog::factory()->for($submission)->create(['action' => 'decision_made', 'from_status' => 'awaiting_decision', 'to_status' => 'rejected', 'description' => 'CATATAN-INTERNAL-EIC']);

        $this->actingAs($this->author)
            ->get(route('submissions.show', $submission))
            ->assertSee('Naskah ditarik')
            ->assertSee('Alasan saya menarik.')
            ->assertSee('Keputusan editorial')
            ->assertDontSee('CATATAN-INTERNAL-EIC');
    });

    it('tidak menampilkan siapa pelakunya', function () {
        $submission = mine($this, ['status' => SubmissionStatus::Submitted]);
        $editor     = userWithRole(RoleSlug::Eic, $this->journal);
        $editor->update(['name' => 'Nama Editor Rahasia']);
        SubmissionLog::factory()->for($submission)->create(['action' => 'desk_rejected', 'user_id' => $editor->id, 'from_status' => 'submitted', 'to_status' => 'desk_rejected']);

        $this->actingAs($this->author)
            ->get(route('submissions.show', $submission))
            ->assertSee('Ditolak pada tahap screening')
            ->assertDontSee('Nama Editor Rahasia');
    });
});

it('menautkan layar sukses ke Naskah', function () {
    $submitted = mine($this, ['status' => SubmissionStatus::Submitted]);

    $this->actingAs($this->author)
        ->get(route('wizard.done', $submitted))
        ->assertSee('Ke Naskah')
        ->assertSee(route('submissions.index'), false);
});

it('tidak menampilkan nama jurnal di header halaman Author, tetapi tetap untuk peran lain', function () {
    $this->actingAs($this->author)
        ->get(route('submissions.index'))
        ->assertSee('Naskah')
        ->assertDontSee('Naskah Saya')
        ->assertDontSee('Jurnal Alfa');

    $editor = userWithRole(RoleSlug::SectionEditor, $this->journal);

    $this->actingAs($editor)
        ->get(route('journal.editorial.assigned.index', $this->journal))
        ->assertSee('Jurnal Alfa');
});

it('mengarahkan dasbor author ke Naskah dan tidak menampilkan menu Dasbor', function () {
    $this->actingAs($this->author)->get(route('dashboard'))->assertRedirect(route('submissions.index'));

    $this->actingAs($this->author)
        ->get(route('submissions.index'))
        ->assertDontSee(route('dashboard'), false);
});

it('menampilkan kartu ringkasan naskah di halaman Naskah', function () {
    mine($this, ['status' => SubmissionStatus::InReview]);
    mine($this, ['status' => SubmissionStatus::RevisionRequired]);
    mine($this, ['status' => SubmissionStatus::Published]);
    Submission::factory()->create(['status' => SubmissionStatus::Published]);

    $response = $this->actingAs($this->author)->get(route('submissions.index'))->assertOk();
    $stats    = collect($response->viewData('stats'))->keyBy('label');

    expect($stats['Total Naskah']['value'])->toBe(3)
        ->and($stats['Dalam Review']['value'])->toBe(1)
        ->and($stats['Perlu Revisi']['value'])->toBe(1)
        ->and($stats['Terbit']['value'])->toBe(1);
});

it('menghitung naskah yang dikembalikan editor di kartu Perlu Revisi dan menampilkannya lewat filter yang sama', function () {
    mine($this, ['status' => SubmissionStatus::RevisionRequired, 'title' => 'Perlu revisi reviewer']);
    mine($this, ['status' => SubmissionStatus::ReturnedForFix, 'title' => 'Dikembalikan editor']);
    mine($this, ['status' => SubmissionStatus::InReview, 'title' => 'Sedang direview']);
    Submission::factory()->create(['status' => SubmissionStatus::ReturnedForFix, 'title' => 'Milik orang lain']);

    $card = collect($this->actingAs($this->author)->get(route('submissions.index'))->viewData('stats'))->firstWhere('label', 'Perlu Revisi');

    expect($card['value'])->toBe(2)
        ->and($card['tone'])->toBe('warn')
        ->and($card['href'])->toBe(route('submissions.index', ['status' => 'perlu_revisi']));

    $this->get($card['href'])
        ->assertOk()
        ->assertSee('Status: Perlu revisi atau perbaikan')
        ->assertViewHas('submissions', fn ($list) => $list->pluck('title')->sort()->values()->all() === ['Dikembalikan editor', 'Perlu revisi reviewer']);

    // Filter tetap terpilih saat dipadukan dengan pencarian
    $this->get(route('submissions.index', ['status' => 'perlu_revisi', 'q' => 'editor']))
        ->assertViewHas('status', 'perlu_revisi')
        ->assertViewHas('submissions', fn ($list) => $list->pluck('title')->all() === ['Dikembalikan editor']);

    $this->get(route('submissions.index', ['status' => 'ngawur']))->assertViewHas('status', null)->assertViewHas('submissions', fn ($list) => $list->total() === 3);
});

describe('filter jurnal', function () {
    beforeEach(function () {
        $this->beta = Journal::factory()->create(['name' => 'Jurnal Beta']);
        mine($this, ['title' => 'Naskah Alfa', 'status' => SubmissionStatus::Submitted]);
        mine($this, ['title' => 'Naskah Beta Kirim', 'journal_id' => $this->beta->id, 'status' => SubmissionStatus::Submitted]);
        mine($this, ['title' => 'Naskah Beta Draft', 'journal_id' => $this->beta->id]);
    });

    $titles = fn ($list) => $list->pluck('title')->sort()->values()->all();

    it('menawarkan hanya jurnal yang memuat naskah author', function () {
        Submission::factory()->create(['journal_id' => Journal::factory()->create(['name' => 'Jurnal Orang Lain'])->id]);

        $this->actingAs($this->author)->get(route('submissions.index'))
            ->assertViewHas('journals', [$this->journal->slug => 'Jurnal Alfa', $this->beta->slug => 'Jurnal Beta'])
            ->assertSee('Semua jurnal');
    });

    it('menyaring menurut jurnal dan bisa dipadukan dengan status dan pencarian', function () use ($titles) {
        $this->actingAs($this->author)->get(route('submissions.index', ['jurnal' => $this->beta->slug]))
            ->assertSee('Jurnal: Jurnal Beta')
            ->assertViewHas('submissions', fn ($list) => $titles($list) === ['Naskah Beta Draft', 'Naskah Beta Kirim']);

        $this->get(route('submissions.index', ['jurnal' => $this->beta->slug, 'status' => 'submitted', 'q' => 'Naskah']))
            ->assertViewHas('submissions', fn ($list) => $titles($list) === ['Naskah Beta Kirim']);
    });

    it('mengabaikan jurnal yang tidak dikenal atau tanpa naskah author', function () {
        $foreign = Journal::factory()->create();
        Submission::factory()->create(['journal_id' => $foreign->id, 'title' => 'Milik Orang Lain']);

        foreach (['ngawur', $foreign->slug] as $slug) {
            $this->actingAs($this->author)->get(route('submissions.index', ['jurnal' => $slug]))
                ->assertViewHas('journal', null)
                ->assertViewHas('submissions', fn ($list) => $list->total() === 3)
                ->assertDontSee('Milik Orang Lain');
        }
    });
});

describe('pencarian', function () {
    it('mencari naskah sendiri berdasarkan judul atau ID', function () {
        $alfa = mine($this, ['title' => 'Kajian Irigasi Sawah']);
        mine($this, ['title' => 'Analisis Tenun Ikat']);
        Submission::factory()->create(['title' => 'Irigasi Milik Orang Lain']);

        $this->actingAs($this->author)
            ->get(route('submissions.index', ['q' => 'irigasi']))
            ->assertOk()
            ->assertSee('Kajian Irigasi Sawah')
            ->assertDontSee('Analisis Tenun Ikat')
            ->assertDontSee('Irigasi Milik Orang Lain');

        $this->actingAs($this->author)
            ->get(route('submissions.index', ['q' => 'BR-'.$alfa->id]))
            ->assertSee('Kajian Irigasi Sawah')
            ->assertDontSee('Analisis Tenun Ikat');
    });

    it('menggabungkan pencarian dengan filter status dan menampilkan pesan bila tidak ada hasil', function () {
        mine($this, ['title' => 'Kajian Irigasi Sawah', 'status' => SubmissionStatus::Submitted]);

        $this->actingAs($this->author)
            ->get(route('submissions.index', ['q' => 'irigasi', 'status' => 'published']))
            ->assertOk()
            ->assertSee('Tidak ada naskah yang cocok')
            ->assertDontSee('Kajian Irigasi Sawah');
    });
});
