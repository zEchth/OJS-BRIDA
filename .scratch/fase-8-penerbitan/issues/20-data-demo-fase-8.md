# 20: Data demo Fase 8

**What to build:** `DemoDataSeeder` (idempoten) diperluas dengan naskah di tiap tahap Fase 8: copyediting berjalan, menunggu persetujuan author, production, edisi draft, edisi terbit dengan artikel dan galley, dan satu naskah dihentikan.

**Blocked by:** 10, 19.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Seeder bisa dijalankan berulang tanpa duplikat.
- [x] Halaman publik dan dasbor menampilkan data demo yang masuk akal.
- [x] Catatan: berkas demo butuh S3 siap.

## Comments

- `DemoDataSeeder` (Jurnal Riset Teknologi Daerah) diperluas dengan helper idempoten (`updateOrInsert` per kunci alami, naskah dikenali dari judul): **copyediting berjalan** (dua yang sudah ada) dan **menunggu jawaban author** (hasil sunting terkirim + berkas sunting yang terlihat author); **production** siap (galley privat, metadata, masuk edisi draf Vol. 2 No. 1 "Edisi Perencanaan Kota") dan belum siap (tanpa galley); **dua edisi terbit** (Vol. 1 No. 1 dan No. 2, 2026) berisi tiga artikel dengan penulis, galley publik, DOI `registered`, dan halaman; **satu naskah dihentikan** (log `terminated`, copyediting `cancelled`, notifikasi ke author).
- Tiga artikel contoh dari `DatabaseSeeder` (jurnal lain) dilengkapi penulis, galley publik, kata kunci, dan halaman, sehingga pencarian penulis, tombol PDF, dan sitasi di data demo tidak lagi kosong (menutup catatan tiket 16 dan 17).
- Berkas (galley PDF kecil, berkas sunting) ditulis ke S3 sebisanya: bila penyimpanan belum siap, baris tetap dibuat dan unduhan 404 sampai seeder dijalankan ulang. Diuji di dev: unduhan PDF 200 `application/pdf`.
- Dijalankan: `docker compose exec app php artisan db:seed --class=DemoDataSeeder`. Dijalankan dua kali di dev: jumlah baris semua tabel terkait tidak berubah.
- Tes: `tests/Feature/Schema/DemoDataSeederTest.php` (idempotensi diperluas ke tabel Fase 8, naskah tiap tahap, dan halaman publik, pencarian, serta halaman EIC dan Admin Jurnal dengan data demo). Dasbor EIC dan Section Editor sudah dihapus sebelumnya, jadi yang diperiksa adalah daftar dan halaman yang menggantikannya.
