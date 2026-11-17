# 01: Email tertunda dan link konfirmasi

**What to build:** Menyimpan email baru dari Profil sebagai `pending_email` dan mengirim link konfirmasi bertanda
tangan ke alamat baru; email login baru berganti, dan `email_verified_at` terisi, saat link dibuka.

**Blocked by:** None (can start immediately)

**Status:** needs-triage

Spec induk: `.scratch/verifikasi-ganti-email/spec.md`.

- [ ] Migrasi kolom `users.pending_email`
- [ ] `SettingsController::updateProfile` menyimpan `pending_email` alih-alih `email`, lalu mengirim link
- [ ] Rute `settings.email.confirm` (`auth` + `signed`) dengan cek hash dan cek `unique` ulang
- [ ] Pemberitahuan ke alamat lama setelah email berganti
- [ ] Tes Feature untuk alur sukses dan semua penolakan
