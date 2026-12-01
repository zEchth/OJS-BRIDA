<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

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

it('menampilkan pil di bawah lg hanya bila diminta', function () {
    $tabs = ['a' => ['label' => 'Satu', 'url' => '/satu']];

    expect(renderTabNav($tabs))->not->toContain('max-lg:rounded-full')
        ->and(renderTabNav($tabs, extra: 'pill-below-lg'))->toContain('max-lg:rounded-full')->toContain('max-lg:border-b-0');
});

it('merender tab tanpa tautan sebagai tombol tab dengan gaya yang sama dengan tautan', function () {
    $html = Blade::render('<x-tab-list label="Bagian"><x-tab icon="layers" x-bind:aria-selected="tab === 1">Produksi</x-tab></x-tab-list>');

    expect($html)->toContain('role="tablist"')->toContain('aria-label="Bagian"')->toContain('<button type="button" role="tab"')
        ->toContain('x-bind:aria-selected="tab === 1"')->toContain('aria-selected:border-gold')->toContain('<svg');
});

it('memakai komponen tab yang sama di semua baris tab dasbor', function () {
    $offenders = collect(File::allFiles(resource_path('views')))
        ->reject(fn ($file) => str_starts_with($file->getRelativePathname(), 'public/') || in_array($file->getFilename(), ['tab.blade.php', 'tab-list.blade.php'], true))
        ->filter(fn ($file) => str_contains($file->getContents(), 'role="tablist"') || str_contains($file->getContents(), 'role="tab"'));

    expect($offenders->map->getRelativePathname()->values()->all())->toBe([]);
});

it('meneruskan kelas tambahan ke nav tanpa membuang kelas bawaannya', function () {
    $html = renderTabNav(['a' => ['label' => 'Satu', 'url' => '/satu']], extra: 'class="mt-6"');

    expect($html)->toMatch('/<nav class="[^"]*border-b border-line[^"]*mt-6/');
});
