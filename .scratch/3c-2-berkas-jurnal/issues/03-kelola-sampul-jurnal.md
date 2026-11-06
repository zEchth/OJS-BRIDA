# 03: Kelola sampul jurnal (unggah, ganti, hapus)

**What to build:** Admin Jurnal membuka tab "Sampul", mengunggah gambar sampul, menggantinya, atau menghapusnya. Sampul lama dihapus dari S3 saat diganti atau dihapus. Tanpa sampul, tampilan kembali ke gradien bawaan.

Lihat spec: `.scratch/3c-2-berkas-jurnal/spec.md` (keputusan 4, 6).

**Blocked by:** 01 (pola unggah S3 dan `<x-file-field>`)

**Status:** resolved

- [x] `CoverController` (edit/update/destroy) dan view `manage.cover`; tab "Sampul" aktif.
- [x] JPG/PNG/WEBP, maks 2 MB, min 300×400 px; PDF, GIF, dan SVG ditolak.
- [x] Path `journals/{id}/cover/{uuid}.{ext}`; kolom `journals.cover_image` diisi path.
- [x] Mengganti sampul menghapus objek lama; hapus mengosongkan kolom dan menghapus objek.
- [x] Tes (`CoverTest`): simpan+ganti, format ditolak, >2 MB, <300×400, hapus, hanya Admin Jurnal.

## Comments

- Tiket ditulis setelah pekerjaan selesai.
- Tidak ada crop/resize di server; `object-cover` menangani rasio.
