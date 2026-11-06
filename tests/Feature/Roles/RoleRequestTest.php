<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserJournalRole;

describe('persetujuan oleh Admin Jurnal', function () {
    it('menyetujui permintaan Reviewer dan mengirim notifikasi', function () {
        $journal  = Journal::factory()->create();
        $admin    = userWithRole(RoleSlug::JournalAdmin, $journal);
        $reviewer = User::factory()->create();
        $request  = grantRole($reviewer, RoleSlug::Reviewer, $journal, 'pending');

        $this->actingAs($admin)
            ->post(route('journal.manage.members.approve', [$journal, $request]))
            ->assertSessionHasNoErrors();

        expect($request->fresh()->status)->toBe('active');

        $this->assertDatabaseHas('user_notifications', ['user_id' => $reviewer->id, 'type' => 'role_approved']);
    });

    it('menolak permintaan Reviewer, menghapus barisnya, dan mengirim notifikasi', function () {
        $journal  = Journal::factory()->create();
        $admin    = userWithRole(RoleSlug::JournalAdmin, $journal);
        $reviewer = User::factory()->create();
        $request  = grantRole($reviewer, RoleSlug::Reviewer, $journal, 'pending');

        $this->actingAs($admin)
            ->post(route('journal.manage.members.reject', [$journal, $request]))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($request);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $reviewer->id, 'type' => 'role_rejected']);
    });
});

describe('pendaftaran peran mandiri', function () {
    it('langsung mengaktifkan Author bila jurnal membuka pendaftaran', function () {
        $journal = Journal::factory()->create(['allow_author_self_register' => true]);
        $user    = User::factory()->create();

        $this->actingAs($user)
            ->post(route('settings.roles.store'), ['journal_id' => $journal->id, 'role' => 'author'])
            ->assertRedirect(route('settings.roles'));

        expect(registeredStatus($user, $journal, RoleSlug::Author))->toBe('active');
    });

    it('menjadikan Author pending bila jurnal menutup pendaftaran', function () {
        $journal = Journal::factory()->closedAuthorRegistration()->create();
        $user    = User::factory()->create();

        $this->actingAs($user)
            ->post(route('settings.roles.store'), ['journal_id' => $journal->id, 'role' => 'author'])
            ->assertRedirect(route('settings.roles'));

        expect(registeredStatus($user, $journal, RoleSlug::Author))->toBe('pending');
    });

    it('selalu menjadikan Reviewer pending', function (bool $allowAuthorSelfRegister) {
        $journal = Journal::factory()->create(['allow_author_self_register' => $allowAuthorSelfRegister]);
        $user    = User::factory()->create();

        $this->actingAs($user)
            ->post(route('settings.roles.store'), ['journal_id' => $journal->id, 'role' => 'reviewer'])
            ->assertRedirect(route('settings.roles'));

        expect(registeredStatus($user, $journal, RoleSlug::Reviewer))->toBe('pending');
    })->with([true, false]);
});

function registeredStatus(User $user, Journal $journal, RoleSlug $role): ?string
{
    return UserJournalRole::where('user_id', $user->id)
        ->where('journal_id', $journal->id)
        ->whereHas('role', fn ($q) => $q->where('slug', $role->value))
        ->value('status');
}
