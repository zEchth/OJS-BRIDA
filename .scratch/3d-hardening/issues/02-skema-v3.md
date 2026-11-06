# 02: Perapian skema v3.0

**What to build:** Selagi aplikasi belum di-deploy, skema dirapikan agar migration langsung mencerminkan bentuk akhir tabel dan database ikut menjaga integritas data. Pengguna tidak melihat perubahan perilaku: halaman Notifikasi tetap berfungsi dan `migrate:fresh --seed` tetap menghasilkan data demo yang sama. Bedanya, database sekarang menolak naskah yang seksi atau jenis naskahnya berasal dari jurnal lain.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Skema).

**Blocked by:** 01 (Fondasi tes)

**Status:** resolved

- [x] Migration tambalan timestamp digabung ke migration pembuat tabel aslinya, dan file tambalannya dihapus.
- [x] Tabel `notifications` diganti nama menjadi `user_notifications`. Model UserNotification dan semua query (termasuk hitungan belum dibaca di sidebar) mengikuti nama baru.
- [x] `sections` dan `manuscript_types` punya UNIQUE(`id`, `journal_id`). `submissions` memakai FK komposit (`section_id`, `journal_id`) dan (`manuscript_type_id`, `journal_id`) sebagai pengganti FK tunggal.
- [x] `submissions.requirements_snapshot` (JSON, nullable) dan `submission_logs.meta` (JSON, nullable) ditambahkan.
- [x] `docs/schema.sql` diperbarui ke v3.0 dengan riwayat perubahan, termasuk catatan bahwa undangan ulang reviewer di ronde yang sama dilakukan dengan mengaktifkan kembali baris `reviews` yang sudah ada.
- [x] `migrate:fresh --seed` berjalan tanpa error, dan DemoDataSeeder masih menghasilkan data demo.
- [x] Tes: insert naskah dengan seksi dari jurnal lain ditolak database. Insert dengan jenis naskah dari jurnal lain juga ditolak.
- [x] Tes: halaman Notifikasi menampilkan notifikasi milik pengguna, dan "tandai semua dibaca" berfungsi.

## Comments

**2026-11-07 — selesai.**
- Kolom timestamp dari migration tambalan dipindah ke migration pembuat 18 tabel, lalu file tambalannya dihapus.
- `notifications` menjadi `user_notifications`: migration, model UserNotification, dan DemoDataSeeder ikut diubah.
- UNIQUE(`id`, `journal_id`) ditambahkan di `sections` dan `manuscript_types`. Di `submissions`, FK seksi dan jenis naskah sekarang komposit (`…_id`, `journal_id`).
- Kolom baru: `submissions.requirements_snapshot` (JSON) dan `submission_logs.meta` (JSON).
- `docs/schema.sql` naik ke v3.0, dan riwayat perubahannya ditulis di bagian atas file.
- `migrate:fresh --seed` dan `DemoDataSeeder` diuji di `ojs_testing` (8 pengguna, 4 jurnal, 15 naskah, 5 notifikasi), semuanya berhasil.
- Tes baru: `Schema/SubmissionJournalIntegrityTest` (4) dan `Notifications/NotificationPageTest` (3).
- Database dev `ojs` belum di-reset. Pemiliknya perlu menjalankan `migrate:fresh --seed` sendiri.
