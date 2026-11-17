<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create([
        'affiliation' => 'Universitas Contoh',
        'interests'   => 'machine learning, sistem informasi',
        'bio'         => 'Peneliti sistem informasi.',
    ]);
    userWithRole(RoleSlug::Author, Journal::factory()->create(), 'active', $this->user);
});

it('menampilkan profil sebagai detail, dengan Edit yang membuka panel samping', function () {
    $this->actingAs($this->user)->get(route('settings.profile'))
        ->assertOk()
        ->assertSee($this->user->email)
        ->assertSee('Universitas Contoh')
        ->assertSee('machine learning')
        ->assertSee('Peneliti sistem informasi.')
        ->assertSee('Ubah profil')
        ->assertSee('action="'.route('settings.profile.update').'"', false);
});

it('menyimpan profil dan kembali ke halaman profil', function () {
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'Nama Baru'])
        ->assertRedirect(route('settings.profile'));

    expect($this->user->fresh()->name)->toBe('Nama Baru');
});

it('menampilkan password tersembunyi dengan tombol Ubah password yang membuka panel samping', function () {
    $this->actingAs($this->user)->get(route('settings.password'))
        ->assertOk()
        ->assertSee('Ubah password')
        ->assertSee('action="'.route('settings.password.update').'"', false);
});

it('menampilkan peran saya dengan tombol Daftar yang membuka modal pendaftaran', function () {
    Journal::factory()->create(['name' => 'Jurnal Pilihan Daftar']);

    $this->actingAs($this->user)->get(route('settings.roles'))
        ->assertOk()
        ->assertSee('Peran saya')
        ->assertSee('Daftar peran baru')
        ->assertSee('Jurnal Pilihan Daftar')
        ->assertSee('action="'.route('settings.roles.store').'"', false);
});
