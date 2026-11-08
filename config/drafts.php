<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pembersihan draft terbengkalai
    |--------------------------------------------------------------------------
    |
    | Draft naskah yang tidak disentuh (data maupun berkas) selama `retention_days` hari dihapus
    | beserta berkasnya. Author diperingatkan lebih dulu; penghapusan baru terjadi setelah
    | `warning_days` hari sejak peringatan. Naskah yang sudah dikirim tidak pernah disentuh.
    |
    */

    'retention_days' => (int) env('DRAFT_RETENTION_DAYS', 90),

    'warning_days' => (int) env('DRAFT_WARNING_DAYS', 14),

];
