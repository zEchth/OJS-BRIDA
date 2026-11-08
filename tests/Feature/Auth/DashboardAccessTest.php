<?php

use App\Enums\RoleSlug;
use App\Models\User;

it('mengarahkan tamu ke halaman login', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('mengarahkan author ke halaman Naskah karena tidak punya dasbor', function () {
    $author = userWithRole(RoleSlug::Author);

    $this->post(route('login.store'), [
        'email'    => $author->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($author);

    $this->get('/dashboard')->assertRedirect(route('submissions.index'));
});

it('menolak login akun yang dinonaktifkan', function () {
    $user = userWithRole(RoleSlug::Author, user: User::factory()->inactive()->create());

    $this->post(route('login.store'), [
        'email'    => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('menampilkan dasbor tanpa peran untuk pengguna yang belum punya peran aktif', function () {
    $user = userWithRole(RoleSlug::Reviewer, status: 'pending');

    $this->actingAs($user)->get('/dashboard')->assertOk();
});
