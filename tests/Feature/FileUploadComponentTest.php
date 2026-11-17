<?php

use Illuminate\Support\Facades\Blade;

it('menampilkan zona unggah yang dapat dipakai papan ketik dengan input berkas asli di dalam form', function () {
    $this->withViewErrors([]);
    $html = Blade::render('<x-file-upload name="file" label="Berkas naskah" accept=".pdf,.docx" :max-size="1024" hint="PDF atau DOCX." required />');

    expect($html)
        ->toContain('role="button"')
        ->toContain('tabindex="0"')
        ->toContain('aria-describedby="file-hint"')
        ->toContain('type="file"')
        ->toContain('name="file"')
        ->toContain('accept=".pdf,.docx"')
        ->toContain('required')
        ->toContain('aria-live="polite"')
        ->toContain('Pilih berkas atau seret ke sini')
        ->toContain('Hapus ');
});

it('mendukung banyak berkas dengan nama array', function () {
    $this->withViewErrors([]);
    $html = Blade::render('<x-file-upload name="files" multiple />');

    expect($html)->toContain('name="files[]"')->toContain('multiple');
});

it('menampilkan galat dari server di bawah zona unggah', function () {
    $this->withViewErrors(['file' => 'Berkas terlalu besar.']);

    $html = Blade::render('<x-file-upload name="file" label="Berkas" />');

    expect($html)->toContain('Berkas terlalu besar.')->toContain('aria-invalid="true"')->toContain('aria-describedby="file-error"');
});

it('menjadikan tanda centang tombol kirim form bila mode submit aktif, tanpa tombol Unggah terpisah', function () {
    $this->withViewErrors([]);

    $withSubmit = Blade::render('<x-file-upload submit name="file" />');
    $plain      = Blade::render('<x-file-upload name="file" />');

    expect($withSubmit)->toContain('type="submit"')->toContain('Tekan centang untuk mengunggah')->toContain('Batalkan ')
        ->and($plain)->not->toContain('type="submit"');
});
