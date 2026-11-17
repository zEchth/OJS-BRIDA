<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * @return array<string, Closure(Journal): string>
 */
function loginRequiredPages(): array
{
    return [
        'dasbor'      => fn (Journal $journal) => route('dashboard'),
        'profil'      => fn (Journal $journal) => route('settings.profile'),
        'notifikasi'  => fn (Journal $journal) => route('notifications.index'),
        'area jurnal' => fn (Journal $journal) => route('journal.review.index', $journal),
    ];
}

dataset('login-required pages', loginRequiredPages());

it('mengeluarkan akun yang dinonaktifkan saat sedang login', function (Closure $url) {
    $journal = Journal::factory()->create();
    $user    = userWithRole(RoleSlug::Reviewer, $journal);

    $this->actingAs($user)->followingRedirects()->get(route('dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get($url($journal))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Akun Anda telah dinonaktifkan. Hubungi Admin Sistem bila ini keliru.']);

    $this->assertGuest();
})->with('login-required pages');

it('tetap melayani pengguna aktif', function (Closure $url) {
    $journal = Journal::factory()->create();
    $user    = userWithRole(RoleSlug::Reviewer, $journal);

    $this->actingAs($user)->followingRedirects()->get($url($journal))->assertOk();

    $this->assertAuthenticatedAs($user);
})->with('login-required pages');

it('mengeluarkan akun nonaktif yang masuk lewat cookie ingat saya', function () {
    $user = userWithRole(RoleSlug::Author, user: User::factory()->inactive()->create([
        'remember_token' => 'remember-token-value',
    ]));

    $recaller = $user->id.'|remember-token-value|'.$user->getAuthPassword();

    $this->withCookie(Auth::guard()->getRecallerName(), $recaller)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
