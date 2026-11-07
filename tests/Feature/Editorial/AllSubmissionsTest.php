<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

function allUrl(object $test, array $query = []): string
{
    return route('journal.editorial.submissions.index', [$test->journal] + $query);
}

function inJournal(object $test, SubmissionStatus $status, array $attributes = []): Submission
{
    return Submission::factory()->create($attributes + ['journal_id' => $test->journal->id, 'status' => $status]);
}

describe('daftar', function () {
    it('menampilkan semua status selain draft dari jurnal ini saja', function () {
        foreach (SubmissionStatus::cases() as $status) {
            inJournal($this, $status, ['title' => 'Naskah '.$status->value]);
        }
        Submission::factory()->submitted()->create(['title' => 'Naskah jurnal lain']);

        // 12 status non-draft: 10 di halaman 1, 2 di halaman 2; draft dan jurnal lain tidak ikut
        $this->actingAs($this->eic)->get(allUrl($this))
            ->assertOk()
            ->assertSee('Menampilkan 1–10 dari 12')
            ->assertDontSee('Naskah draft')
            ->assertDontSee('Naskah jurnal lain');
    });

    it('menampilkan ID, author, seksi, Section Editor, dan status', function () {
        $editor     = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $submission = inJournal($this, SubmissionStatus::InReview, ['section_editor_id' => $editor->id]);

        $this->actingAs($this->eic)->get(allUrl($this))
            ->assertSee('BR-'.$submission->id)
            ->assertSee($submission->author->name)
            ->assertSee($submission->section->name)
            ->assertSee($editor->name)
            ->assertSee('Dalam review');
    });

    it('menaut ke detail editorial', function () {
        $submission = inJournal($this, SubmissionStatus::Rejected);

        $this->actingAs($this->eic)->get(allUrl($this))
            ->assertSee(route('journal.editorial.submissions.show', [$this->journal, $submission]), false);
    });

    it('mengurutkan dari yang terbaru diperbarui', function () {
        inJournal($this, SubmissionStatus::Rejected, ['title' => 'Lama', 'updated_at' => now()->subDays(3)]);
        inJournal($this, SubmissionStatus::Rejected, ['title' => 'Baru', 'updated_at' => now()]);

        $this->actingAs($this->eic)->get(allUrl($this))->assertSeeInOrder(['Baru', 'Lama']);
    });

    it('memfilter status dan mengabaikan draft atau nilai tak dikenal', function () {
        inJournal($this, SubmissionStatus::InReview, ['title' => 'Sedang Review']);
        inJournal($this, SubmissionStatus::Rejected, ['title' => 'Sudah Ditolak']);
        inJournal($this, SubmissionStatus::Draft, ['title' => 'Draft Rahasia']);

        $this->actingAs($this->eic)->get(allUrl($this, ['status' => 'in_review']))
            ->assertSee('Sedang Review')->assertDontSee('Sudah Ditolak');

        $this->actingAs($this->eic)->get(allUrl($this, ['status' => 'draft']))
            ->assertSee('Sedang Review')->assertSee('Sudah Ditolak')->assertDontSee('Draft Rahasia');

        $this->actingAs($this->eic)->get(allUrl($this, ['status' => 'ngawur']))
            ->assertSee('Sedang Review')->assertSee('Sudah Ditolak');
    });

    it('mencari judul atau ID dan memfilter seksi', function () {
        $sectionA = Section::factory()->for($this->journal)->create();
        $target   = inJournal($this, SubmissionStatus::Published, ['title' => 'Irigasi Pintar', 'section_id' => $sectionA->id]);
        inJournal($this, SubmissionStatus::Published, ['title' => 'Energi Surya']);

        $this->actingAs($this->eic)->get(allUrl($this, ['q' => 'irigasi']))->assertSee('Irigasi Pintar')->assertDontSee('Energi Surya');
        $this->actingAs($this->eic)->get(allUrl($this, ['q' => 'br-'.$target->id]))->assertSee('Irigasi Pintar')->assertDontSee('Energi Surya');
        $this->actingAs($this->eic)->get(allUrl($this, ['seksi' => $sectionA->id]))->assertSee('Irigasi Pintar')->assertDontSee('Energi Surya');
    });

    it('menampilkan keadaan kosong', function () {
        $this->actingAs($this->eic)->get(allUrl($this))->assertSee('Belum ada naskah');
        $this->actingAs($this->eic)->get(allUrl($this, ['q' => 'zzz']))->assertSee('Tidak ada naskah yang cocok');
    });
});

describe('aksi hanya sesuai status', function () {
    it('tidak menampilkan aksi screening pada naskah yang bukan submitted', function () {
        $inReview = inJournal($this, SubmissionStatus::InReview);
        $waiting  = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $inReview]))
            ->assertOk()->assertDontSee('Tolak naskah')->assertDontSee('Teruskan ke review');
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $waiting]))
            ->assertSee('Tolak naskah');
    });
});

describe('otorisasi', function () {
    it('menolak peran selain EIC aktif di jurnal ini', function (string $case) {
        $user = match ($case) {
            'author'          => userWithRole(RoleSlug::Author, $this->journal),
            'section editor'  => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'admin jurnal'    => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'admin sistem'    => userWithRole(RoleSlug::SystemAdmin),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic),
            'EIC nonaktif'    => userWithRole(RoleSlug::Eic, $this->journal, 'inactive'),
        };

        $this->actingAs($user)->get(allUrl($this))->assertForbidden();
    })->with(['author', 'section editor', 'admin jurnal', 'admin sistem', 'EIC jurnal lain', 'EIC nonaktif']);

    it('mengarahkan tamu ke login', function () {
        $this->get(allUrl($this))->assertRedirect(route('login'));
    });
});
