# 03: Undang reviewer dan kelola undangan

**What to build:** Dari detail naskah, SE mencari reviewer (nama/email) dari akun Reviewer aktif di jurnal, lalu mengundang. Undangan pertama membuat ronde review 1 dan memindahkan tahap naskah `editor_assignment → reviewer_response`. SE melihat daftar reviewer dengan status, dapat membatalkan undangan, dan mengundang ulang. Story 8–17 (kecuali penanda Siap dievaluasi), 38, 43–44.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 01, 02

**Status:** ready-for-agent

- [ ] Kandidat: akun aktif, peran Reviewer aktif di jurnal naskah, bukan penulis/co-author berakun; jurnal lain dan akun nonaktif ditolak.
- [ ] Undangan pertama membuat `review_rounds` ronde 1 + `reviews` status `invited` dengan `response_due_at` dari tahap `reviewer_response`; satu `submission_logs`.
- [ ] Satu reviewer tidak bisa punya dua baris di ronde yang sama; undang ulang (declined/cancelled) mengaktifkan baris lama dan mencatat log.
- [ ] SE membatalkan undangan atau review berjalan (`cancelled`); daftar reviewer menampilkan status, alasan tolak, tenggat, rekomendasi.
- [ ] Notifikasi in-app `reviewer_invited` ke reviewer; semua perubahan dalam transaksi + `lockForUpdate`.
- [ ] Otorisasi sebelum validasi; hanya SE yang ditugaskan. Tes HTTP: kandidat, ronde 1, tahap, duplikat, undang ulang, batal, otorisasi, isolasi; Pint bersih.
