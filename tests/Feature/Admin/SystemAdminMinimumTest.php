<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Services\RoleAssignmentService;

/**
 * @return array{0: User, 1: UserJournalRole}
 */
function systemAdmin(): array
{
    $user = User::factory()->create();

    return [$user, grantRole($user, RoleSlug::SystemAdmin)];
}

/**
 * @return array{name: string, email: string, affiliation: ?string, is_active: string}
 */
function deactivatedAccountPayload(User $user): array
{
    return [
        'name'        => $user->name,
        'email'       => $user->email,
        'affiliation' => $user->affiliation,
        'is_active'   => '0',
    ];
}

describe('mencabut diri sendiri', function () {
    it('menolak Admin Sistem menghapus peran Admin Sistem miliknya', function () {
        [$admin, $assignment] = systemAdmin();
        systemAdmin();

        $this->actingAs($admin)
            ->delete(route('admin.assignments.destroy', $assignment))
            ->assertSessionHasErrors(['general' => 'Anda tidak dapat mencabut peran Admin Sistem milik Anda sendiri.']);

        $this->assertModelExists($assignment);
    });

    it('menolak Admin Sistem menonaktifkan peran Admin Sistem miliknya', function () {
        [$admin, $assignment] = systemAdmin();
        systemAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.assignments.toggle', $assignment))
            ->assertSessionHasErrors(['general' => 'Anda tidak dapat mencabut peran Admin Sistem milik Anda sendiri.']);

        expect($assignment->fresh()->status)->toBe('active');
    });

    it('menolak Admin Sistem menonaktifkan akunnya sendiri', function () {
        [$admin] = systemAdmin();
        systemAdmin();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), deactivatedAccountPayload($admin))
            ->assertSessionHasErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);

        expect($admin->fresh()->is_active)->toBeTrue();
    });
});

describe('dua Admin Sistem aktif', function () {
    it('admin A boleh mencabut, menonaktifkan peran, atau menonaktifkan akun admin B', function (string $action) {
        [$adminA]               = systemAdmin();
        [$adminB, $assignmentB] = systemAdmin();

        $request = $this->actingAs($adminA);

        $response = match ($action) {
            'hapus peran'       => $request->delete(route('admin.assignments.destroy', $assignmentB)),
            'nonaktifkan peran' => $request->patch(route('admin.assignments.toggle', $assignmentB)),
            'nonaktifkan akun'  => $request->put(route('admin.users.update', $adminB), deactivatedAccountPayload($adminB)),
        };

        $response->assertSessionHasNoErrors();

        $stillAdmin = UserJournalRole::whereKey($assignmentB->id)->where('status', 'active')->exists()
            && $adminB->fresh()->is_active;

        expect($stillAdmin)->toBeFalse();
    })->with(['hapus peran', 'nonaktifkan peran', 'nonaktifkan akun']);

    it('admin B yang sudah dicabut tidak lagi bisa membuka area Admin Sistem', function () {
        [$adminA, $assignmentA] = systemAdmin();
        [$adminB, $assignmentB] = systemAdmin();

        $this->actingAs($adminA)->delete(route('admin.assignments.destroy', $assignmentB));

        $this->actingAs($adminB)
            ->delete(route('admin.assignments.destroy', $assignmentA))
            ->assertForbidden();

        $this->assertModelExists($assignmentA);
    });
});

/**
 * Race condition: admin A dan B saling mencabut bersamaan. Request B sudah lolos middleware
 * sebelum peran B dicabut A, sehingga yang sampai ke service adalah "B mencabut A" padahal
 * A kini Admin Sistem terakhir. Kunci baris di service memastikan B membaca hitungan terbaru.
 */
describe('Admin Sistem terakhir (request bersamaan)', function () {
    it('menolak operasi yang menghilangkan Admin Sistem terakhir', function (Closure $operation) {
        [$adminA, $assignmentA] = systemAdmin();
        [$adminB, $assignmentB] = systemAdmin();
        $service                = app(RoleAssignmentService::class);

        $service->remove($assignmentB, $adminA);

        expect(fn () => $operation($service, $adminA, $assignmentA, $adminB))
            ->toThrow(DomainException::class, 'Harus tersisa minimal satu Admin Sistem aktif.');

        expect($assignmentA->fresh()->status)->toBe('active')
            ->and($adminA->fresh()->is_active)->toBeTrue();
    })->with([
        'hapus peran'       => fn (RoleAssignmentService $s, User $a, UserJournalRole $assignment, User $by) => $s->remove($assignment, $by),
        'nonaktifkan peran' => fn (RoleAssignmentService $s, User $a, UserJournalRole $assignment, User $by) => $s->setActive($assignment, false, $by),
        'nonaktifkan akun'  => fn (RoleAssignmentService $s, User $a, UserJournalRole $assignment, User $by) => $s->updateAccount($a, deactivatedAccountPayload($a), $by),
    ]);

    it('tidak menghitung Admin Sistem yang akunnya nonaktif', function () {
        [$adminA, $assignmentA] = systemAdmin();
        [$adminB]               = systemAdmin();
        $adminB->update(['is_active' => false]);

        expect(fn () => app(RoleAssignmentService::class)->remove($assignmentA, $adminB))
            ->toThrow(DomainException::class, 'Harus tersisa minimal satu Admin Sistem aktif.');

        $this->assertModelExists($assignmentA);
    });
});

describe('staf di daftar jurnal', function () {
    it('menampilkan EIC dan Journal Manager di tabel serta mengelola staf lewat panel samping', function () {
        [$admin] = systemAdmin();
        $journal = Journal::factory()->create();
        $eic     = userWithRole(RoleSlug::Eic, $journal);
        $pending = userWithRole(RoleSlug::SectionEditor, $journal, 'pending');
        $eicRole = $eic->journalRoles()->where('journal_id', $journal->id)->sole();

        $this->actingAs($admin)->get(route('admin.journals.index'))
            ->assertOk()
            ->assertSee('>Editor in Chief</th>', false)
            ->assertSee('>Journal Manager</th>', false)
            ->assertSee('Staf jurnal')
            ->assertSee($eic->name)
            ->assertSee($eic->email)
            ->assertSee($pending->name)
            ->assertSee('Belum ada Journal Manager')
            ->assertSee('Tambah staf')
            ->assertSee(route('admin.assignments.toggle', $eicRole), false);
    });

    it('tidak menampilkan panel staf di halaman detail jurnal', function () {
        [$admin] = systemAdmin();
        $journal = Journal::factory()->create();
        userWithRole(RoleSlug::Eic, $journal);

        $this->actingAs($admin)->get(route('admin.journals.show', $journal))
            ->assertOk()
            ->assertDontSee('Tambah staf')
            ->assertDontSee('Reviewer aktif');
    });

    it('menambah staf dari panel dan membuka panel yang sama lagi', function () {
        [$admin] = systemAdmin();
        $journal = Journal::factory()->create();
        $user    = User::factory()->create();

        $this->actingAs($admin)->from(route('admin.journals.index'))
            ->post(route('admin.journals.staff.store', $journal), ['email' => $user->email, 'role' => 'eic', 'staff_panel' => $journal->id])
            ->assertRedirect(route('admin.journals.index'))
            ->assertSessionHas('staff_panel', (string) $journal->id);

        expect($user->fresh()->journalRoles()->where('journal_id', $journal->id)->exists())->toBeTrue();
    });

    it('mengarahkan form tambah staf ke alamat jurnal berbasis slug, bukan ID', function () {
        [$admin] = systemAdmin();
        $journal = Journal::factory()->create(['slug' => 'jurnal-uji-staf']);

        $this->actingAs($admin)->get(route('admin.journals.index'))
            ->assertOk()
            ->assertSee('journals\\\\\\/jurnal-uji-staf\\\\\\/staff', false)
            ->assertDontSee('__ID__');
    });

    it('menyarankan pengguna aktif dan terverifikasi untuk kolom email tambah staf', function () {
        [$admin] = systemAdmin();
        $match   = User::factory()->create(['name' => 'Siti Calon Staf', 'email' => 'siti@instansi.test']);
        User::factory()->unverified()->create(['name' => 'Siti Belum Verifikasi']);
        User::factory()->create(['name' => 'Siti Nonaktif', 'is_active' => false]);

        $this->actingAs($admin)->getJson(route('admin.users.suggest', ['q' => 'siti']))
            ->assertOk()
            ->assertExactJson([['name' => 'Siti Calon Staf', 'email' => 'siti@instansi.test']]);

        $this->actingAs($match)->getJson(route('admin.users.suggest', ['q' => 'siti']))->assertForbidden();
    });

    it('tetap membuka panel staf yang sama bila isian tambah staf tidak valid', function () {
        [$admin] = systemAdmin();
        $journal = Journal::factory()->create();

        $this->actingAs($admin)->from(route('admin.journals.index'))->followingRedirects()
            ->post(route('admin.journals.staff.store', $journal), ['email' => 'bukan-email', 'staff_panel' => $journal->id])
            ->assertOk()
            ->assertSee('staffPanel: '.$journal->id.',', false);
    });

    it('membuka halaman daftar tempat jurnal baru berada agar panel stafnya terisi', function () {
        [$admin] = systemAdmin();
        foreach (range(1, 10) as $i) {
            Journal::factory()->create(['name' => sprintf('Jurnal A%02d', $i)]);
        }

        $response = $this->actingAs($admin)->post(route('admin.journals.store'), ['name' => 'Zeta Journal', 'contact_email' => 'redaksi@example.test', 'status' => Journal::STATUS_PENDING]);
        $zeta     = Journal::where('name', 'Zeta Journal')->value('id');

        $response->assertRedirect(route('admin.journals.index', ['page' => 2]));
        $this->actingAs($admin)->get(route('admin.journals.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('x-show="staffPanel === '.$zeta.'"', false);
    });

    it('membuka panel stafnya sesudah jurnal baru dibuat', function () {
        [$admin] = systemAdmin();

        $this->actingAs($admin)->post(route('admin.journals.store'), ['name' => 'Jurnal Panel Staf', 'contact_email' => 'redaksi@example.test', 'status' => Journal::STATUS_PENDING])
            ->assertRedirect(route('admin.journals.index'))
            ->assertSessionHas('staff_panel', Journal::where('name', 'Jurnal Panel Staf')->value('id'));
    });
});

describe('detail jurnal', function () {
    it('membuka detail lebih dulu, dengan Edit yang membuka panel samping', function () {
        [$admin] = systemAdmin();
        $journal = Journal::factory()->create(['publisher' => 'Penerbit Contoh']);

        $this->actingAs($admin)->get(route('admin.journals.index'))
            ->assertSee(route('admin.journals.show', $journal), false);

        $this->actingAs($admin)->get(route('admin.journals.show', $journal))
            ->assertOk()
            ->assertDontSee('Lihat halaman publik')
            ->assertSee($journal->name)
            ->assertSee('Penerbit Contoh')
            ->assertSee('Open access')
            ->assertSee('Double blind')
            ->assertSee('Ubah jurnal')
            ->assertSee('action="'.route('admin.journals.update', $journal).'"', false);
    });

    it('hanya dapat dibuka Admin Sistem', function () {
        $journal = Journal::factory()->create();

        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $journal))->get(route('admin.journals.show', $journal))->assertForbidden();
    });

    it('kembali ke detail sesudah menyimpan perubahan', function () {
        [$admin] = systemAdmin();
        $journal = Journal::factory()->create();

        $this->actingAs($admin)->put(route('admin.journals.update', $journal), [
            'name'          => 'Nama Baru Jurnal',
            'slug'          => $journal->slug,
            'contact_email' => $journal->contact_email,
            'status'        => $journal->status,
        ])->assertRedirect(route('admin.journals.show', $journal));
    });
});

describe('detail pengguna', function () {
    it('membuka detail lebih dulu, dengan peran dan Edit yang membuka modal', function () {
        [$admin] = systemAdmin();
        $user    = User::factory()->create(['affiliation' => 'Universitas Contoh']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertSee(route('admin.users.show', $user), false);

        $this->actingAs($admin)->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Universitas Contoh')
            ->assertSee('Tambah peran')
            ->assertSee('Ubah data pengguna')
            ->assertSee('action="'.route('admin.users.update', $user).'"', false);
    });

    it('tidak lagi punya halaman ubah terpisah', function () {
        [$admin] = systemAdmin();
        $user    = User::factory()->create();

        $this->actingAs($admin)->get('/admin/users/'.$user->id.'/edit')->assertNotFound();
    });

    it('kembali ke detail sesudah menyimpan', function () {
        [$admin] = systemAdmin();
        $user    = User::factory()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $user), ['name' => 'Nama Baru', 'email' => $user->email, 'is_active' => '1'])
            ->assertRedirect(route('admin.users.show', $user));
    });
});

describe('tambah pengguna', function () {
    it('menampilkan form tambah pengguna sebagai modal di daftar pengguna', function () {
        [$admin] = systemAdmin();

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Tambah pengguna')
            ->assertSee('action="'.route('admin.users.store').'"', false);

        $this->actingAs($admin)->get('/admin/users/create')->assertNotFound();
    });

    it('membuat pengguna baru dan membuka detailnya', function () {
        [$admin] = systemAdmin();

        $this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'Pengguna Modal', 'email' => 'modal@example.test'])
            ->assertRedirect(route('admin.users.show', User::where('email', 'modal@example.test')->firstOrFail()));
    });

    it('kembali ke daftar dengan galat bila isian tidak valid', function () {
        [$admin] = systemAdmin();

        $this->actingAs($admin)->from(route('admin.users.index'))
            ->post(route('admin.users.store'), ['name' => '', 'email' => 'bukan-email'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors(['name', 'email']);
    });
});
