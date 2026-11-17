<?php

use App\Support\FileSize;

it('menampilkan ukuran dalam KB bulat atau MB satu desimal dengan format angka Indonesia', function (int|string|null $bytes, string $expected) {
    expect(FileSize::format($bytes))->toBe($expected);
})->with([
    'kosong'                 => [null, '1 KB'],
    'di bawah 1 KB'          => [200, '1 KB'],
    'KB bulat'               => [348160, '340 KB'],
    'KB ribuan'              => [1048575, '1.024 KB'],
    'tepat 1 MB'             => [1048576, '1,0 MB'],
    'MB desimal'             => [2621440, '2,5 MB'],
    'string dari basis data' => ['2048', '2 KB'],
]);
