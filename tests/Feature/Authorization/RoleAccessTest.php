<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;
use App\Support\ActiveContext;

/*
| Hak akses ditentukan oleh jurnal di URL + semua peran aktif pengguna di jurnal itu.
| Peran aktif di sesi (pemilih peran di sidebar) hanya memengaruhi tampilan.
*/

beforeEach(function () {
    $this->journal = Journal::factory()->create();
});

it('membuka area editorial dan area reviewer untuk pengguna EIC sekaligus Reviewer, apa pun peran aktif di sesi', function (RoleSlug $sessionRole) {
    $user        = User::factory()->create();
    $assignments = [
        RoleSlug::Eic->value      => grantRole($user, RoleSlug::Eic, $this->journal),
        RoleSlug::Reviewer->value => grantRole($user, RoleSlug::Reviewer, $this->journal),
    ];

    $this->actingAs($user)->withSession([ActiveContext::SESSION_KEY => $assignments[$sessionRole->value]->id]);

    $this->get(route('journal.editorial.index', $this->journal))->assertOk();
    $this->get(route('journal.review.index', $this->journal))->assertOk();
})->with([
    'sesi sebagai EIC'      => RoleSlug::Eic,
    'sesi sebagai Reviewer' => RoleSlug::Reviewer,
]);

it('menolak pengguna yang hanya berperan di jurnal lain, meski sesinya aktif di jurnal itu', function () {
    $other      = Journal::factory()->create();
    $user       = User::factory()->create();
    $assignment = grantRole($user, RoleSlug::Eic, $other);

    $this->actingAs($user)->withSession([ActiveContext::SESSION_KEY => $assignment->id]);

    $this->get(route('journal.editorial.index', $this->journal))->assertForbidden();
    $this->get(route('journal.manage.structure', $this->journal))->assertForbidden();
    $this->get(route('journal.editorial.index', $other))->assertOk();
});

it('tidak memberi akses lewat penugasan yang belum aktif', function (string $status) {
    $user = userWithRole(RoleSlug::Reviewer, $this->journal, $status);

    $this->actingAs($user)
        ->get(route('journal.review.index', $this->journal))
        ->assertForbidden();
})->with(['pending', 'inactive']);

describe('Admin Sistem', function () {
    beforeEach(function () {
        $this->systemAdmin = userWithRole(RoleSlug::SystemAdmin);
    });

    it('membuka semua halaman Kelola jurnal', function (string $state, string $route) {
        $journal = $state === 'pending' ? Journal::factory()->pending()->create() : $this->journal;

        $this->actingAs($this->systemAdmin)
            ->get(route("journal.manage.{$route}", $journal))
            ->assertOk();
    })->with(['active', 'pending'])->with([
        'settings.edit', 'structure', 'deadlines.edit', 'members.index', 'pages.index', 'requirements.index',
    ]);

    it('tidak bisa membuka area editorial, reviewer, dan copy editor', function (string $route) {
        $this->actingAs($this->systemAdmin)
            ->get(route("journal.{$route}.index", $this->journal))
            ->assertForbidden();
    })->with(['editorial', 'review', 'copyediting']);

    it('dapat menyetujui permintaan peran di halaman Anggota', function () {
        $assignment = grantRole(User::factory()->create(), RoleSlug::Reviewer, $this->journal, 'pending');

        $this->actingAs($this->systemAdmin)
            ->post(route('journal.manage.members.approve', [$this->journal, $assignment]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        expect($assignment->fresh()->status)->toBe('active');
    });
});

describe('halaman Anggota', function () {
    it('menolak Admin Jurnal yang mengelola penugasan Admin Jurnal atau Admin Sistem', function (string $action, string $method) {
        $journalAdmin = userWithRole(RoleSlug::JournalAdmin, $this->journal);
        $colleague    = grantRole(User::factory()->create(), RoleSlug::JournalAdmin, $this->journal);

        $this->actingAs($journalAdmin)
            ->{$method}(route("journal.manage.members.{$action}", [$this->journal, $colleague]))
            ->assertForbidden();

        expect($colleague->fresh())->not->toBeNull()
            ->and($colleague->fresh()->status)->toBe('active');
    })->with([
        'aktif/nonaktif' => ['toggle', 'patch'],
        'hapus'          => ['destroy', 'delete'],
    ]);

    it('menolak penetapan peran Admin Jurnal lewat halaman Anggota', function () {
        $journalAdmin = userWithRole(RoleSlug::JournalAdmin, $this->journal);
        $target       = User::factory()->create();

        $this->actingAs($journalAdmin)
            ->post(route('journal.manage.members.store', $this->journal), ['email' => $target->email, 'role' => 'journal_admin'])
            ->assertSessionHasErrors('role');

        expect($target->journalRoles()->count())->toBe(0);
    });
});
