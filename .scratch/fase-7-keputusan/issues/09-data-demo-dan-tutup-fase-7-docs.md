# 09: Data demo dan tutup Fase 7 di dokumentasi

**What to build:** `DemoDataSeeder` memuat ronde, undangan, review, rekomendasi, keputusan, dan revisi contoh sehingga halaman Fase 5–7 bisa dilihat tanpa data manual. Perbarui `docs/Progress.md`: tanggal dan skema v3.4, status fase (7 selesai, 8 berikutnya), ringkasan Fase 7, keputusan desain baru mulai nomor 39 (termasuk EIC yang menandai `visible_to_author`, minor/major, ronde ulang otomatis), backlog baru dan yang dicoret, jumlah tes. Story 51.

**Blocked by:** 07, 08

**Status:** resolved

- [x] Seeder idempoten dan tes seeder (bila ada) hijau; naskah demo mencakup beberapa tahap alur.
- [x] `docs/Progress.md` diperbarui sesuai di atas; backlog Fase 5/6 yang selesai dicoret, pergantian SE dipindah ke Fase 9, catatan "undangan otomatis langsung notifikasi" masuk backlog.
- [x] Seluruh suite dan Pint hijau.

## Comments

- `DemoDataSeeder` menambah closure `$history` (ronde tertutup, review selesai + versi, rekomendasi SE, keputusan EIC) dan `$revisionFor` (putaran revisi; yang sudah dikirim memuat balasan dan satu berkas teks di S3, dibungkus try/catch). Dipasang pada naskah demo: menunggu keputusan (rekomendasi saja), perlu revisi (minor, tenggat +10 hari, review diteruskan), revisi dikirim (major, menunggu SE), dua naskah copyediting (accept), satu ditolak (reject). Semua bagian dilewati bila sudah ada sehingga aman dijalankan ulang.
- Tes: `tests/Feature/Schema/DemoDataSeederTest.php` (3: isi data, idempoten, halaman EIC/SE/author tanpa galat). Total 980 tes lulus; Pint bersih.
- `docs/Progress.md`: skema v3.4, Fase 7 selesai (ringkasan), keputusan desain 39–46, backlog diperbarui (yang selesai dicoret, pergantian SE dipindah ke Fase 9, catatan undangan otomatis ditambah).
