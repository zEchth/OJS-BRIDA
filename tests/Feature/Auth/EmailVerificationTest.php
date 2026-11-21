<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserJournalRole;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

/*
| Akun daftar sendiri wajib memverifikasi email sebelum memakai area login, dan peran yang
| diberikan lewat email hanya boleh jatuh ke akun yang emailnya sudah terbukti milik pendaftar.
*/

/** Tautan verifikasi persis seperti yang dikirim lewat email. */
function verificationUrlFor(User $user): string
{
    return (new VerifyEmail)->toMail($user)->actionUrl;
}

it('mengirim tautan verifikasi saat registrasi lalu mengarahkan ke halaman verifikasi', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name'                  => 'Pendaftar Baru',
        'email'                 => 'baru@example.test',
        'password'              => 'rahasia-panjang',
        'password_confirmation' => 'rahasia-panjang',
    ])->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'baru@example.test')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('menahan akun yang belum verifikasi di halaman verifikasi', function (Closure $url) {
    $journal = Journal::factory()->create();
    $user    = userWithRole(RoleSlug::Reviewer, $journal, user: User::factory()->unverified()->create());

    $this->actingAs($user)
        ->get($url($journal))
        ->assertRedirect(route('verification.notice'));
})->with([
    'dasbor'       => fn (Journal $journal) => route('dashboard'),
    'profil'       => fn (Journal $journal) => route('settings.profile'),
    'daftar peran' => fn (Journal $journal) => route('settings.roles'),
    'area jurnal'  => fn (Journal $journal) => route('journal.review.index', $journal),
]);

it('menampilkan halaman verifikasi dengan tombol kirim ulang', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee($user->email)
        ->assertSee('action="'.route('verification.send').'"', false);
});

it('mengarahkan pengguna terverifikasi dari halaman verifikasi ke dasbor', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('verification.notice'))
        ->assertRedirect(route('dashboard'));
});

it('memverifikasi email saat tautan dibuka oleh pemilik akun', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(verificationUrlFor($user))
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('membangun tautan verifikasi dari APP_URL, bukan dari host permintaan', function () {
    config(['app.url' => 'https://ojs.contoh.test']);
    Notification::fake();

    $this->post('http://penyerang.invalid'.route('register.store', absolute: false), [
        'name'                  => 'Pendaftar Baru',
        'email'                 => 'baru@example.test',
        'password'              => 'rahasia-panjang',
        'password_confirmation' => 'rahasia-panjang',
    ]);

    $user = User::where('email', 'baru@example.test')->firstOrFail();

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, 'https://ojs.contoh.test/email/verify/')
            && ! str_contains($url, 'penyerang.invalid');
    });
});

it('tidak memverifikasi akun saat tautannya dibuka oleh akun lain atau tamu', function () {
    $owner = User::factory()->unverified()->create();
    $url   = verificationUrlFor($owner);

    $this->get($url)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    expect($owner->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('menolak tautan verifikasi yang diubah', function () {
    $user = User::factory()->unverified()->create();
    $url  = str_replace(sha1($user->email), sha1('lain@example.test'), verificationUrlFor($user));

    $this->actingAs($user)->get($url)->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('mengirim ulang tautan verifikasi', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->from(route('verification.notice'))
        ->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status');

    Notification::assertSentTo($user, VerifyEmail::class);
});

describe('pemberian peran lewat email', function () {
    beforeEach(function () {
        $this->journal = Journal::factory()->create();
        $this->target  = User::factory()->unverified()->create(['email' => 'calon.editor@example.test']);
    });

    it('menolak Admin Jurnal memberi peran ke akun yang emailnya belum diverifikasi', function () {
        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $this->journal))
            ->post(route('journal.manage.members.store', $this->journal), ['email' => $this->target->email, 'role' => 'eic'])
            ->assertSessionHasErrors('email');

        expect(UserJournalRole::where('user_id', $this->target->id)->exists())->toBeFalse();
    });

    it('menolak Admin Sistem memberi peran lewat panel staf ke akun yang emailnya belum diverifikasi', function () {
        $this->actingAs(userWithRole(RoleSlug::SystemAdmin))
            ->post(route('admin.journals.staff.store', $this->journal), [
                'email'       => $this->target->email,
                'role'        => 'section_editor',
                'staff_panel' => $this->journal->id,
            ])
            ->assertSessionHasErrors('email');

        expect(UserJournalRole::where('user_id', $this->target->id)->exists())->toBeFalse();
    });

    it('memberi peran setelah email akun diverifikasi', function () {
        $this->target->markEmailAsVerified();

        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $this->journal))
            ->post(route('journal.manage.members.store', $this->journal), ['email' => $this->target->email, 'role' => 'eic'])
            ->assertSessionHasNoErrors();

        expect($this->target->fresh()->hasRole(RoleSlug::Eic, $this->journal))->toBeTrue();
    });
});
