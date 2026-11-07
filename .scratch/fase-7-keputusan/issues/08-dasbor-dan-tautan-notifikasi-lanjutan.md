# 08: Dasbor dan tautan notifikasi lanjutan

**What to build:** Kartu dasbor SE "Revisi Menunggu Diperiksa" menaut ke daftar yang sama persis (scope bersama). Semua notifikasi Fase 7 (`recommendation_sent`, `decision_made`, `revision_requested`, `revision_submitted`) menaut ke halaman yang tepat untuk penerimanya. Riwayat naskah author menampilkan `decision_made` dan `revision_uploaded` dengan label tetap tanpa membocorkan `description`. Story 43, 50.

**Blocked by:** 06

**Status:** ready-for-agent

- [ ] Kartu SE dan daftar memakai satu scope; jumlah sama persis.
- [ ] Tautan tiap jenis notifikasi diuji (penerima benar, halaman benar, otorisasi tetap berlaku).
- [ ] Daftar putih `SubmissionLog::AUTHOR_VISIBLE` dan label diperbarui; uji `description` rahasia tidak bocor.
- [ ] Tes HTTP; Pint bersih.
