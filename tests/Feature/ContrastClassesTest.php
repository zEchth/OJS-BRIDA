<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

/*
 * Penjaga kontras teks (WCAG AA 4,5:1) untuk pola yang pernah gagal: emas muda (#c7811a) hanya 3,0:1 di latar terang,
 * dan abu-abu muted kurang dari 4,5:1 di bilah bawah tabel yang berlatar sand serta di lingkaran langkah wizard.
 */

it('tidak memakai emas muda sebagai warna teks tautan di halaman dasbor', function () {
    $offenders = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => preg_match('/<a\s[^>]*class="[^"]*(?<![\w:-])text-gold(?![\w-])[^"]*"/', $file->getContents()) === 1)
        ->reject(fn ($file) => str_starts_with($file->getRelativePathname(), 'public/') || str_contains($file->getRelativePathname(), 'layouts/'));

    expect($offenders->map->getRelativePathname()->values()->all())->toBe([]);
});

it('menulis ringkasan di bilah bawah tabel dan angka langkah wizard dengan warna yang lebih tua', function () {
    foreach (['admin/journals/index', 'admin/users/index', 'manage/members'] as $view) {
        expect(File::get(resource_path("views/{$view}.blade.php")))->not->toContain('<p class="text-muted">Menampilkan');
    }

    expect(Blade::render('<x-wizard-stepper :current="1" />'))->toContain('bg-line text-ink-soft')->not->toContain('bg-line text-muted');
});
