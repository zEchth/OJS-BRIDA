<?php

use Illuminate\Support\Facades\Blade;

it('tetap bisa diubah ukurannya dan tanpa skrip penyesuaian tinggi bila autogrow dimatikan', function () {
    $this->withViewErrors([]);
    $html = Blade::render('<x-textarea name="bio" label="Bio" rows="4" :autogrow="false" />');

    expect($html)->toContain('resize-y')->not->toContain('resize-none')->not->toContain('fit()');
});

it('menyesuaikan tinggi dengan isi teks tanpa scroll secara bawaan', function () {
    $this->withViewErrors([]);
    $html = Blade::render('<x-textarea name="description" label="Deskripsi" rows="4" value="Isi panjang" />');

    expect($html)
        ->toContain('resize-none')
        ->toContain('overflow-hidden')
        ->toContain('max-h-96')
        ->toContain('overflowY')
        ->toContain('fit()')
        ->toContain('ResizeObserver')
        ->toContain('x-on:input.passive="fit()"')
        ->toContain('rows="4"')
        ->toContain('Isi panjang');
});

it('tetap menampilkan penghitung karakter bersama penyesuaian tinggi', function () {
    $this->withViewErrors([]);
    $html = Blade::render('<x-textarea name="bio" label="Bio" maxlength="100" value="abc" />');

    expect($html)->toContain('x-on:input="n = $el.value.length"')->toContain('x-on:input.passive="fit()"')->toContain('/100');
});
