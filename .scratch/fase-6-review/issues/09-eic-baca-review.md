# 09: EIC baca-saja review dan penanda Siap dievaluasi

**What to build:** EIC membuka review, riwayat, dan lampiran dari detail naskah editorial (baca-saja, tanpa notifikasi edit). Daftar dan detail SE menampilkan penanda **Siap dievaluasi** bila semua undangan aktif `completed` (minimal satu); status naskah tidak berubah. Story 17, 35.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 07 (dan 08 untuk lampiran)

**Status:** ready-for-agent

- [ ] EIC aktif di jurnal naskah dapat membaca review, riwayat, dan mengunduh lampiran; peran lain (Admin, Author, SE lain) 403.
- [ ] Penanda `Siap dievaluasi` muncul tepat saat kondisi terpenuhi; undangan `declined`/`cancelled` tidak dihitung; status dan tahap tidak berubah.
- [ ] Tes HTTP: akses EIC, penanda (0 undangan, sebagian selesai, semua selesai), isolasi jurnal; Pint bersih.
