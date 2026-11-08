<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Support\JournalAdminStats;

it('menaut kartu dasbor Admin Sistem ke halaman yang sesuai', function () {
    $admin = userWithRole(RoleSlug::SystemAdmin);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee(route('admin.journals.index'), false)
        ->assertSee(route('admin.users.index', ['status' => 'active']), false);

    $stats = collect($response->viewData('stats'))->keyBy('label');

    expect($stats['Total Jurnal']['href'])->toBe(route('admin.journals.index'))
        ->and($stats['Pengguna Aktif']['href'])->toBe(route('admin.users.index', ['status' => 'active']))
        ->and($stats['Submisi Tertunda'])->not->toHaveKey('href')
        ->and($stats['Artikel Terbit'])->not->toHaveKey('href');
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
