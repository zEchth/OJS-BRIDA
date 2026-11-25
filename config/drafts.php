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

    /*
    |--------------------------------------------------------------------------
    | Batas draft dan penyimpanan per author
    |--------------------------------------------------------------------------
    |
    | Mencegah satu akun (yang bisa mendaftar sendiri) menimbun draft dan berkas di penyimpanan bersama
    | (temuan audit F06). `max_open_per_user`: jumlah draft terbuka sekaligus. `author_quota_mb`: total
    | ukuran semua berkas yang pernah diunggah satu author (naskah, berkas pendukung, revisi).
    |
    */

    'max_open_per_user' => (int) env('DRAFT_MAX_OPEN_PER_USER', 3),

    'author_quota_mb' => (int) env('AUTHOR_STORAGE_QUOTA_MB', 2048),

];
