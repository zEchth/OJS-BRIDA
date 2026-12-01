<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use App\Support\Navigation;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

it('mengelompokkan pengaturan jurnal menjadi tiga grup yang membuka halaman pertamanya', function () {
    $response = $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))->assertOk();

    $response->assertSeeInOrder(['Profil Jurnal', 'Situs Publik', 'Pengiriman Naskah'])
        ->assertSee(route('journal.manage.pages.index', $this->journal), false)
        ->assertSee(route('journal.manage.structure', $this->journal), false);
});

it('menampilkan sub-menu hanya untuk grup halaman yang sedang dibuka', function (string $route, array $shown, array $hidden) {
    $response = $this->actingAs($this->admin)->get(route($route, $this->journal))->assertOk();

    foreach ($shown as $subRoute) {
        $response->assertSee(route($subRoute, $this->journal), false);
    }

    foreach ($hidden as $subRoute) {
        $response->assertDontSee(route($subRoute, $this->journal), false);
    }
})->with([
    'Profil Jurnal'     => ['journal.manage.cover.edit', ['journal.manage.settings.edit', 'journal.manage.cover.edit', 'journal.manage.crossref.edit'], ['journal.manage.announcements.index', 'journal.manage.requirements.index']],
    'Situs Publik'      => ['journal.manage.links.index', ['journal.manage.pages.index', 'journal.manage.announcements.index', 'journal.manage.team.index', 'journal.manage.links.index'], ['journal.manage.cover.edit', 'journal.manage.requirements.index']],
    'Pengiriman Naskah' => ['journal.manage.requirements.index', ['journal.manage.structure', 'journal.manage.flow.edit', 'journal.manage.requirements.index'], ['journal.manage.crossref.edit', 'journal.manage.team.index']],
]);

it('menjadikan tiap grup pengaturan satu menu sidebar yang aktif di semua halamannya', function (string $route, string $menu) {
    $this->actingAs($this->admin)->get(route($route, $this->journal))
        ->assertOk()
        ->assertSee('>'.$menu.'</h1>', false);

    $assignment = $this->admin->journalRoles()->with(['role', 'journal'])->first();
    $items      = collect(Navigation::for($assignment));

    expect($items->pluck('label')->all())->toBe(['Profil Jurnal', 'Situs Publik', 'Pengiriman Naskah', 'Naskah', 'Tenggat Tahap', 'Pengguna & Peran', 'Pengaturan'])
        ->and($items->where('active', true)->pluck('label')->all())->toBe([$menu]);
})->with([
    ['journal.manage.settings.edit', 'Profil Jurnal'],
    ['journal.manage.cover.edit', 'Profil Jurnal'],
    ['journal.manage.crossref.edit', 'Profil Jurnal'],
    ['journal.manage.pages.index', 'Situs Publik'],
    ['journal.manage.announcements.index', 'Situs Publik'],
    ['journal.manage.team.index', 'Situs Publik'],
    ['journal.manage.links.index', 'Situs Publik'],
    ['journal.manage.structure', 'Pengiriman Naskah'],
    ['journal.manage.flow.edit', 'Pengiriman Naskah'],
    ['journal.manage.requirements.index', 'Pengiriman Naskah'],
]);

it('menyisakan tab grup pengaturan hanya di bawah lg', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.cover.edit', $this->journal))
        ->assertOk()
        ->assertSee('lg:hidden" aria-label="Pengaturan jurnal"', false);
});

it('menambah seksi dan jenis naskah lewat modal di halaman Seksi & Jenis Naskah', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.structure', $this->journal))
        ->assertOk()
        ->assertSee('Tambah seksi')
        ->assertSee('Tambah jenis')
        ->assertSee('addOpen = true', false)
        ->assertSee(route('journal.manage.sections.store', $this->journal), false)
        ->assertSee(route('journal.manage.types.store', $this->journal), false);

    $this->actingAs($this->admin)->post(route('journal.manage.sections.store', $this->journal), ['section_name' => 'Artikel Riset'])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post(route('journal.manage.types.store', $this->journal), ['type_name' => 'Studi Kasus'])->assertSessionHasNoErrors();

    expect($this->journal->sections()->where('name', 'Artikel Riset')->exists())->toBeTrue()
        ->and($this->journal->manuscriptTypes()->where('name', 'Studi Kasus')->exists())->toBeTrue();
});

it('membuka kembali modal tambah seksi bila validasi gagal', function () {
    $this->actingAs($this->admin)->from(route('journal.manage.structure', $this->journal))
        ->post(route('journal.manage.sections.store', $this->journal), ['section_name' => ''])
        ->assertSessionHasErrors('section_name');

    $this->actingAs($this->admin)->get(route('journal.manage.structure', $this->journal))->assertOk();
});

describe('panel Section Editor seksi', function () {
    beforeEach(function () {
        $this->section = Section::factory()->for($this->journal)->create(['name' => 'Seksi Panel']);
        $this->member  = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->other   = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->section->editors()->attach($this->member);
    });

    it('menampilkan tombol anggota, daftar editor seksi, dan calon yang belum masuk', function () {
        $outside = userWithRole(RoleSlug::SectionEditor, Journal::factory()->create());

        $this->actingAs($this->admin)->get(route('journal.manage.structure', $this->journal))
            ->assertOk()
            ->assertSee('aria-label="Section Editor seksi Seksi Panel"', false)
            ->assertSee('membersOpen: false', false)
            ->assertSee(route('journal.manage.sections.editors.destroy', [$this->journal, $this->section, $this->member]), false)
            ->assertDontSee(route('journal.manage.sections.editors.destroy', [$this->journal, $this->section, $this->other]), false)
            ->assertSee('<option value="'.$this->other->id.'">', false)
            ->assertDontSee('<option value="'.$this->member->id.'">', false)
            ->assertDontSee('<option value="'.$outside->id.'">', false)
            ->assertDontSee('name="sync_editors"', false);
    });

    it('menambah dan melepas editor lalu membuka panel itu kembali', function () {
        $page = route('journal.manage.structure', $this->journal);

        $this->actingAs($this->admin)->from($page)->post(route('journal.manage.sections.editors.store', [$this->journal, $this->section]), ['user_id' => $this->other->id, 'members_panel' => $this->section->id])
            ->assertRedirect($page)
            ->assertSessionHas('members_panel', $this->section->id);

        $this->actingAs($this->admin)->get($page)->assertSee('membersOpen: true', false)->assertSee('ditugaskan pada seksi ini.');

        $this->actingAs($this->admin)->from($page)->delete(route('journal.manage.sections.editors.destroy', [$this->journal, $this->section, $this->member]))
            ->assertSessionHas('members_panel', $this->section->id);

        expect($this->section->editors()->pluck('users.id')->all())->toBe([$this->other->id])
            ->and($this->member->fresh()->hasRole(RoleSlug::SectionEditor, $this->journal))->toBeTrue();
    });

    it('langsung membuka panel anggota setelah seksi baru ditambahkan', function () {
        $response = $this->actingAs($this->admin)->post(route('journal.manage.sections.store', $this->journal), ['section_name' => 'Seksi Baru']);

        $response->assertSessionHas('members_panel', Section::where('name', 'Seksi Baru')->sole()->id);

        $this->actingAs($this->admin)->get(route('journal.manage.structure', $this->journal))
            ->assertSee('membersOpen: true', false)
            ->assertSee('Naskah di seksi ini belum bisa diteruskan ke review.');
    });

    it('mengarahkan ke Pengguna & Peran bila tidak ada calon lagi', function () {
        $this->section->editors()->attach($this->other);

        $this->actingAs($this->admin)->get(route('journal.manage.structure', $this->journal))
            ->assertSee('Semua Section Editor jurnal ini sudah masuk seksi ini.')
            ->assertSee(route('journal.manage.members.index', $this->journal), false);
    });
});

describe('modal ubah seksi dan jenis', function () {
    it('menampilkan tombol ubah (modal) dan hapus (ikon) per baris', function () {
        $section = Section::factory()->for($this->journal)->create(['name' => 'Seksi Uji']);
        $type    = ManuscriptType::factory()->for($this->journal)->create(['name' => 'Jenis Uji']);

        $this->actingAs($this->admin)->get(route('journal.manage.structure', $this->journal))
            ->assertOk()
            ->assertSee('editOpen = true', false)
            ->assertSee(route('journal.manage.sections.update', [$this->journal, $section]), false)
            ->assertSee(route('journal.manage.sections.destroy', [$this->journal, $section]), false)
            ->assertSee(route('journal.manage.types.update', [$this->journal, $type]), false)
            ->assertSee(route('journal.manage.types.destroy', [$this->journal, $type]), false)
            ->assertSee('Hapus seksi Seksi Uji', false);
    });

    it('menyimpan nama, deskripsi, status, dan daftar Section Editor dari modal', function () {
        $section = Section::factory()->for($this->journal)->create(['name' => 'Lama', 'is_active' => true]);
        $keep    = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $drop    = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $outside = userWithRole(RoleSlug::SectionEditor, Journal::factory()->create());
        $section->editors()->attach([$drop->id]);

        $this->actingAs($this->admin)->put(route('journal.manage.sections.update', [$this->journal, $section]), [
            'name' => 'Baru', 'description' => 'Deskripsi baru', 'sync_editors' => 1, 'editors' => [$keep->id, $outside->id],
        ])->assertSessionHasNoErrors();

        $section->refresh();
        expect($section->name)->toBe('Baru')
            ->and($section->description)->toBe('Deskripsi baru')
            ->and($section->is_active)->toBeFalse()
            ->and($section->editors()->pluck('users.id')->all())->toBe([$keep->id]);
    });

    it('mengosongkan Section Editor bila semua dicentang lepas, tetapi tidak menyentuhnya tanpa sync_editors', function () {
        $section = Section::factory()->for($this->journal)->create();
        $editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $section->editors()->attach($editor);

        $this->actingAs($this->admin)->put(route('journal.manage.sections.update', [$this->journal, $section]), ['name' => 'Tanpa sync', 'is_active' => 1]);
        expect($section->editors()->count())->toBe(1);

        $this->actingAs($this->admin)->put(route('journal.manage.sections.update', [$this->journal, $section]), ['name' => 'Dengan sync', 'is_active' => 1, 'sync_editors' => 1]);
        expect($section->editors()->count())->toBe(0);
    });
});

it('menambah pengguna lewat tombol di kanan atas yang membuka modal', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.members.index', $this->journal))
        ->assertOk()
        ->assertSee('Tambah pengguna')
        ->assertSee("\$dispatch('open-add-member')", false)
        ->assertSee(route('journal.manage.members.store', $this->journal), false)
        ->assertDontSee('Tambah anggota');
});

it('tidak membawa error atau isian tambah pengguna ke dropdown filter peran', function () {
    $this->actingAs($this->admin)->from(route('journal.manage.members.index', $this->journal))
        ->post(route('journal.manage.members.store', $this->journal), ['email' => 'tidak-ada@contoh.id', 'role' => ''])
        ->assertSessionHasErrors();

    $html = $this->actingAs($this->admin)->get(route('journal.manage.members.index', $this->journal))->assertOk()->getContent();

    expect(substr_count($html, 'id="role-error"'))->toBeLessThanOrEqual(1);
});

it('menampilkan kartu ringkasan hanya di halaman Umum', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
        ->assertOk()
        ->assertSee('Permintaan Peran')
        ->assertSee('Pengguna Aktif');
});

it('tidak menampilkan kartu ringkasan di halaman pengaturan lainnya', function (string $route) {
    $this->actingAs($this->admin)->get(route($route, $this->journal))
        ->assertOk()
        ->assertDontSee('Permintaan Peran')
        ->assertDontSee('Pengguna Aktif');
})->with([
    'journal.manage.cover.edit',
    'journal.manage.crossref.edit',
    'journal.manage.pages.index',
    'journal.manage.structure',
    'journal.manage.requirements.index',
]);
