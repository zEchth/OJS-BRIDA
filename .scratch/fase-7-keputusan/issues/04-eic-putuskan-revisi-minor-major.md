# 04: EIC memutuskan revisi minor/major

**What to build:** EIC dapat memilih `minor_revision` atau `major_revision` pada form keputusan, dengan tenggat revisi (nilai awal dari pengaturan tenggat tahap jurnal, boleh diubah). Keputusan membuat `submission_revisions` (`awaiting_author`, `revision_number` berikutnya) dan status naskah → `revision_required`. Blok Keputusan author menampilkan jenis revisi, tenggat, dan label "terlambat" bila lewat; dasbor author mendapat kartu "Perlu Revisi" yang menaut ke naskah; notifikasi `revision_requested`. Story 11–12, 16–17 (revisi), 24–25.

**Blocked by:** 03

**Status:** resolved

- [x] Dua jenis revisi tersedia; tenggat divalidasi (tanggal masa depan) dan nilai awal dari pengaturan tahap.
- [x] `submission_revisions` dibuat tepat satu per keputusan revisi; nomor revisi berurutan.
- [x] Status → `revision_required`; ronde ditutup bila masih terbuka; log `decision_made`.
- [x] Kartu "Perlu Revisi" author sama persis dengan daftar yang ditautkan.
- [x] Tidak ada kebocoran data rahasia ke author (ulang uji tiket 03 untuk keputusan revisi).
- [x] Tes HTTP; Pint bersih.

## Comments

- `EditorialDecider::decide` kini menerima `minor_revision`/`major_revision` dan parameter `?Carbon $revisionDueDate`. Keputusan revisi: status `revision_required`, tahap `revision`, `due_at` naskah = tenggat revisi (NULL bila kosong), satu `submission_revisions` (`awaiting_author`, nomor = maks + 1) dalam transaksi yang sama.
- Tenggat dari input tanggal (`after:today`, diakhiri 23:59 hari itu). Nilai awal form = hari ini + durasi tahap `revision` jurnal; kosong bila tahap itu nonaktif. Tenggat diabaikan untuk accept/reject. Hanya ditampilkan; penegakan di Fase 9.
- `SubmissionNotifier::revisionRequested` (notifikasi `revision_requested`, bukan `decision_made`). Tautan notifikasi author menyusul di tiket 08.
- `AuthorDecisionLetters` menambah `due_date` (hanya selama revisi `awaiting_author`) dan blok author menampilkan `x-due-badge` (terlambat). Kartu dasbor author "Perlu Revisi" menaut ke `submissions.index?status=revision_required` (filter yang sama dengan kartu).
- Tes: `EicDecisionTest` (+10) dan `AuthorDecisionTest` (+6). Total 858 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
