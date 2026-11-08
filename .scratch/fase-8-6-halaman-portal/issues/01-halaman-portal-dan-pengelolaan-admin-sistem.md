# 01: Halaman Tentang dan Legalitas, beserta pengelolaan oleh Admin Sistem

**What to build:** Tiga halaman portal (Tentang, Legalitas, Akreditasi) tersedia otomatis sebagai data tetap. Admin Sistem mengelolanya lewat menu baru **Halaman Portal** di sidebar: daftar tiga halaman dengan status (terisi/kosong, aktif/nonaktif) dan aksi ubah, serta halaman ubah berisi judul, editor teks kaya (termasuk unggah gambar maksimal 5 MB), dan saklar aktif. Isi disimpan sebagai HTML ter-sanitasi. Pengunjung membuka **Tentang** dan **Legalitas** lewat navbar portal (rute `/tentang`, `/legalitas`) dengan tipografi seragam dan pesan ramah bila kosong atau nonaktif. Menu navbar portal untuk Tentang dan Legalitas menuju rute nyata dan menyala saat aktif. Akreditasi sudah bisa diedit pengantarnya di sini, tampilan publiknya menyusul di tiket 02.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Tiga halaman (`tentang`, `legalitas`, `akreditasi`) tersedia otomatis, tidak bisa dihapus, hanya diubah dan dinonaktifkan
- [ ] Menu "Halaman Portal" muncul di sidebar Admin Sistem dengan daftar status dan aksi ubah di kolom Aksi
- [ ] Halaman ubah memakai editor teks kaya; menempel teks dari Word tidak membawa gaya liar
- [ ] Input berisi `<script>`, atribut `onerror`, atau tautan `javascript:` tidak muncul di halaman publik; tag aman tetap utuh
- [ ] Unggah gambar menolak tipe selain JPG/PNG/WEBP dan berkas di atas 5 MB; hanya Admin Sistem yang bisa; gambar tersaji lewat rute publik
- [ ] `/tentang` dan `/legalitas` menampilkan isi halaman aktif; yang kosong atau nonaktif menampilkan pesan ramah, bukan 404
- [ ] Navbar portal menuju `/tentang` dan `/legalitas` dengan penanda aktif; layout publik jurnal tidak terpengaruh
- [ ] Admin Jurnal, EIC, author, dan tamu ditolak mengubah halaman portal dan mengunggah gambar
- [ ] Tes fitur Pest (sanitasi, otorisasi, halaman otomatis, kosong/nonaktif, unggah gambar, navbar) hijau; Pint dijalankan
