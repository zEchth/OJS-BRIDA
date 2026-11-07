# 01: Skema copyediting dan model

**What to build:** Fondasi data copyediting. Tabel `copyediting` yang ada ditambah kolom untuk catatan Copy Editor ke author, waktu kirim ke author, jawaban author (`approved | changes_requested`) beserta catatannya, dan penanda kiriman perbaikan. Model `Copyediting` dengan relasi ke naskah, Copy Editor, dan penugasnya, factory, serta konstanta status. Tipe notifikasi dan aksi log baru ditambahkan ke daftar putih.

**Blocked by:** None (can start immediately).

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Migration baru dan `docs/schema.sql` diperbarui ke versi berikutnya (header riwayat versi ikut diperbarui).
- [x] Model `Copyediting` + factory + relasi di `Submission` tersedia dan teruji.
- [x] Tipe notifikasi dan aksi log copyediting terdaftar (komentar kolom / daftar putih).
- [x] Tes skema lulus; suite tetap hijau; Pint bersih.

## Comments

- Migration baru `2026_11_07_100000_add_author_review_columns_to_copyediting_table` (kolom `copyeditor_notes`, `sent_to_author_at`, `author_response`, `author_response_notes`, `author_responded_at`, `revision_sent_at`). `docs/schema.sql` v3.5.
- Model `Copyediting` (+ `CopyeditingFactory` dengan state `inProgress`, `sentToAuthor`, `approvedByAuthor`, `changesRequested`, `completed`), relasi `Submission::copyediting()`.
- Aksi log `copyedit_*` ditambahkan ke `SubmissionLog::EDITORIAL_LABELS` (tidak terlihat author). Tipe notifikasi hanya komentar kolom.
- Tes baru: `tests/Feature/Schema/CopyeditingSchemaTest.php`.
