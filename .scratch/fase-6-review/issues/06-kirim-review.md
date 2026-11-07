# 06: Kirim review dan SE melihatnya

**What to build:** Reviewer mengirim review: rekomendasi (accept, minor_revision, major_revision, reject), komentar untuk author (wajib, 10–5000 karakter), komentar rahasia untuk editor (opsional). Kirim pertama = versi 1 di `review_revisions`, status `completed`, `submitted_at` terisi. SE melihat review terkirim di detail naskah; halaman Riwayat reviewer aktif. Story 26, 30, 33 (versi terbaru), 39, 43.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 05

**Status:** resolved

- [x] Validasi benar; hanya reviewer pemilik dengan status `accepted`; undangan `cancelled`/`declined` ditolak.
- [x] Kirim membuat `review_revisions` versi 1, mengisi kolom di `reviews`, status `completed`; satu `submission_logs` tanpa isi review.
- [x] Notifikasi `review_submitted` ke SE; kirim ganda tidak membuat versi ganda.
- [x] SE melihat rekomendasi dan kedua komentar; Author tidak melihat apa pun dari review.
- [x] Halaman Riwayat reviewer memuat review selesai, ditolak, dan dibatalkan.
- [x] Tes HTTP: validasi, versi 1, kebocoran ke author, otorisasi; Pint bersih.

## Comments

- Service `ReviewSubmitter::submit` (transaksi, kunci naskah + review): mengisi kolom `reviews`, status `completed`, `submitted_at`, membuat `review_revisions` versi 1 (`files = []`; lampiran di tiket 08), log `review_submitted` (tanpa isi review; deskripsi = nama reviewer) dan notifikasi `review_submitted` ke SE. Kirim kedua ditolak.
- Policy `ReviewPolicy::submit` (accepted + `view`): undangan belum diterima/ditolak/dibatalkan, naskah di luar review, ronde tertutup, atau review sudah terkirim = 403; review orang lain/jurnal lain = 404. Service mengulang penjaga di dalam transaksi.
- Route `journal.review.submit` (POST) dan `journal.review.history` (GET). Form kirim ada di halaman naskah reviewer (`reviewer.show`); setelah terkirim halaman menampilkan "Review Anda" baca-saja (edit: tiket 07). Menu Riwayat aktif; Riwayat memuat completed/declined/cancelled di jurnal URL (judul menaut ke review hanya bila selesai).
- SE membaca rekomendasi (label: Terima/Revisi minor/Revisi mayor/Tolak) dan kedua komentar di panel Reviewer lewat "Baca review". Isi review tidak muncul di halaman author (tes).
- Tes baru: `tests/Feature/Reviewer/SubmitReviewTest.php` (22). Total lulus; Pint bersih. Tampilan belum dilihat di browser.
