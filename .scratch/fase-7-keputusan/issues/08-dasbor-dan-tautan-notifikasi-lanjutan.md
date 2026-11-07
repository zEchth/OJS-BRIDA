# 08: Dasbor dan tautan notifikasi lanjutan

**What to build:** Kartu dasbor SE "Revisi Menunggu Diperiksa" menaut ke daftar yang sama persis (scope bersama). Semua notifikasi Fase 7 (`recommendation_sent`, `decision_made`, `revision_requested`, `revision_submitted`) menaut ke halaman yang tepat untuk penerimanya. Riwayat naskah author menampilkan `decision_made` dan `revision_uploaded` dengan label tetap tanpa membocorkan `description`. Story 43, 50.

**Blocked by:** 06

**Status:** resolved

- [x] Kartu SE dan daftar memakai satu scope; jumlah sama persis.
- [x] Tautan tiap jenis notifikasi diuji (penerima benar, halaman benar, otorisasi tetap berlaku).
- [x] Daftar putih `SubmissionLog::AUTHOR_VISIBLE` dan label diperbarui; uji `description` rahasia tidak bocor.
- [x] Tes HTTP; Pint bersih.

## Comments

- Scope bersama `Submission::scopeRevisionAwaitingCheck` (status `revision_submitted`) dipakai kartu SE "Revisi Menunggu Diperiksa" dan filter `revisi_diperiksa` di Naskah Saya SE. `stat-grid` mendukung 5 kartu.
- Sidebar SE: "Evaluasi Review" (filter `siap_dievaluasi`) dan "Periksa Revisi" (filter `revisi_diperiksa`) kini aktif; "Naskah Saya" tidak ikut aktif saat salah satu filter itu dipakai (`Navigation` menerima elemen kelima = filter).
- `NotificationLink`: `recommendation_sent` → detail naskah EIC (`viewAsEditor`); `decision_made` dan `revision_requested` → detail naskah author (`view`); `revision_submitted` → detail naskah SE (`viewAsSectionEditor`). Penerima yang tak lagi berhak mendapat teks tanpa tautan.
- Daftar putih riwayat author tidak berubah: `decision_made` dan `revision_uploaded` sudah ada; `recommendation_sent`, `revision_checked`, `reviewer_invited` tersembunyi (diuji, termasuk `description` rahasia). Aksi internal tampil di riwayat editorial.
- Tes: `tests/Feature/Notifications/Phase7LinksAndDashboardTest.php` (26). Total lulus; Pint bersih. Tampilan belum dilihat di browser.
