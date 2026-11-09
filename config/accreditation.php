<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pengingat akreditasi berakhir
    |--------------------------------------------------------------------------
    |
    | Admin Jurnal diberi tahu saat sisa masa berlaku akreditasi mencapai tiap angka hari di sini
    | (dipisah koma pada env), sekali per angka per masa berlaku, lalu sekali lagi saat sudah berakhir.
    | Daftar kosong mematikan pengingat sebelum berakhir; pemberitahuan "sudah berakhir" tetap dikirim.
    |
    */

    'reminder_days' => array_values(array_filter(
        array_map('intval', explode(',', (string) env('ACCREDITATION_REMINDER_DAYS', '90,30,7'))),
        fn (int $days) => $days > 0,
    )),

];
