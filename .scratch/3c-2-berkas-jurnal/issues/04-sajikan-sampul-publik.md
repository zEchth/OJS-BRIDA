# 04: Sajikan sampul di halaman publik

**What to build:** Sampul yang diunggah tampil di beranda, pencarian, dan halaman jurnal lewat route controller dengan cache, tanpa membuka bucket. Jurnal tanpa sampul tetap memakai gradien.

Lihat spec: `.scratch/3c-2-berkas-jurnal/spec.md` (keputusan 5).

**Blocked by:** 03

**Status:** resolved

- [x] `GET /j/{slug}/sampul` men-stream dari S3 dengan `Cache-Control: public, max-age=86400` dan ETag; `If-None-Match` → 304.
- [x] 404 bila belum ada sampul atau jurnal belum aktif.
- [x] `Journal::coverUrl()` menambah `?v={updated_at}` agar cache pecah saat sampul diganti.
- [x] `<x-journal-cover>` memakai `<img>` bila ada sampul, gradien bila tidak.
- [x] Tes: header cache+ETag+304, 404 tanpa sampul, 404 jurnal pending, beranda memakai gambar vs gradien.

## Comments

- Tiket ditulis setelah pekerjaan selesai.
