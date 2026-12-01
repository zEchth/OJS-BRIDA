<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

it('menampilkan tombol kembali berupa ikon saja di kiri judul header', function () {
    $author     = userWithRole(RoleSlug::Author, Journal::factory()->create());
    $submission = Submission::factory()->submitted()->create(['author_id' => $author->id]);

    $html   = $this->actingAs($author)->get(route('submissions.show', $submission))->assertOk()->getContent();
    $header = Str::betweenFirst($html, '<header', '</header>');
    $button = Str::betweenFirst(Str::after($header, 'href="'.route('submissions.index').'"'), '>', '</a>');

    expect($header)->toContain('title="Kembali ke Naskah"')->toContain('aria-label="Kembali ke Naskah"')
        ->and(strpos($header, 'Kembali ke Naskah'))->toBeLessThan(strpos($header, '<h1'))
        ->and(trim(strip_tags($button)))->toBe('')
        ->and($html)->not->toContain('&larr;');
});

it('tidak menampilkan tombol kembali di halaman daftar', function () {
    $author = userWithRole(RoleSlug::Author, Journal::factory()->create());

    $this->actingAs($author)->get(route('submissions.index'))->assertOk()->assertDontSee('aria-label="Kembali ke', false);
});

it('menjaga tombol kembali halaman dasbor hanya lewat prop back, bukan di slot actions', function () {
    $pages = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => str_contains($file->getContents(), '<x-layouts.app'));

    $offenders = $pages->filter(function ($file) {
        preg_match_all('/<x-slot:actions>.*?<\/x-slot:actions>/s', $file->getContents(), $slots);

        return str_contains($file->getContents(), '&larr;')
            || collect($slots[0])->contains(fn (string $slot) => preg_match('/>\s*Kembali\s*<|Semua pengguna|arrow-left/', $slot) === 1);
    });

    expect($pages->filter(fn ($file) => str_contains($file->getContents(), 'back-label='))->count())->toBe(9)
        ->and($offenders->map->getRelativePathname()->values()->all())->toBe([]);
});

it('membiarkan judul header turun ke dua baris di ponsel tanpa mengubah tinggi header', function () {
    $author = userWithRole(RoleSlug::Author, Journal::factory()->create());

    $header = Str::betweenFirst($this->actingAs($author)->get(route('submissions.index'))->assertOk()->getContent(), '<header', '</header>');

    expect($header)->toContain('h-18')->toContain('max-sm:line-clamp-2')->toContain('sm:truncate');
});
