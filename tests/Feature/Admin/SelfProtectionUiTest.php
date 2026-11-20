<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Role;
use App\Models\UserJournalRole;
use App\Services\RoleAssignmentService;

beforeEach(function () {
    $this->admin = userWithRole(RoleSlug::SystemAdmin);

    $this->ownAdminRole = UserJournalRole::where('user_id', $this->admin->id)
        ->where('role_id', Role::where('slug', RoleSlug::SystemAdmin->value)->value('id'))
        ->first();
});

it('mengunci sakelar Akun aktif di detail akun sendiri dan tetap mengirim nilai aktif', function () {
    $this->actingAs($this->admin)->get(route('admin.users.show', $this->admin))
        ->assertOk()
        ->assertSee('Anda tidak dapat menonaktifkan akun Anda sendiri.')
        ->assertSee('<input type="hidden" name="is_active" value="1">', false)
        ->assertSee('role="switch"', false)
        ->assertSee('disabled', false);
});

it('tetap bisa menyimpan data akun sendiri tanpa menonaktifkannya', function () {
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
        'name' => 'Nama Baru', 'email' => $this->admin->email, 'affiliation' => null, 'is_active' => '1',
    ])->assertSessionHasNoErrors();

    expect($this->admin->fresh())->name->toBe('Nama Baru')->is_active->toBeTrue();
});

it('menonaktifkan tombol Nonaktifkan dan Hapus pada peran Admin Sistem milik sendiri beserta alasannya', function () {
    $html = $this->actingAs($this->admin)->get(route('admin.users.show', $this->admin))->assertOk()->getContent();

    expect($html)->toContain('Anda tidak dapat mencabut peran Admin Sistem milik Anda sendiri.')
        ->not->toContain('action="'.route('admin.assignments.toggle', $this->ownAdminRole).'"')
        ->not->toContain('action="'.route('admin.assignments.destroy', $this->ownAdminRole).'"');
});

it('tidak mengunci akun dan peran Admin Sistem lain selama masih ada Admin Sistem aktif lain', function () {
    $other     = userWithRole(RoleSlug::SystemAdmin);
    $otherRole = UserJournalRole::where('user_id', $other->id)->first();

    $html = $this->actingAs($this->admin)->get(route('admin.users.show', $other))->assertOk()->getContent();

    expect($html)->not->toContain('<input type="hidden" name="is_active" value="1">')
        ->not->toContain('Anda tidak dapat')
        ->toContain('action="'.route('admin.assignments.toggle', $otherRole).'"')
        ->toContain('action="'.route('admin.assignments.destroy', $otherRole).'"');
});

it('tidak mengunci peran jurnal milik sendiri', function () {
    $journal = Journal::factory()->create();
    grantRole($this->admin, RoleSlug::Reviewer, $journal);
    $reviewerRole = UserJournalRole::where('user_id', $this->admin->id)->where('journal_id', $journal->id)->first();

    $this->actingAs($this->admin)->get(route('admin.users.show', $this->admin))
        ->assertSee('action="'.route('admin.assignments.toggle', $reviewerRole).'"', false)
        ->assertSee('action="'.route('admin.assignments.destroy', $reviewerRole).'"', false);
});

it('mengunci akun Admin Sistem aktif terakhir saat dilihat Admin Sistem lain yang akunnya nonaktif', function () {
    $inactiveAdmin = userWithRole(RoleSlug::SystemAdmin);
    $inactiveAdmin->update(['is_active' => false]);

    expect(app(RoleAssignmentService::class)->accountDeactivationBlocker($this->admin, $inactiveAdmin))
        ->toBe('Harus tersisa minimal satu Admin Sistem aktif.')
        ->and(app(RoleAssignmentService::class)->systemAdminRoleBlocker($this->ownAdminRole, $inactiveAdmin))
        ->toBe('Harus tersisa minimal satu Admin Sistem aktif.');
});
