# Spec: Fase 3C-2 — Template manuskrip dan sampul jurnal

Menjadi pola unggah/unduh berkas S3 untuk Fase 4 dan seterusnya.

## Keputusan (disepakati)

1. Template boleh diunduh publik bila aktif dan jurnal aktif; lewat controller. Admin Jurnal/Sistem bisa mengunduh semua.
2. Template: `docx, doc, odt, rtf, pdf`, maks 10 MB, divalidasi dari isi berkas.
3. Banyak template per jurnal; CRUD penuh (tambah, ubah label/bahasa/jenis naskah, ganti berkas, aktif/nonaktif, hapus). Ganti/hapus menghapus objek lama.
4. Sampul: `jpg, png, webp`, maks 2 MB, min 300×400 px, satu per jurnal, tanpa crop/resize. Hapus sampul kembali ke gradien.
5. Sampul disajikan lewat `/j/{slug}/sampul` (stream dari S3, ETag + Cache-Control); URL membawa `?v={updated_at}`.
6. Path: `journals/{id}/templates/{uuid}.{ext}`, `journals/{id}/cover/{uuid}.{ext}`; nama asli di DB.
7. Arsip jurnal tidak menyentuh berkas. Pembersihan berkas jurnal terhapus masuk backlog.
8. Tes Pest dengan `Storage::fake('s3')`; `.env.example` dibetulkan ke RustFS.
