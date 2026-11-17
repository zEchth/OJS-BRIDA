# 07: SE mengunggah galley PDF dan melengkapi metadata

**What to build:** Halaman Production per naskah `in_production` untuk SE yang ditugaskan: unggah, hapus, dan ganti galley PDF (dengan label), form metadata (kata kunci, bahasa, lisensi, daftar pustaka, DOI), dan penanda turunan "siap dijadwalkan" (minimal satu galley PDF dan metadata wajib terisi).

**Blocked by:** 06.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Hanya PDF (tipe dari isi) dan batas ukuran dipatuhi; berkas di S3 lewat controller + Policy.
- [x] Hapus/ganti galley hanya sebelum terbit.
- [x] Metadata tersimpan dan divalidasi (DOI unik).
- [x] "Siap dijadwalkan" turunan dari data, bukan status baru.
- [x] Hanya SE yang ditugaskan (dan EIC) yang bisa; tes otorisasi dan isolasi jurnal.

## Comments

- **Tab Produksi** di halaman detail naskah editorial (EIC: Semua Naskah; SE: Naskah Saya), sejajar dengan tab Copyediting dan Riwayat review. Tab pertama yang tersedia jadi bawaan (Produksi saat `in_production`); tab dibuka lewat hash `#produksi`, `#copyediting`, `#review`, dan semua aksi production kembali ke `#produksi`. Tab Copyediting tetap ada sebagai riwayat setelah naskah masuk production.
- `Policy`: `viewProduction` (EIC bukan penulis atau SE yang bertugas; sejak `in_production` termasuk `scheduled` dan `published`) dan `editProduction` (hanya `in_production` dan `scheduled`, yaitu sebelum terbit). `viewCopyediting` kini juga mencakup `scheduled` dan `published` (hanya baca).
- `ProductionManager` (transaksi + `lockForUpdate`): `addGalley` (PDF dari isi berkas, maks 20 MB dan 5 galley, label bawaan "PDF", `is_public = true`; opsi `replace_id` mengganti galley yang ada dan menghapus objek lama setelah commit), `removeGalley`, `saveMetadata`. Galley disimpan di path naskah `journals/{id}/submissions/{id}/` dan hanya disajikan lewat controller + Policy.
- Metadata: kata kunci (terisi awal dari kata kunci naskah), bahasa, lisensi (daftar CC di `App\Support\ArticleOptions`) *(diperbarui: bila naskah sudah menyetujui lisensi jurnal, lisensi tampil sebagai teks dan tidak bisa diganti; lihat `.scratch/lisensi-artikel-jurnal/`)*, daftar pustaka, DOI (format `10.xxxx/sufiks`, unik; tidak dapat diubah bila sudah `registered`). Pembuatan DOI otomatis ada di tiket 11.
- "Siap dijadwalkan" = `ProductionPanel::readiness()`: minimal satu galley PDF, bahasa, dan lisensi terisi; DOI tidak wajib. Turunan dari data, bukan status baru. Daftar centang tampil di panel "Kesiapan terbit".
- Aksi log baru: `production_galley_added`, `production_galley_removed`, `production_metadata_saved` (label editorial).
- Tes: `tests/Feature/Editorial/ProductionTest.php`.
- **Diperbarui oleh tiket 23:** "siap dijadwalkan" kini juga butuh pemeriksaan galley oleh author yang tuntas, dan galley terkunci selagi diperiksa author dan setelah disetujui (lihat `23-pemeriksaan-galley-oleh-author.md`).
