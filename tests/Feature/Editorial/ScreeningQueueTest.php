<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Models\User;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

function queued(object $test, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create($attributes + ['journal_id' => $test->journal->id]);
}

function screeningUrl(object $test, array $query = []): string
{
    return route('journal.editorial.screening', [$test->journal] + $query);
}

describe('antrean', function () {
    it('hanya menampilkan naskah submitted di jurnal URL', function () {
        queued($this, ['title' => 'Menunggu Screening']);
        queued($this, ['title' => 'Sudah Direview', 'status' => SubmissionStatus::InReview]);
        Submission::factory()->create(['journal_id' => $this->journal->id, 'title' => 'Masih Draft']);
        Submission::factory()->submitted()->create(['title' => 'Jurnal Lain']);

        $this->actingAs($this->eic)->get(screeningUrl($this))
            ->assertOk()
            ->assertSee('Menunggu Screening')
            ->assertDontSee('Sudah Direview')
            ->assertDontSee('Masih Draft')
            ->assertDontSee('Jurnal Lain');
    });

    it('menampilkan ID, author, seksi, dan jenis naskah', function () {
        $submission = queued($this);

        $this->actingAs($this->eic)->get(screeningUrl($this))
            ->assertSee('BR-'.$submission->id)
            ->assertSee($submission->author->name)
            ->assertSee($submission->section->name)
            ->assertSee($submission->manuscriptType->name);
    });

    it('mengurutkan dari tenggat terdekat dan menaruh tanpa tenggat paling akhir', function () {
        queued($this, ['title' => 'Tanpa Tenggat', 'due_at' => null]);
        queued($this, ['title' => 'Tenggat Jauh', 'due_at' => now()->addDays(9)]);
        queued($this, ['title' => 'Tenggat Dekat', 'due_at' => now()->addDay()]);

        $this->actingAs($this->eic)->get(screeningUrl($this))
            ->assertSeeInOrder(['Tenggat Dekat', 'Tenggat Jauh', 'Tanpa Tenggat']);
    });

    it('menandai naskah terlambat dan memfilternya', function () {
        queued($this, ['title' => 'Sudah Lewat', 'due_at' => now()->subDays(2)]);
        queued($this, ['title' => 'Masih Lama', 'due_at' => now()->addDays(5)]);
        queued($this, ['title' => 'Tanpa Tenggat', 'due_at' => null]);

        $this->actingAs($this->eic)->get(screeningUrl($this))->assertSee('Terlambat');

        $this->actingAs($this->eic)->get(screeningUrl($this, ['terlambat' => 1]))
            ->assertSee('Sudah Lewat')
            ->assertDontSee('Masih Lama')
            ->assertDontSee('Tanpa Tenggat');
    });

    it('mencari berdasarkan judul atau ID', function () {
        $target = queued($this, ['title' => 'Irigasi Pintar']);
        queued($this, ['title' => 'Energi Surya']);

        $this->actingAs($this->eic)->get(screeningUrl($this, ['q' => 'irigasi']))
            ->assertSee('Irigasi Pintar')->assertDontSee('Energi Surya');

        $this->actingAs($this->eic)->get(screeningUrl($this, ['q' => 'BR-'.$target->id]))
            ->assertSee('Irigasi Pintar')->assertDontSee('Energi Surya');
    });

    it('memfilter seksi dan mengabaikan seksi milik jurnal lain', function () {
        $sectionA = Section::factory()->for($this->journal)->create(['name' => 'Seksi Alfa']);
        $sectionB = Section::factory()->for($this->journal)->create(['name' => 'Seksi Beta']);
        queued($this, ['title' => 'Naskah Alfa', 'section_id' => $sectionA->id]);
        queued($this, ['title' => 'Naskah Beta', 'section_id' => $sectionB->id]);
        $foreign = Section::factory()->create();

        $this->actingAs($this->eic)->get(screeningUrl($this, ['seksi' => $sectionA->id]))
            ->assertSee('Naskah Alfa')->assertDontSee('Naskah Beta');

        $this->actingAs($this->eic)->get(screeningUrl($this, ['seksi' => $foreign->id]))
            ->assertSee('Naskah Alfa')->assertSee('Naskah Beta');
    });

    it('membagi halaman per 10 naskah', function () {
        Submission::factory()->submitted()->count(11)->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->eic)->get(screeningUrl($this))->assertSee('Menampilkan 1–10 dari 11');
        $this->actingAs($this->eic)->get(screeningUrl($this, ['page' => 2]))->assertSee('Menampilkan 11–11 dari 11');
    });

    it('menampilkan keadaan kosong', function () {
        $this->actingAs($this->eic)->get(screeningUrl($this))->assertSee('Tidak ada naskah menunggu screening');
        $this->actingAs($this->eic)->get(screeningUrl($this, ['q' => 'zzz']))->assertSee('Tidak ada naskah yang cocok');
    });

    it('memisahkan antrean tiap jurnal untuk EIC di dua jurnal', function () {
        $other = Journal::factory()->create();
        grantRole($this->eic, RoleSlug::Eic, $other);
        queued($this, ['title' => 'Naskah Jurnal Ini']);
        Submission::factory()->submitted()->create(['journal_id' => $other->id, 'title' => 'Naskah Jurnal Sebelah']);

        $this->actingAs($this->eic)->get(route('journal.editorial.screening', $other))
            ->assertSee('Naskah Jurnal Sebelah')->assertDontSee('Naskah Jurnal Ini');
    });
});

describe('otorisasi', function () {
    it('menolak peran selain EIC aktif di jurnal ini', function (string $case) {
        $user = match ($case) {
            'section editor'  => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'admin jurnal'    => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'admin sistem'    => userWithRole(RoleSlug::SystemAdmin),
            'author'          => userWithRole(RoleSlug::Author, $this->journal),
            'EIC nonaktif'    => userWithRole(RoleSlug::Eic, $this->journal, 'inactive'),
            'EIC pending'     => userWithRole(RoleSlug::Eic, $this->journal, 'pending'),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic),
        };

        $this->actingAs($user)->get(screeningUrl($this))->assertForbidden();
    })->with(['section editor', 'admin jurnal', 'admin sistem', 'author', 'EIC nonaktif', 'EIC pending', 'EIC jurnal lain']);

    it('mengeluarkan EIC yang akunnya dinonaktifkan', function () {
        $user = userWithRole(RoleSlug::Eic, $this->journal, user: User::factory()->inactive()->create());

        $this->actingAs($user)->get(screeningUrl($this))->assertRedirect(route('login'));
    });

    it('mengarahkan tamu ke halaman login', function () {
        $this->get(screeningUrl($this))->assertRedirect(route('login'));
    });
});

describe('Policy', function () {
    it('mengizinkan viewAsEditor hanya untuk EIC aktif di jurnal naskah dan bukan draft', function () {
        $submitted = queued($this);
        $draft     = Submission::factory()->create(['journal_id' => $this->journal->id]);
        $foreign   = userWithRole(RoleSlug::Eic);
        $author    = $submitted->author;

        expect($this->eic->can('viewAsEditor', $submitted))->toBeTrue()
            ->and($this->eic->can('viewAsEditor', $draft))->toBeFalse()
            ->and($foreign->can('viewAsEditor', $submitted))->toBeFalse()
            ->and($author->can('viewAsEditor', $submitted))->toBeFalse()
            ->and($this->eic->can('view', $submitted))->toBeFalse();
    });
});
