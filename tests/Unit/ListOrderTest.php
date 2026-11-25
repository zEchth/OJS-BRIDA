<?php

use App\Support\ListOrder;

it('memindah butir satu langkah atau ke posisi tujuan', function (array $ids, int $id, int|string $target, ?array $expected) {
    expect(ListOrder::move($ids, $id, $target))->toBe($expected);
})->with([
    'naik satu langkah'          => [[1, 2, 3], 3, 'up', [1, 3, 2]],
    'turun satu langkah'         => [[1, 2, 3], 1, 'down', [2, 1, 3]],
    'naik di ujung atas'         => [[1, 2, 3], 1, 'up', null],
    'turun di ujung bawah'       => [[1, 2, 3], 3, 'down', null],
    'ke posisi teratas'          => [[1, 2, 3, 4], 4, 1, [4, 1, 2, 3]],
    'ke posisi tengah dari atas' => [[1, 2, 3, 4], 1, 3, [2, 3, 1, 4]],
    'posisi melebihi jumlah'     => [[1, 2, 3], 1, 99, [2, 3, 1]],
    'posisi sama'                => [[1, 2, 3], 2, 2, null],
    'id tidak ada'               => [[1, 2, 3], 9, 1, null],
]);
