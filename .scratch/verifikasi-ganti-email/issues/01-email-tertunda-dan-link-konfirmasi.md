# 01: Email tertunda dan link konfirmasi

**What to build:** Menyimpan email baru dari Profil sebagai `pending_email` dan mengirim link konfirmasi bertanda
tangan ke alamat baru; email login baru berganti, dan `email_verified_at` terisi, saat link dibuka.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/verifikasi-ganti-email/spec.md`.

- [x] Migrasi kolom `users.pending_email`
- [x] `SettingsController::updateProfile` menyimpan `pending_email` alih-alih `email`, lalu mengirim link
- [x] Rute `settings.email.confirm` (`auth`, tanda tangan dicek di controller) dengan cek hash dan cek `unique` ulang
- [x] Pemberitahuan ke alamat lama setelah email berganti
- [x] Tes Feature untuk alur sukses dan semua penolakan (`tests/Feature/Settings/EmailChangeTest.php`)
