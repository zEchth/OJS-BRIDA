<?php

use App\Support\Wita;
use Illuminate\Support\Carbon;

it('mengubah waktu UTC ke WITA dan memberi akhiran WITA bila memuat jam', function () {
    $moment = Carbon::parse('2026-11-07 16:30:00', 'UTC');

    expect(Wita::format($moment))->toBe('8 Nov 2026 00.30 WITA')
        ->and(Wita::format($moment, 'd M Y H:i'))->toBe('08 Nov 2026 00:30 WITA')
        ->and(Wita::date($moment))->toBe('8 Nov 2026');
});

it('mengembalikan null untuk waktu kosong', function () {
    expect(Wita::format(null))->toBeNull()
        ->and(Wita::date(''))->toBeNull();
});
