# 02: Skema v3.3 dan model review

**What to build:** Prefactor. Siapkan fondasi data Fase 6 agar tiket berikutnya bisa vertikal: tabel riwayat review, kolom berkas review, tipe notifikasi baru, dan model Eloquent beserta factory.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Migration tabel `review_revisions` (unique `review_id` + `version_number`; snapshot rekomendasi, komentar ke author, komentar ke editor, daftar berkas JSON, `created_at`).
- [ ] Migration `submission_files`: kolom `review_id` (FK nullable ke `reviews`) dan `visible_to_author` (default 0).
- [ ] Model `ReviewRound`, `Review`, `ReviewRevision` dengan relasi dan factory (state: invited, accepted, declined, completed, cancelled).
- [ ] Aksi log dan tipe notifikasi baru masuk daftar putih/komentar skema (`reviewer_invited`, `review_accepted`, `review_declined`, `review_submitted`, `review_updated`).
- [ ] `docs/schema.sql` diperbarui ke v3.3 dan cocok dengan migration (tes skema yang ada tetap lulus).
- [ ] Pint bersih; seluruh tes lama tetap lulus.
