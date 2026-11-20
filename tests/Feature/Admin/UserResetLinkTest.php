<?php

use App\Enums\RoleSlug;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->sysAdmin = userWithRole(RoleSlug::SystemAdmin);
    $this->user     = User::factory()->create(['email' => 'pengguna@brida.test']);
});

it('menampilkan tombol kirim tautan reset password dengan konfirmasi di kartu pengguna', function () {
    $this->actingAs($this->sysAdmin)->get(route('admin.users.show', $this->user))
        ->assertOk()
        ->assertSee('Kirim tautan reset password')
        ->assertSee(route('admin.users.reset-link', $this->user), false)
        ->assertSee('data-confirm="Kirim email ke pengguna@brida.test', false)
        ->assertDontSee('Keamanan');
});

it('mengirim email tautan reset password ke pengguna', function () {
    Notification::fake();

    $this->actingAs($this->sysAdmin)->from(route('admin.users.show', $this->user))
        ->post(route('admin.users.reset-link', $this->user))
        ->assertRedirect(route('admin.users.show', $this->user))
        ->assertSessionHas('status', 'Tautan atur ulang password dikirim ke pengguna@brida.test.');

    Notification::assertSentTo($this->user, ResetPassword::class);
});

it('menolak pengiriman tautan reset password oleh selain Admin Sistem', function () {
    Notification::fake();

    $this->actingAs(User::factory()->create())->post(route('admin.users.reset-link', $this->user))->assertForbidden();

    Notification::assertNothingSent();
});
