<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Support\JournalAdminStats;

it('mengalihkan dasbor Admin Sistem ke Jurnal, tempat kartu ringkasannya, tanpa menu Dasbor', function () {
    $admin = userWithRole(RoleSlug::SystemAdmin);

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.journals.index'));

    $response = $this->actingAs($admin)->get(route('admin.journals.index'));

    $response->assertOk()
        ->assertSee('Total Jurnal')
        ->assertSee(route('admin.users.index', ['status' => 'active']), false)
        ->assertDontSee('href="'.route('dashboard').'"', false);
});

it('menaut kartu Admin Jurnal di halaman Atur Jurnal ke daftar anggota jurnalnya, tanpa menaut ke naskah', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('journal.manage.settings.edit', $journal));

    $response = $this->actingAs($admin)->get(route('journal.manage.settings.edit', $journal));

    $response->assertOk()
        ->assertSee(route('journal.manage.members.index', [$journal, 'status' => 'pending']), false)
        ->assertSee(route('journal.manage.members.index', [$journal, 'status' => 'active']), false);

    $stats = collect(JournalAdminStats::for($journal))->keyBy('label');

    expect($stats['Permintaan Peran']['href'])->toBe(route('journal.manage.members.index', [$journal, 'status' => 'pending']))
        ->and($stats['Pengguna Aktif']['href'])->toBe(route('journal.manage.members.index', [$journal, 'status' => 'active']))
        ->and($stats['Naskah Aktif'])->not->toHaveKey('href')
        ->and($stats['Terlambat'])->not->toHaveKey('href');
});

it('tautan kartu Admin Jurnal membuka halaman yang bisa diakses', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

    $this->actingAs($admin)->get(route('journal.manage.members.index', [$journal, 'status' => 'pending']))->assertOk();
    $this->actingAs(userWithRole(RoleSlug::SystemAdmin))->get(route('admin.users.index', ['status' => 'active']))->assertOk();
});
