<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use Illuminate\Support\Str;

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

it('menaruh tombol persempit menu berupa ikon saja di bagian atas sidebar, bukan di header konten', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

    $html   = $this->actingAs($admin)->get(route('journal.manage.settings.edit', $journal))->assertOk()->getContent();
    $top    = Str::betweenFirst($html, 'id="menu-samping"', '<nav');
    $button = Str::betweenFirst($top, 'x-on:click="toggleCollapsed()"', '</button>');

    expect(substr_count($html, 'toggleCollapsed()"'))->toBe(1)
        ->and($top)->toContain('x-on:click="toggleCollapsed()"')->toContain('aria-label="Persempit menu"')
        ->and(Str::betweenFirst($html, '<header', '</header>'))->not->toContain('toggleCollapsed')
        ->and(trim(strip_tags(Str::after($button, 'lg:inline-flex">'))))->toBe('');
});

it('menyimpan label menu untuk pembaca layar dan tooltip saat sidebar diciutkan', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

    $this->actingAs($admin)->get(route('journal.manage.settings.edit', $journal))
        ->assertOk()
        ->assertSee('title="Profil Jurnal"', false)
        ->assertSee('lg:sidebar-collapsed:sr-only', false);
});
