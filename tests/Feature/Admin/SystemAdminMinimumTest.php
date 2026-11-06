<?php

use App\Enums\RoleSlug;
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
