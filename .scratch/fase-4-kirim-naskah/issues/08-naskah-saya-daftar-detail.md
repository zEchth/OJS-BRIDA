# 08: Naskah Saya — daftar, detail, dan unduh

**What to build:** Author melihat semua naskahnya di semua jurnal, memfilter menurut status, membuka detail naskah (metadata, penulis, berkas, status, riwayat), mengunduh berkasnya sendiri, dan melanjutkan draft ke langkah pertama yang belum selesai. Naskah terkirim bersifat hanya baca.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (story 40–47).

**Blocked by:** 02

**Status:** resolved

- [x] Daftar: `BR-{id}`, judul (draft tanpa judul tampil "(Draft tanpa judul)"), jurnal, status (badge), tanggal; filter status; paginasi; keadaan kosong memakai `<x-empty-state>`; hanya naskah milik pengguna.
- [x] Detail: metadata, penulis berurutan, berkas dengan tautan unduh (lewat Policy), status, dan riwayat. Draft menampilkan tombol lanjutkan ke langkah pertama yang belum lengkap.
- [x] Riwayat memakai daftar putih aksi: `submitted`, `desk_rejected`, `decision_made`, `revision_uploaded`, `published`, `withdrawn`. Tampilan = label tetap per aksi + tanggal + perpindahan status, bukan kolom `description`; `description` hanya untuk aksi milik author (`submitted`, `withdrawn`, `revision_uploaded`). Aksi lain (mis. `editor_assigned`, `reviewer_invited`, `review_submitted`, `recommendation_sent`, `deadline_extended`) dan aksi baru yang belum terdaftar tersembunyi. Tes memasukkan log aksi internal dan memastikan tidak tampil.
- [x] Naskah terkirim tidak menyediakan aksi edit; mencoba membuka langkah wizard untuk naskah terkirim ditolak.
- [x] Naskah dan berkas author lain → 404/403.
- [x] Tes HTTP: hanya naskah sendiri tampil, filter status, detail dan unduh sendiri, isolasi lintas author, tombol lanjutkan hanya untuk draft.

## Comments

- Route: `GET /submissions` (`submissions.index`) dan `GET /submissions/{submission}` (`submissions.show`), didaftarkan **setelah** grup wizard supaya `/submissions/new` tidak tertangkap `{submission}` (diuji). Menu sidebar Author "Naskah Saya" aktif (`submissions.*`); judul di dasbor Author kini menautkan ke detail. Tombol layar sukses (tiket 07) otomatis menjadi "Ke Naskah Saya".
- Daftar: naskah milik pengguna di semua jurnal, urut pembaruan terbaru, 10 per halaman, filter status (nilai tak dikenal diabaikan), dua keadaan kosong (belum ada naskah / filter tanpa hasil). Draft tanpa judul tampil "(Draft tanpa judul)".
- Detail: `Gate::authorize('view')` (403 untuk orang lain termasuk Admin Jurnal sampai Fase 5). Berkas hanya dari tahap `submission` (daftar putih tahap; tahap lain, mis. lampiran review, tersembunyi secara bawaan). Tidak ada aksi edit pada naskah terkirim.
- Lanjutkan draft: `Submission::resumeRoute()` → persyaratan → upload → metadata → konfirmasi (langkah pertama yang belum lengkap), diuji untuk keempat keadaan.
- **Riwayat untuk author** (keputusan akhir): daftar putih `SubmissionLog::AUTHOR_VISIBLE` = `submitted, desk_rejected, decision_made, revision_uploaded, published, withdrawn`, dengan label tetap + tanggal + perpindahan status; `description` hanya untuk `AUTHOR_OWN_ACTIONS` (`submitted, withdrawn, revision_uploaded`); pelaku tidak ditampilkan; aksi lain dan aksi baru yang belum terdaftar tersembunyi (diuji, termasuk `description` rahasia yang tidak boleh bocor). Catatan untuk Fase 7: isi keputusan/surat keputusan perlu tampilan tersendiri (bukan lewat `description` riwayat).
- 369 tes lulus (+19); Pint bersih. Tampilan belum dilihat di browser.
