<?php

use App\Enums\RoleSlug;
use App\Models\Announcement;
use App\Models\Journal;
use App\Models\JournalPage;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['publisher' => 'Penerbit Panel']);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

it('menampilkan Atur Jurnal Umum sebagai detail dengan Edit yang membuka panel samping', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
        ->assertOk()
        ->assertSee('Penerbit Panel')
        ->assertSee("\$dispatch('open-edit')", false)
        ->assertSee('Ubah pengaturan jurnal')
        ->assertSee('action="'.route('journal.manage.settings.update', $this->journal).'"', false);
});

it('membuka panel samping untuk mengubah halaman dan tidak lagi punya halaman ubah terpisah', function () {
    $page = JournalPage::create(['journal_id' => $this->journal->id, 'slug' => 'panduan', 'title' => 'Panduan Penulis', 'sort_order' => 1, 'is_active' => false]);

    $this->actingAs($this->admin)->get(route('journal.manage.pages.index', $this->journal))
        ->assertOk()
        ->assertSee('Panduan Penulis')
        ->assertSee('Simpan halaman');

    expect(Route::has('journal.manage.pages.edit'))->toBeFalse();
});

it('membuat halaman baru lalu membuka panel ubahnya', function () {
    $this->actingAs($this->admin)->post(route('journal.manage.pages.store', $this->journal), ['title' => 'Etika Publikasi'])
        ->assertRedirect(route('journal.manage.pages.index', $this->journal))
        ->assertSessionHas('edit_page', JournalPage::where('slug', 'etika-publikasi')->value('id'));
});

it('menambah dan mengubah pengumuman lewat panel samping, tanpa halaman terpisah', function () {
    $announcement = Announcement::factory()->for($this->journal)->create(['title' => 'Pengumuman Panel']);

    $this->actingAs($this->admin)->get(route('journal.manage.announcements.index', $this->journal))
        ->assertOk()
        ->assertSee('Pengumuman Panel')
        ->assertSee('Pengumuman baru')
        ->assertSee('Simpan pengumuman')
        ->assertSee('Gambar sampul (opsional)');

    expect(Route::has('journal.manage.announcements.create'))->toBeFalse()
        ->and(Route::has('journal.manage.announcements.edit'))->toBeFalse();
});

it('menampilkan tim editorial sebagai detail dengan panel samping untuk pengantar dan anggota', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.team.index', $this->journal))
        ->assertOk()
        ->assertSee('Pengantar belum diisi.')
        ->assertSee('Ubah pengantar')
        ->assertSee('Anggota baru')
        ->assertSee('Simpan anggota');

    expect(Route::has('journal.manage.team.members.create'))->toBeFalse()
        ->and(Route::has('journal.manage.team.members.edit'))->toBeFalse();
});

it('menampilkan Crossref dan DOI sebagai detail dengan Edit yang membuka panel samping', function () {
    $this->journal->update(['doi_prefix' => '10.12345', 'crossref_username' => 'depositor-uji']);

    $this->actingAs($this->admin)->get(route('journal.crossref.edit', $this->journal))
        ->assertOk()
        ->assertSee('10.12345')
        ->assertSee('depositor-uji')
        ->assertSee("\$dispatch('open-edit')", false)
        ->assertSee('action="'.route('journal.crossref.update', $this->journal).'"', false);
});
