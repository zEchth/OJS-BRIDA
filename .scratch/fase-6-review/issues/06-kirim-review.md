# 06: Kirim review dan SE melihatnya

**What to build:** Reviewer mengirim review: rekomendasi (accept, minor_revision, major_revision, reject), komentar untuk author (wajib, 10–5000 karakter), komentar rahasia untuk editor (opsional). Kirim pertama = versi 1 di `review_revisions`, status `completed`, `submitted_at` terisi. SE melihat review terkirim di detail naskah; halaman Riwayat reviewer aktif. Story 26, 30, 33 (versi terbaru), 39, 43.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 05

**Status:** ready-for-agent

- [ ] Validasi benar; hanya reviewer pemilik dengan status `accepted`; undangan `cancelled`/`declined` ditolak.
- [ ] Kirim membuat `review_revisions` versi 1, mengisi kolom di `reviews`, status `completed`; satu `submission_logs` tanpa isi review.
- [ ] Notifikasi `review_submitted` ke SE; kirim ganda tidak membuat versi ganda.
- [ ] SE melihat rekomendasi dan kedua komentar; Author tidak melihat apa pun dari review.
- [ ] Halaman Riwayat reviewer memuat review selesai, ditolak, dan dibatalkan.
- [ ] Tes HTTP: validasi, versi 1, kebocoran ke author, otorisasi; Pint bersih.
