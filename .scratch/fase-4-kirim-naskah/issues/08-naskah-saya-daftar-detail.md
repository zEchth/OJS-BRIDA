# 08: Naskah Saya — daftar, detail, dan unduh

**What to build:** Author melihat semua naskahnya di semua jurnal, memfilter menurut status, membuka detail naskah (metadata, penulis, berkas, status, riwayat), mengunduh berkasnya sendiri, dan melanjutkan draft ke langkah pertama yang belum selesai. Naskah terkirim bersifat hanya baca.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (story 40–47).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Daftar: `BR-{id}`, judul (draft tanpa judul tampil "(Draft tanpa judul)"), jurnal, status (badge), tanggal; filter status; paginasi; keadaan kosong memakai `<x-empty-state>`; hanya naskah milik pengguna.
- [ ] Detail: metadata, penulis berurutan, berkas dengan tautan unduh (lewat Policy), status, dan riwayat. Draft menampilkan tombol lanjutkan ke langkah pertama yang belum lengkap.
- [ ] Riwayat memakai daftar putih aksi: `submitted`, `desk_rejected`, `decision_made`, `revision_uploaded`, `published`, `withdrawn`. Tampilan = label tetap per aksi + tanggal + perpindahan status, bukan kolom `description`; `description` hanya untuk aksi milik author (`submitted`, `withdrawn`, `revision_uploaded`). Aksi lain (mis. `editor_assigned`, `reviewer_invited`, `review_submitted`, `recommendation_sent`, `deadline_extended`) dan aksi baru yang belum terdaftar tersembunyi. Tes memasukkan log aksi internal dan memastikan tidak tampil.
- [ ] Naskah terkirim tidak menyediakan aksi edit; mencoba membuka langkah wizard untuk naskah terkirim ditolak.
- [ ] Naskah dan berkas author lain → 404/403.
- [ ] Tes HTTP: hanya naskah sendiri tampil, filter status, detail dan unduh sendiri, isolasi lintas author, tombol lanjutkan hanya untuk draft.

## Comments
