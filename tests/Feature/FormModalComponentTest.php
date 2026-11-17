<?php

use Illuminate\Support\Facades\Blade;

it('menautkan dialog ke judulnya dengan id yang valid walau model berupa ekspresi', function () {
    $html = Blade::render('<x-form-modal model="roleEditing !== null" close="roleEditing = null" title="Ubah peran">Isi</x-form-modal>');

    preg_match('/aria-labelledby="([^"]*)"/', $html, $labelledBy);

    expect($labelledBy[1])->toMatch('/^[A-Za-z][\w-]*$/')
        ->and($html)->toContain('id="'.$labelledBy[1].'"');
});

it('memberi id judul berbeda untuk modal berbeda pada halaman yang sama', function () {
    $first  = Blade::render('<x-form-modal model="addOpen" title="Tambah peran">Isi</x-form-modal>');
    $second = Blade::render('<x-form-modal model="roleEditing !== null" close="roleEditing = null" title="Ubah peran">Isi</x-form-modal>');

    preg_match('/aria-labelledby="([^"]*)"/', $first, $firstId);
    preg_match('/aria-labelledby="([^"]*)"/', $second, $secondId);

    expect($firstId[1])->not->toBe($secondId[1]);
});
