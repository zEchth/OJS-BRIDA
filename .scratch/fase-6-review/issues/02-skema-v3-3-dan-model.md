# 02: Skema v3.3 dan model review

**What to build:** Prefactor. Siapkan fondasi data Fase 6 agar tiket berikutnya bisa vertikal: tabel riwayat review, kolom berkas review, tipe notifikasi baru, dan model Eloquent beserta factory.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Migration tabel `review_revisions` (unique `review_id` + `version_number`; snapshot rekomendasi, komentar ke author, komentar ke editor, daftar berkas JSON, `created_at`).
- [x] Migration `submission_files`: kolom `review_id` (FK nullable ke `reviews`) dan `visible_to_author` (default 0).
- [x] Model `ReviewRound`, `Review`, `ReviewRevision` dengan relasi dan factory (state: invited, accepted, declined, completed, cancelled).
- [x] Aksi log dan tipe notifikasi baru masuk daftar putih/komentar skema (`reviewer_invited`, `review_accepted`, `review_declined`, `review_submitted`, `review_updated`).
- [x] `docs/schema.sql` diperbarui ke v3.3 dan cocok dengan migration (tes skema yang ada tetap lulus).
- [x] Pint bersih; seluruh tes lama tetap lulus.

## Comments

- Migration baru (bukan mengubah yang lama): `2026_11_07_000001_create_review_revisions_table` membuat `review_revisions` dan menambah `submission_files.review_id` (FK `nullOnDelete`) serta `visible_to_author`. Database dev cukup `php artisan migrate`.
- Model `ReviewRound`, `Review`, `ReviewRevision` (+ factory; `Review` punya state accepted/declined/cancelled/completed). Relasi baru: `Submission::reviewRounds()`, `SubmissionFile::review()`.
- Nama tipe notifikasi di komentar skema diganti: `review_invitation` menjadi `reviewer_invited` (tidak dipakai kode). Aksi log baru: `reviewer_accepted`, `reviewer_cancelled`, `review_updated`.
- Tes baru: `tests/Feature/Schema/ReviewSchemaTest.php` (11). Total 546 tes lulus; Pint bersih.
