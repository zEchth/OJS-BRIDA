<?php

use App\Support\ReferenceList;

it('memecah daftar pustaka per baris dan melewati baris kosong', function () {
    expect(ReferenceList::entries("  Rujukan satu.\r\n\r\nRujukan dua.  \n"))->toBe(['Rujukan satu.', 'Rujukan dua.'])
        ->and(ReferenceList::entries(null))->toBe([]);
});

it('mengenali DOI dalam berbagai cara penulisan', function (string $entry, string $doi) {
    expect(ReferenceList::doi($entry))->toBe($doi);
})->with([
    'alamat doi.org'         => ['Santoso, B. (2026). Judul. https://doi.org/10.1234/abc.5', '10.1234/abc.5'],
    'alamat dx.doi.org'      => ['http://dx.doi.org/10.1234/abc', '10.1234/abc'],
    'tanpa skema'            => ['doi.org/10.1234/abc', '10.1234/abc'],
    'awalan doi'             => ['Judul. DOI: 10.1234/abc.', '10.1234/abc'],
    'polos diakhiri koma'    => ['10.1234/abc, hlm. 2', '10.1234/abc'],
    'di dalam kurung'        => ['Judul (https://doi.org/10.1234/abc).', '10.1234/abc'],
    'kurung bagian dari DOI' => ['10.1016/S0021-9673(01)00000-0.', '10.1016/S0021-9673(01)00000-0'],
    'alamat ter-encode'      => ['https://doi.org/10.1002/%28SICI%291097', '10.1002/(SICI)1097'],
]);

it('tidak menganggap bagian alamat lain atau angka biasa sebagai DOI', function (string $entry) {
    expect(ReferenceList::doi($entry))->toBeNull()
        ->and((string) ReferenceList::linked($entry))->not->toContain('<a ');
})->with([
    'alamat penerbit'  => ['https://link.example.com/article/10.1007/s00100'],
    'parameter alamat' => ['https://example.com/cari?id=10.1234/abc'],
    'tanpa DOI'        => ['Santoso, B. (2026). Halaman 10.5 sampai 11.'],
]);

it('menautkan setiap DOI sebagai alamat doi.org dan mempertahankan teks lainnya', function () {
    $html = (string) ReferenceList::linked("A. doi:10.1234/satu.\nB. https://doi.org/10.1234/dua");

    expect($html)->toBe(
        'A. <a href="https://doi.org/10.1234/satu" rel="noopener" class="break-all text-info hover:underline">https://doi.org/10.1234/satu</a>.'."\n"
        .'B. <a href="https://doi.org/10.1234/dua" rel="noopener" class="break-all text-info hover:underline">https://doi.org/10.1234/dua</a>'
    );
});

it('meng-escape teks dan karakter DOI sehingga tidak menjadi HTML', function () {
    $html = (string) ReferenceList::linked('<script>alert(1)</script> 10.1234/a#b&c');

    expect($html)->toContain('&lt;script&gt;')->not->toContain('<script>')
        ->toContain('href="https://doi.org/10.1234/a%23b%26c"')
        ->toContain('>https://doi.org/10.1234/a#b&amp;c</a>');
});
