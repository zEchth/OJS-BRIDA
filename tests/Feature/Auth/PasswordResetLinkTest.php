<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

/*
| Tautan reset password berisi token rahasia, jadi host-nya harus selalu APP_URL. Header Host
| permintaan "lupa password" dikendalikan peminta, bukan pemilik akun.
*/

it('membangun tautan reset password dari APP_URL, bukan dari host permintaan', function () {
    config(['app.url' => 'https://ojs.contoh.test']);
    Notification::fake();
    $user = User::factory()->create(['email' => 'korban@contoh.test']);

    $this->post('http://penyerang.invalid'.route('password.email', absolute: false), ['email' => $user->email])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, 'https://ojs.contoh.test/reset-password/'.$notification->token)
            && ! str_contains($url, 'penyerang.invalid');
    });
});
