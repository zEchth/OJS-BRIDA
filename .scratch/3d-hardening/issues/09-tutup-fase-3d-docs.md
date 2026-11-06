# 09: Tutup fase 3D di dokumentasi

**What to build:** `docs/Progress.md` mencerminkan hasil fase 3D. Siapa pun yang melanjutkan ke 3C-2 dan Fase 4 bisa langsung tahu aturan baru: scoped bindings wajib untuk model jurnal, otorisasi tidak membaca sesi, dan cara menjalankan tes.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Dokumentasi).

**Blocked by:** 02, 03, 04, 05, 06, 07, 08

**Status:** resolved

- [x] Tabel status fase mendapat baris 3D dengan status selesai, ditempatkan sebelum 3C-2.
- [x] Bagian "Sudah dikerjakan" mendapat ringkasan Fase 3D.
- [x] Bagian "Keputusan desain yang perlu diingat" ditambah poin berikut:
  - otorisasi memakai jurnal di URL dan semua peran aktif, bukan sesi;
  - model terikat jurnal wajib diakses lewat scoped bindings dan Policy;
  - Admin Sistem boleh masuk area Kelola, tetapi tidak area editorial;
  - migration boleh diubah sampai Fase 10, setelah itu hanya migration baru;
  - jurnal tidak bisa diarsipkan selama ada naskah berjalan.
- [x] Bagian "Perintah harian" ditambah perintah menjalankan tes.
- [x] Referensi versi skema diperbarui ke v3.0.
- [x] Butir backlog yang terselesaikan atau berubah diperbarui.

## Comments

- `docs/Progress.md` diperbarui: header (tanggal, skema v3.0), aturan kerja tes, baris 3D di tabel fase, ringkasan Fase 3D, keputusan desain 9–15, perintah tes/Pint/DemoDataSeeder, dua baris di "Masalah yang pernah muncul", dan tiga butir backlog baru (tautan Kelola di Direktori Jurnal, sidebar Admin Sistem di Kelola, uji concurrency sungguhan).
- Catatan v2.3 diberi keterangan bahwa migration 000010 sudah dilebur.
- Database dev `ojs` dibangun ulang (`migrate:fresh --seed` + `DemoDataSeeder`) atas permintaan pengguna.
