<?php

use Illuminate\Support\Facades\Blade;

function renderTabNav(array $tabs, string $active = 'a', string $extra = ''): string
{
    return Blade::render('<x-tab-nav label="Naskah" :active="$active" :tabs="$tabs" '.$extra.' />', ['tabs' => $tabs, 'active' => $active]);
}

it('menandai hanya tab aktif dengan aria-current', function () {
    $html = renderTabNav(['a' => ['label' => 'Satu', 'url' => '/satu'], 'b' => ['label' => 'Dua', 'url' => '/dua']], active: 'b');

    expect($html)->toContain('aria-label="Naskah"')
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1)
        ->and($html)->toMatch('/href="\/dua"[^>]*aria-current="page"/');
});

it('menampilkan jumlah sebagai badge hanya bila lebih dari 0', function () {
    $html = renderTabNav([
        'a' => ['label' => 'Undangan', 'url' => '/a', 'count' => 3],
        'b' => ['label' => 'Berjalan', 'url' => '/b', 'count' => 0],
        'c' => ['label' => 'Riwayat', 'url' => '/c'],
    ]);

    expect($html)->toContain('>3</span>')->not->toContain('>0</span>');
});

it('menampilkan tab tanpa url sebagai tab segera yang tidak bisa diklik', function () {
    $html = renderTabNav(['a' => ['label' => 'Umum', 'url' => '/umum'], 'b' => ['label' => 'Sampul', 'url' => null]]);

    expect($html)->toContain('title="Segera tersedia"')->toContain('segera')
        ->and(substr_count($html, '<a '))->toBe(1);
});

it('meneruskan kelas tambahan ke nav tanpa membuang kelas bawaannya', function () {
    $html = renderTabNav(['a' => ['label' => 'Satu', 'url' => '/satu']], extra: 'class="mt-6"');

    expect($html)->toMatch('/<nav class="[^"]*border-b border-line[^"]*mt-6/');
});
