<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\SubmissionRequirement;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->item    = SubmissionRequirement::create([
        'journal_id' => $this->journal->id, 'content' => 'Naskah orisinal', 'is_required' => true, 'is_active' => true, 'sort_order' => 1,
    ]);
});

it('menampilkan modal ubah dan tombol hapus di kolom aksi daftar', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.requirements.index', $this->journal))
        ->assertOk()
        ->assertSee('+ Persyaratan')
        ->assertSee('Ubah persyaratan')
        ->assertSee(route('journal.manage.requirements.destroy', [$this->journal, $this->item]), false);
});

it('mengubah isi, sifat wajib, dan status aktif lewat modal', function () {
    $this->actingAs($this->admin)
        ->put(route('journal.manage.requirements.update', [$this->journal, $this->item]), ['content' => 'Diubah', 'requirement_id' => $this->item->id])
        ->assertSessionHasNoErrors();

    $this->item->refresh();

    expect($this->item->content)->toBe('Diubah')->and($this->item->is_required)->toBeFalse()->and($this->item->is_active)->toBeFalse();
});

it('membuka kembali modal ubah dengan isian terakhir saat validasi gagal', function () {
    $this->actingAs($this->admin)
        ->from(route('journal.manage.requirements.index', $this->journal))
        ->followingRedirects()
        ->put(route('journal.manage.requirements.update', [$this->journal, $this->item]), ['content' => '', 'requirement_id' => $this->item->id])
        ->assertOk()
        ->assertSee('editOpen: true', false);
});

it('mengarahkan alamat ubah lama ke daftar', function () {
    $this->actingAs($this->admin)
        ->get(route('journal.manage.requirements.edit', [$this->journal, $this->item]))
        ->assertRedirect(route('journal.manage.requirements.index', $this->journal));
});

it('menghapus persyaratan dari daftar', function () {
    $this->actingAs($this->admin)->delete(route('journal.manage.requirements.destroy', [$this->journal, $this->item]))->assertRedirect();

    expect(SubmissionRequirement::find($this->item->id))->toBeNull();
});
