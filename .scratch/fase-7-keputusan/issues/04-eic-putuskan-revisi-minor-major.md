# 04: EIC memutuskan revisi minor/major

**What to build:** EIC dapat memilih `minor_revision` atau `major_revision` pada form keputusan, dengan tenggat revisi (nilai awal dari pengaturan tenggat tahap jurnal, boleh diubah). Keputusan membuat `submission_revisions` (`awaiting_author`, `revision_number` berikutnya) dan status naskah → `revision_required`. Blok Keputusan author menampilkan jenis revisi, tenggat, dan label "terlambat" bila lewat; dasbor author mendapat kartu "Perlu Revisi" yang menaut ke naskah; notifikasi `revision_requested`. Story 11–12, 16–17 (revisi), 24–25.

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] Dua jenis revisi tersedia; tenggat divalidasi (tanggal masa depan) dan nilai awal dari pengaturan tahap.
- [ ] `submission_revisions` dibuat tepat satu per keputusan revisi; nomor revisi berurutan.
- [ ] Status → `revision_required`; ronde ditutup bila masih terbuka; log `decision_made`.
- [ ] Kartu "Perlu Revisi" author sama persis dengan daftar yang ditautkan.
- [ ] Tidak ada kebocoran data rahasia ke author (ulang uji tiket 03 untuk keputusan revisi).
- [ ] Tes HTTP; Pint bersih.
