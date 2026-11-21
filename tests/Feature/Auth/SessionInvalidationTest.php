<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
| Sesi yang dibuka dengan password lama harus keluar setelah password diganti atau direset,
| supaya pemulihan akun benar-benar mengusir pihak yang sempat memegang sesi.
*/

it('mengeluarkan sesi yang dibuka sebelum password diganti dari tempat lain', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('settings.profile'))->assertOk();

    // Password berubah lewat reset atau perangkat lain; sesi ini masih menyimpan hash lama
    $user->forceFill(['password' => 'kataSandiBaru123'])->save();

    $this->get(route('settings.profile'))->assertRedirect(route('login'));

    $this->assertGuest();
});

it('tetap memasukkan sesi yang mengganti password-nya sendiri', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('settings.profile'))->assertOk();

    $this->put(route('settings.password.update'), [
        'current_password'      => 'password',
        'password'              => 'kataSandiBaru123',
        'password_confirmation' => 'kataSandiBaru123',
    ])->assertRedirect(route('settings.profile'));

    $this->get(route('settings.profile'))->assertOk();

    $this->assertAuthenticatedAs($user);
    expect(Hash::check('kataSandiBaru123', $user->fresh()->password))->toBeTrue();
});
