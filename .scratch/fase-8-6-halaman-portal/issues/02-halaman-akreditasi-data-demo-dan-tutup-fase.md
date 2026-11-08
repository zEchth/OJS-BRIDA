# 02: Halaman Akreditasi dengan daftar jurnal, data demo, dan penutupan Fase 8.6

**What to build:** Halaman publik **Akreditasi** (`/akreditasi`) menampilkan pengantar teks kaya (dari tiket 01) lalu **daftar jurnal ber-akreditasi** yang dibuat otomatis: hanya jurnal berstatus aktif yang kolom akreditasinya terisi, diurutkan menurut peringkat lalu nama, memuat nama jurnal, peringkat (mis. SINTA 2), ISSN/e-ISSN, dan tautan ke halaman jurnal. Daftar kosong menampilkan pesan ramah. Menu Akreditasi di navbar portal menuju halaman ini dengan penanda aktif. Setelah itu data demo diisi (ketiga halaman dengan konten contoh) dan fase ditutup: `docs/Progress.md` dan `docs/schema.sql` (naik versi) diperbarui.

**Blocked by:** 01 (tabel halaman portal, editor, dan pengelolaan)

**Status:** ready-for-agent

- [ ] `/akreditasi` menampilkan pengantar halaman dan daftar jurnal ber-akreditasi; halaman nonaktif atau kosong tetap menampilkan pesan ramah
- [ ] Daftar hanya memuat jurnal aktif dengan akreditasi terisi; jurnal arsip, belum aktif, dan tanpa akreditasi tidak pernah tampil
- [ ] Urutan menurut peringkat akreditasi lalu nama jurnal; tiap baris menaut ke halaman jurnalnya
- [ ] Menu Akreditasi di navbar portal menuju `/akreditasi` dengan penanda aktif
- [ ] Data demo mengisi ketiga halaman portal dengan konten contoh (seeder idempoten)
- [ ] `docs/Progress.md` dan `docs/schema.sql` diperbarui (versi naik)
- [ ] Tes fitur Pest (daftar otomatis, filter status, urutan, tautan, kosong, navbar) hijau; seluruh rangkaian tes hijau; Pint dijalankan
