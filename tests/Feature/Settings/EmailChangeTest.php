<?php

use App\Enums\RoleSlug;
use App\Mail\EmailChangeConfirmationMail;
use App\Mail\EmailChangedNoticeMail;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();

    $this->user = User::factory()->create(['email' => 'lama@contoh.id']);
    userWithRole(RoleSlug::Author, Journal::factory()->create(), 'active', $this->user);
});

function requestEmailChange(object $test, string $email = 'baru@contoh.id')
{
    return test()->actingAs($test->user)->put(route('settings.profile.update'), [
        'name'           => $test->user->name,
        'email'          => $email,
        'email_password' => 'password',
    ]);
}

function confirmationUrlFor(User $user, ?string $email = null, int $minutes = 60): string
{
    return EmailChangeConfirmationMail::urlFor($email ?? $user->pending_email, $minutes);
}

it('menyimpan email baru sebagai tertunda dan mengirim link ke alamat baru tanpa mengganti email login', function () {
    requestEmailChange($this)
        ->assertRedirect(route('settings.profile'))
        ->assertSessionHas('status', fn (string $status) => str_contains($status, 'baru@contoh.id'));

    $user = $this->user->fresh();
    expect($user->email)->toBe('lama@contoh.id')
        ->and($user->pending_email)->toBe('baru@contoh.id');

    Mail::assertQueued(EmailChangeConfirmationMail::class, fn (EmailChangeConfirmationMail $mail) => $mail->hasTo('baru@contoh.id')
        && str_contains($mail->confirmUrl, '/settings/email/confirm/'.EmailChangeConfirmationMail::hashFor('baru@contoh.id')));
    Mail::assertNotQueued(EmailChangedNoticeMail::class);
});

it('membangun link konfirmasi dari APP_URL, bukan dari host permintaan', function () {
    config(['app.url' => 'https://ojs.contoh.test']);

    $this->actingAs($this->user)->put('http://penyerang.invalid'.route('settings.profile.update', absolute: false), [
        'name'           => $this->user->name,
        'email'          => 'baru@contoh.id',
        'email_password' => 'password',
    ])->assertSessionHasNoErrors();

    $url = Mail::queued(EmailChangeConfirmationMail::class)->first()->confirmUrl;

    expect($url)->toStartWith('https://ojs.contoh.test/settings/email/confirm/')
        ->not->toContain('penyerang.invalid');
});

it('mengganti email, menandai terverifikasi, dan memberi tahu alamat lama saat link dibuka', function () {
    // Akun belum terverifikasi tidak bisa membuka Pengaturan, jadi mulai dari verifikasi lama untuk alamat lama
    $this->user->update(['email_verified_at' => now()->subYear()]);
    requestEmailChange($this);
    $url = Mail::queued(EmailChangeConfirmationMail::class)->first()->confirmUrl;

    $this->actingAs($this->user)->get($url)
        ->assertRedirect(route('settings.profile'))
        ->assertSessionHas('status', 'Email akun diganti menjadi baru@contoh.id.');

    $user = $this->user->fresh();
    expect($user->email)->toBe('baru@contoh.id')
        ->and($user->pending_email)->toBeNull()
        ->and($user->email_verified_at->isAfter(now()->subMinute()))->toBeTrue();

    Mail::assertQueued(EmailChangedNoticeMail::class, fn (EmailChangedNoticeMail $mail) => $mail->hasTo('lama@contoh.id') && $mail->newEmail === 'baru@contoh.id');
});

it('menolak link yang kedaluwarsa, bertanda tangan salah, atau untuk email tertunda lama', function (Closure $makeUrl) {
    requestEmailChange($this, 'pertama@contoh.id');
    requestEmailChange($this, 'kedua@contoh.id');

    $this->actingAs($this->user)->get($makeUrl($this->user->fresh()))
        ->assertRedirect(route('settings.profile'))
        ->assertSessionHasErrors('email_change');

    expect($this->user->fresh()->email)->toBe('lama@contoh.id');
})->with([
    'kedaluwarsa'         => [fn (User $user) => confirmationUrlFor($user, minutes: -1)],
    'tanda tangan diubah' => [fn (User $user) => confirmationUrlFor($user).'x'],
    'email tertunda lama' => [fn (User $user) => confirmationUrlFor($user, 'pertama@contoh.id')],
    'tanpa tanda tangan'  => [fn (User $user) => route('settings.email.confirm', EmailChangeConfirmationMail::hashFor('kedua@contoh.id'))],
]);

it('tidak berlaku untuk akun lain yang membuka link', function () {
    requestEmailChange($this);
    $url   = Mail::queued(EmailChangeConfirmationMail::class)->first()->confirmUrl;
    $other = User::factory()->create(['email' => 'lain@contoh.id']);

    $this->actingAs($other)->get($url)->assertSessionHasErrors('email_change');

    expect($other->fresh()->email)->toBe('lain@contoh.id')
        ->and($this->user->fresh()->email)->toBe('lama@contoh.id');
});

it('meminta login dulu bila link dibuka tanpa sesi', function () {
    requestEmailChange($this);
    $url = Mail::queued(EmailChangeConfirmationMail::class)->first()->confirmUrl;
    auth()->logout();

    $this->get($url)->assertRedirect(route('login'));
});

it('membatalkan penggantian bila email baru keburu dipakai akun lain', function () {
    requestEmailChange($this);
    $url = Mail::queued(EmailChangeConfirmationMail::class)->first()->confirmUrl;
    User::factory()->create(['email' => 'baru@contoh.id']);

    $this->actingAs($this->user)->get($url)->assertSessionHasErrors('email_change');

    $user = $this->user->fresh();
    expect($user->email)->toBe('lama@contoh.id')->and($user->pending_email)->toBeNull();
});

it('mengganti huruf besar-kecil email tanpa konfirmasi', function () {
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => $this->user->name, 'email' => 'Lama@Contoh.id'])
        ->assertSessionHasNoErrors();

    expect($this->user->fresh()->email)->toBe('Lama@Contoh.id');
    Mail::assertNothingQueued();
});

it('menampilkan email tertunda di Profil dengan tombol kirim ulang dan batalkan', function () {
    requestEmailChange($this);

    $this->actingAs($this->user)->get(route('settings.profile'))
        ->assertOk()
        ->assertSee('Email baru menunggu konfirmasi')
        ->assertSee('baru@contoh.id')
        ->assertSee('action="'.route('settings.email.resend').'"', false)
        ->assertSee('action="'.route('settings.email.cancel').'"', false);
});

it('mengirim ulang link ke email tertunda dan membatasi frekuensinya', function () {
    requestEmailChange($this);

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($this->user)->post(route('settings.email.resend'))->assertRedirect(route('settings.profile'));
    }
    $this->actingAs($this->user)->post(route('settings.email.resend'))->assertTooManyRequests();

    Mail::assertQueued(EmailChangeConfirmationMail::class, 4);
});

it('membatalkan email tertunda sehingga link lama tidak berlaku', function () {
    requestEmailChange($this);
    $url = Mail::queued(EmailChangeConfirmationMail::class)->first()->confirmUrl;

    $this->actingAs($this->user)->delete(route('settings.email.cancel'))->assertRedirect(route('settings.profile'));
    expect($this->user->fresh()->pending_email)->toBeNull();

    $this->actingAs($this->user)->get($url)->assertSessionHasErrors('email_change');
    expect($this->user->fresh()->email)->toBe('lama@contoh.id');
});

it('menampilkan alamat baru, link, dan masa berlaku di email konfirmasi, dan alamat baru di pemberitahuan', function () {
    (new EmailChangeConfirmationMail('Budi', 'baru@contoh.id', 'https://contoh.test/konfirmasi'))
        ->assertSeeInHtml('baru@contoh.id')
        ->assertSeeInHtml('https://contoh.test/konfirmasi')
        ->assertSeeInText('60 menit');

    (new EmailChangedNoticeMail('Budi', 'baru@contoh.id'))
        ->assertSeeInHtml('baru@contoh.id')
        ->assertSeeInText('hubungi admin jurnal');
});
