<?php

use App\Models\User;

/** Data pendaftaran dengan konfirmasi password yang tidak cocok, sehingga gagal validasi dan pengunjung tetap tamu. */
function invalidRegistrationPayload(int $attempt): array
{
    return [
        'name'                  => 'Pendaftar '.$attempt,
        'email'                 => "pendaftar{$attempt}@example.test",
        'password'              => 'rahasia-panjang',
        'password_confirmation' => 'tidak-cocok',
    ];
}

it('menolak percobaan pendaftaran keenam dalam satu menit dengan 429', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('register.store'), invalidRegistrationPayload($attempt))->assertSessionHasErrors('password');
    }

    $this->post(route('register.store'), invalidRegistrationPayload(6))->assertTooManyRequests();
});

it('tidak membuat akun dari percobaan yang terkena batas meski datanya valid', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('register.store'), invalidRegistrationPayload($attempt));
    }

    $this->post(route('register.store'), [
        'name'                  => 'Pendaftar Valid',
        'email'                 => 'valid@example.test',
        'password'              => 'rahasia-panjang',
        'password_confirmation' => 'rahasia-panjang',
    ])->assertTooManyRequests();

    expect(User::where('email', 'valid@example.test')->exists())->toBeFalse();
});

it('membuka kembali pendaftaran setelah satu menit', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('register.store'), invalidRegistrationPayload($attempt));
    }

    $this->travel(61)->seconds();

    $this->post(route('register.store'), invalidRegistrationPayload(6))->assertSessionHasErrors('password');
});
