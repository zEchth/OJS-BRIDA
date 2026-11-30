<?php

use App\Enums\RoleSlug;
use App\Models\Journal;

it('menyediakan tombol persempit menu dan memulihkan pilihan sebelum halaman digambar', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

    $html = $this->actingAs($admin)->get(route('journal.manage.settings.edit', $journal))->assertOk()->getContent();

    expect($html)
        ->toContain('x-on:click="toggleCollapsed()"')
        ->toContain('Persempit menu')
        ->toContain("localStorage.getItem('sidebar') === 'collapsed'")
        ->and(strpos($html, "localStorage.getItem('sidebar')"))->toBeLessThan(strpos($html, '</head>'));
});

it('menyimpan label menu untuk pembaca layar dan tooltip saat sidebar diciutkan', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

    $this->actingAs($admin)->get(route('journal.manage.settings.edit', $journal))
        ->assertOk()
        ->assertSee('title="Atur Jurnal"', false)
        ->assertSee('lg:sidebar-collapsed:sr-only', false);
});
