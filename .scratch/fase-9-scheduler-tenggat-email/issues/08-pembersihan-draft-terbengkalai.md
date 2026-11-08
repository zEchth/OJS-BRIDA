# 08: Pembersihan draft terbengkalai

**What to build:** Perintah terjadwal harian memberi peringatan ke author (in-app dan email) sejumlah hari sebelum draft yang tidak disentuh melewati batas waktu konfigurasi, lalu menghapus draft itu beserta berkas S3-nya. Batas umur dan hari peringatan diatur lewat konfigurasi (nilai awal diputuskan saat implementasi). Naskah yang sudah dikirim tidak pernah disentuh.

**Blocked by:** 01

**Status:** done

- [x] Peringatan terkirim sekali sebelum penghapusan; draft yang disentuh kembali tidak dihapus
- [x] Draft kedaluwarsa dihapus bersama berkas S3-nya
- [x] Naskah berstatus selain draft tidak tersentuh
- [x] Menjalankan dua kali idempoten
- [x] Tes Feature Pest dengan waktu dibekukan hijau; Pint dijalankan

## Comments

- `DraftCleaner` (perintah `drafts:cleanup`, harian 02.00, tanpa tumpang tindih). Batas lewat `config/drafts.php`: `retention_days` 90 dan `warning_days` 14 (env `DRAFT_RETENTION_DAYS`, `DRAFT_WARNING_DAYS`). Aktivitas terakhir draft = `updated_at` atau unggahan berkas terakhir, mana yang lebih baru.
- Alur: idle >= 76 hari → peringatan sekali (notifikasi `draft_expiring` + email, `submissions.draft_warned_at` diisi lewat query builder agar `updated_at` tidak bergeser); idle >= 90 hari dan peringatan sudah >= 14 hari → draft dihapus bersama berkas S3. Bila author menyentuh draft sesudah diperingatkan, draft tidak dihapus dan diperingatkan lagi saat idle berikutnya.
- Penghapusan draft oleh author (`MySubmissionController::destroy`) kini memakai `DraftCleaner::discard()` yang sama. Hanya status `draft` yang pernah disentuh.
- Migration baru `submissions.draft_warned_at`; `docs/schema.sql` v3.12.
