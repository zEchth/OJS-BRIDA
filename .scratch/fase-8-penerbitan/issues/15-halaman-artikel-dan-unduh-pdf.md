# 15: Halaman artikel dan Unduh PDF

**What to build:** Halaman artikel (judul, penulis, afiliasi, abstrak, kata kunci, tanggal, edisi, DOI tertaut, lisensi, daftar pustaka) dan tombol Unduh PDF lewat controller yang mengecek status terbit lalu mengalirkan berkas S3.

**Blocked by:** 14.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Artikel tak terbit: halaman dan unduhan 404.
- [x] Path S3 tidak pernah terbuka ke publik.
- [x] Hanya galley `is_public` yang diunduh.
- [x] Tes lulus.
