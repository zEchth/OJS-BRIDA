<?php

use App\Models\SubmissionFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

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

it('menampilkan tombol Unggah sebagai tombol kirim form beserta tanda belum diunggah bila mode submit aktif', function () {
    $this->withViewErrors([]);

    $withSubmit = Blade::render('<x-file-upload submit name="file" />');
    $plain      = Blade::render('<x-file-upload name="file" />');

    expect($withSubmit)->toContain('type="submit"')->toMatch('/>\s*Unggah\s*<\/button>/')->toContain('Belum diunggah')->toContain('Batalkan ')
        ->toContain('data-upload-pending')->toContain('motion-safe:animate-pulse-ring')
        ->and($plain)->not->toContain('type="submit"')->not->toContain('animate-pulse-ring');
});

it('menandai berkas pilihan belum tersimpan tanpa tanda centang bila ikut disimpan bersama form', function () {
    $this->withViewErrors([]);

    $html = Blade::render('<x-file-upload name="photo" accept=".jpg,.png" />');

    expect($html)
        ->toContain('Belum tersimpan, tekan Simpan')
        ->toContain('item.preview')
        ->not->toContain('text-ok');
});

it('memakai batas server 50 MB bila kolom tidak menentukan batas ukuran', function () {
    $this->withViewErrors([]);

    expect(Blade::render('<x-file-upload name="file" />'))->toContain('maxSize: 52428800')
        ->and(Blade::render('<x-file-upload name="file" :max-size="1024" />'))->toContain('maxSize: 1024');
});

it('tidak menyisakan kolom unggah berkas pendukung tanpa daftar jenis berkas', function () {
    expect(SubmissionFile::supplementaryAccept())->toStartWith('.pdf,.doc,')
        ->toContain(',.zip')
        ->not->toContain('mp4');

    $views = collect(File::allFiles(resource_path('views')))
        ->flatMap(fn ($file) => preg_match_all('/<x-file-upload\b(?:"[^"]*"|\'[^\']*\'|[^>])*>/s', $file->getContents(), $tags) ? $tags[0] : []);
    // Sebutan komponen di komentar tidak berisi name="..."
    $uploads = $views->filter(fn (string $tag) => preg_match('/\sname="/', $tag) === 1);

    expect($uploads->count())->toBeGreaterThan(15)
        ->and($uploads->reject(fn (string $tag) => str_contains($tag, 'accept='))->values()->all())->toBe([]);
});

it('menampilkan berkas yang sudah tersimpan sebagai baris dengan ikon hapus dan input penghapusan', function () {
    $this->withViewErrors([]);

    $html = Blade::render('<x-file-upload name="cover" :existing="[\'name\' => \'sampul.jpg\', \'url\' => \'/sampul.jpg\']" remove-name="remove_cover" />');

    expect($html)
        ->toContain('Tersimpan')
        ->toContain('Akan dihapus saat disimpan')
        ->toContain('name="remove_cover"')
        ->toContain('Hapus ')
        ->toContain('Batalkan')
        ->toContain('sampul.jpg');
});

it('tidak menampilkan ikon hapus untuk berkas tersimpan bila tidak ada nama input penghapusan', function () {
    $this->withViewErrors([]);

    $html = Blade::render('<x-file-upload name="file" :existing="[\'name\' => \'template.docx\']" />');

    expect($html)->not->toContain('name="remove_')->not->toContain('Hapus berkas ini');
});

it('mengikuti ekspresi Alpine untuk berkas tersimpan pada panel yang isinya berganti', function () {
    $this->withViewErrors([]);

    $html = Blade::render('<x-file-upload name="cover" existing-bind="form.has_cover ? { name: form.cover_name } : null" reset-on="editing" remove-name="remove_cover" />');

    expect(substr_count($html, 'x-effect='))->toBe(1)
        ->and($html)->toContain('x-effect="existing = form.has_cover')->toContain('; reset(editing)"');
});

it('menampilkan baris berkas tersimpan dengan ikon hapus bila ada route hapus', function () {
    $with    = Blade::render('<x-file-row name="naskah.docx" url="/unduh" meta="1,2 MB" badge="Terunggah" delete-action="/hapus" />');
    $without = Blade::render('<x-file-row name="naskah.docx" />');

    expect($with)->toContain('naskah.docx')->toContain('Terunggah')->toContain('action="/hapus"')->toContain('_method')->toContain('Hapus naskah.docx')
        ->and($without)->not->toContain('<form');
});

it('menandai tautan unduhan dengan atribut download, kecuali baris bergambar mini', function () {
    $card  = Blade::render('<x-file-card name="galley.pdf" url="/unduh" />');
    $row   = Blade::render('<x-file-row name="naskah.docx" url="/unduh" />');
    $image = Blade::render('<x-file-row name="Sampul" url="/sampul" thumb="/sampul" />');

    expect(substr_count($card, 'href="/unduh" download'))->toBe(2)
        ->and($row)->toMatch('/href="\/unduh"\s+download/')
        ->and($image)->not->toMatch('/href="\/sampul"\s+download/');
});

it('menampilkan kartu lampiran dengan judul biru, ikon lampiran, keterangan, ukuran, dan tombol unduh tanpa garis kiri', function () {
    $html    = Blade::render('<x-file-card name="lampiran.pdf" url="/unduh" caption="Lampiran review" size="1,2 MB"><span>Lencana</span></x-file-card>');
    $minimal = Blade::render('<x-file-card name="lampiran.pdf" url="/unduh" />');

    expect($html)->toContain('lampiran.pdf')->toContain('Lampiran review')->toContain('1,2 MB')->toContain('Lencana')
        ->toContain('text-info')->toContain('hover:underline')->not->toContain('bg-info-soft')->toContain('Unduh lampiran.pdf')->toContain('href="/unduh"')->not->toContain('border-l-4')
        ->and($minimal)->not->toContain('text-xs text-muted');
});

it('menampilkan ikon hapus di kartu lampiran hanya bila ada route hapus', function () {
    $with    = Blade::render('<x-file-card name="galley.pdf" url="/unduh" delete-action="/hapus" confirm="Hapus galley ini?" />');
    $without = Blade::render('<x-file-card name="galley.pdf" url="/unduh" />');

    expect($with)->toContain('action="/hapus"')->toContain('_method')->toContain('data-confirm="Hapus galley ini?"')->toContain('Hapus galley.pdf')
        ->and($without)->not->toContain('<form');
});

it('menampilkan panel samping mode readonly tanpa form dan tanpa footer', function () {
    $html = Blade::render('<div x-data="{ open: false }"><x-side-panel model="open" title="Riwayat naskah" readonly>isi riwayat</x-side-panel></div>');
    $form = Blade::render('<div x-data="{ open: false }"><x-side-panel model="open" title="Ubah" action="/simpan">isi form</x-side-panel></div>');

    expect($html)->toContain('Riwayat naskah')->toContain('isi riwayat')->not->toContain('<form')->not->toContain('Batal')->not->toContain('csrf')
        ->and($form)->toContain('<form')->toContain('action="/simpan"')->toContain('Batal');
});
