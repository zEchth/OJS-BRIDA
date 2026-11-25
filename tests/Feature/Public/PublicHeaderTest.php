<?php

use App\Models\Journal;
use App\Models\User;

it('menampilkan Daftar dan Masuk, tanpa Kirim Naskah, bagi tamu', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('register').'"', false)
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('Daftar')
        ->assertSee('Masuk')
        ->assertDontSee('Kirim Naskah')
        ->assertDontSee('Keluar');
});

it('menampilkan menu Profil dengan Dashboard dan Keluar bagi pengguna yang sudah masuk', function () {
    $this->actingAs(User::factory()->create(['name' => 'Rina Penguji']))
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Menu profil Rina Penguji')
        ->assertSee('Masuk sebagai')
        ->assertSee('Rina Penguji')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('Keluar')
        ->assertDontSee('href="'.route('login').'"', false)
        ->assertDontSee('href="'.route('register').'"', false);
});

it('memakai header yang sama di halaman publik jurnal', function () {
    $journal = Journal::factory()->create();

    $this->get(route('journal.home', $journal))->assertSee('href="'.route('login').'"', false)->assertDontSee('Kirim Naskah');

    $this->actingAs(User::factory()->create())->get(route('journal.home', $journal))->assertSee('Menu profil')->assertSee('Keluar');
});

it('menyediakan laci menu seluler berisi menu jurnal dan tautan kembali ke beranda portal', function () {
    $journal = Journal::factory()->create(['name' => 'Jurnal Laci Seluler']);

    $this->get(route('journal.home', $journal))
        ->assertOk()
        ->assertSee('aria-label="Buka menu"', false)
        ->assertSee('id="menu-seluler"', false)
        ->assertSeeInOrder(['id="menu-seluler"', 'Jurnal Laci Seluler', 'Editorial Team', 'Ke beranda portal', 'Masuk'], false);
});
