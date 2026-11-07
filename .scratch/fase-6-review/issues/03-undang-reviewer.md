# 03: Undang reviewer dan kelola undangan

**What to build:** Dari detail naskah, SE mencari reviewer (nama/email) dari akun Reviewer aktif di jurnal, lalu mengundang. Undangan pertama membuat ronde review 1 dan memindahkan tahap naskah `editor_assignment → reviewer_response`. SE melihat daftar reviewer dengan status, dapat membatalkan undangan, dan mengundang ulang. Story 8–17 (kecuali penanda Siap dievaluasi), 38, 43–44.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 01, 02

**Status:** resolved

- [x] Kandidat: akun aktif, peran Reviewer aktif di jurnal naskah, bukan penulis/co-author berakun; jurnal lain dan akun nonaktif ditolak.
- [x] Undangan pertama membuat `review_rounds` ronde 1 + `reviews` status `invited` dengan `response_due_at` dari tahap `reviewer_response`; satu `submission_logs`.
- [x] Satu reviewer tidak bisa punya dua baris di ronde yang sama; undang ulang (declined/cancelled) mengaktifkan baris lama dan mencatat log.
- [x] SE membatalkan undangan atau review berjalan (`cancelled`); daftar reviewer menampilkan status, alasan tolak, tenggat, rekomendasi.
- [x] Notifikasi in-app `reviewer_invited` ke reviewer; semua perubahan dalam transaksi + `lockForUpdate`.
- [x] Otorisasi sebelum validasi; hanya SE yang ditugaskan. Tes HTTP: kandidat, ronde 1, tahap, duplikat, undang ulang, batal, otorisasi, isolasi; Pint bersih.

## Comments

- Service `ReviewInvitationManager` (`invite`, `cancel`, `candidates`): satu transaksi, naskah dikunci `lockForUpdate`, penjaga SE/status diulang di dalam transaksi. Kesalahan lewat `ReviewBlockedException`.
- Route di grup `role:section_editor`: `journal.editorial.assigned.reviewers.invite` (POST) dan `journal.editorial.assigned.reviews.cancel` (POST). `Submission::reviews()` (hasManyThrough) ditambahkan agar scoped binding `{review}` memberi 404 untuk review naskah lain.
- Policy `manageReviews` = `viewAsSectionEditor` + status `in_review`.
- Kandidat tambahan di luar spec: Section Editor naskah itu sendiri tidak bisa diundang jadi reviewer (konflik kepentingan).
- Tahap: hanya undangan pertama yang memindahkan `editor_assignment` → `reviewer_response` (dan `due_at` dari tahap itu); undangan berikutnya tidak mengubah tahap. Naskah tetap `in_review`. Perpindahan ke tahap `review` saat reviewer pertama menerima ditentukan di tiket 04.
- Undang ulang (declined/cancelled) mengaktifkan baris lama dan mengosongkan `responded_at`, `decline_reason`, `deadline`; log `reviewer_invited` dengan `meta.reinvited = true`. Log baru: `reviewer_invited`, `reviewer_cancelled` (deskripsi = nama reviewer, tidak masuk daftar putih author). `SubmissionLog::EDITORIAL_LABELS` dipakai riwayat EIC dan SE.
- UI: panel Reviewer di detail naskah SE (daftar status, cari nama/email via `?cari_reviewer=`, Undang/Undang ulang/Batalkan). Panel tidak tampil untuk EIC.
- Tes baru: `tests/Feature/Editorial/InviteReviewerTest.php` (38). Total 584 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
