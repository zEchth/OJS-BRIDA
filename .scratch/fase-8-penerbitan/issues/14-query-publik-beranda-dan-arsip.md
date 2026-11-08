# 14: Query publik, beranda jurnal, dan arsip edisi

**What to build:** Satu kelas query yang menjamin aturan tampil publik (naskah `published`, edisi `published`, jurnal `active`). Beranda `/j/{slug}` (deskripsi, fokus dan ruang lingkup, edisi dan artikel terbaru, Quick Menu), daftar arsip edisi, dan halaman edisi dengan daftar artikel berurutan.

**Blocked by:** 10.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Draft, terjadwal, ditarik, jurnal `archived` (di pencarian umum), dan jurnal lain tidak tampil (tes negatif).
- [x] Beranda, arsip, dan halaman edisi memakai `<x-layouts.public>` dan responsif.
- [x] Urutan artikel dan halaman sesuai edisi.
- [x] Tes lulus.
