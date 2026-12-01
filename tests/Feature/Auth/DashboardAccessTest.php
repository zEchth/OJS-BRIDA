<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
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

it('tetap menampilkan pesan ganti peran sesudah dasbor mengalihkan ke halaman kerja peran', function (RoleSlug $role) {
    $user       = userWithRole($role);
    $assignment = $user->activeAssignments()->first();

    $this->actingAs($user)->followingRedirects()
        ->post(route('context.update'), ['assignment_id' => $assignment->id])
        ->assertOk()
        ->assertSee('Peran aktif diganti ke');
})->with([RoleSlug::Reviewer, RoleSlug::CopyEditor, RoleSlug::Author]);

it('melewati peran di jurnal nonaktif dan mengarahkan ke peran lain yang halamannya bisa dibuka', function (RoleSlug $role) {
    $user = userWithRole($role, Journal::factory()->archived()->create());
    grantRole($user, RoleSlug::Author, Journal::factory()->create());

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('submissions.index'));
})->with([RoleSlug::Reviewer, RoleSlug::CopyEditor, RoleSlug::Eic, RoleSlug::SectionEditor]);

it('menampilkan halaman tanpa peran, bukan 404, bila satu-satunya peran ada di jurnal nonaktif', function () {
    $user = userWithRole(RoleSlug::Reviewer, Journal::factory()->pending()->create());

    $this->actingAs($user)->get('/dashboard')->assertOk();
});

it('tetap mengarahkan Admin Jurnal ke Profil Jurnal walau jurnalnya belum aktif', function () {
    $journal = Journal::factory()->pending()->create();
    $user    = userWithRole(RoleSlug::JournalAdmin, $journal);

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('journal.manage.settings.edit', $journal));
});

it('menolak memilih peran di jurnal nonaktif lewat pemilih peran', function () {
    $user       = userWithRole(RoleSlug::Reviewer, Journal::factory()->archived()->create());
    $assignment = $user->activeAssignments()->first();

    $this->actingAs($user)->post(route('context.update'), ['assignment_id' => $assignment->id])->assertForbidden();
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
