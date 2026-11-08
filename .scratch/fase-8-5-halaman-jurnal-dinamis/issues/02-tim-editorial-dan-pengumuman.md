# 02: Editorial Team dan Announcements dinamis

**What to build:** Admin Jurnal mengelola **Tim Editorial** dan **Pengumuman** dari area manage, dan pembaca melihatnya lewat menu navbar jurnal.

*Tim Editorial:* anggota terstruktur (nama, peran, afiliasi, ORCID, email opsional dengan saklar tampil, foto opsional dengan avatar inisial sebagai cadangan, urutan). Peran dikelola per jurnal, bisa ditambah, dan urutannya bisa diatur. Pengantar teks kaya disimpan di halaman standar `editorial-board` yang sudah ada. Halaman publik merender pengantar lalu kartu per peran (satu kolom di HP, tautan ORCID di tab baru, pesan ramah bila kosong).

*Pengumuman:* judul, slug unik per jurnal, isi teks kaya, gambar sampul opsional, tanggal terbit (boleh terjadwal), tanggal kedaluwarsa opsional, status draf/terbit, dan sematan. Daftar kelola menampilkan status (draf, terjadwal, terbit, kedaluwarsa). Publik hanya melihat yang terbit, waktunya sudah tiba, dan belum kedaluwarsa: daftar tersemat dulu lalu terbaru, 10 per halaman, plus halaman detail via slug dan pesan ramah bila kosong. Menu Editorial Team dan Announcements di navbar menuju halaman ini dengan penanda aktif (daftar maupun detail).

**Blocked by:** 01 (komponen editor teks kaya, sanitasi, unggah gambar)

**Status:** ready-for-agent

- [ ] Admin Jurnal bisa menambah, mengubah, menghapus, dan mengurutkan anggota dan peran; foto divalidasi (JPG/PNG/WEBP, maksimal 5 MB)
- [ ] Halaman Editorial Team mengelompokkan anggota per peran sesuai urutan; email tersembunyi kecuali dipilih tampil; kosong menampilkan pesan ramah
- [ ] Admin Jurnal bisa membuat pengumuman sebagai draf, menerbitkan, menjadwalkan, mengatur kedaluwarsa, menyematkan, dan menghapusnya
- [ ] Publik tidak melihat draf, yang terjadwal belum tiba waktunya, atau yang kedaluwarsa; tersemat tampil paling atas; paginasi 10 per halaman
- [ ] Detail pengumuman terbuka lewat slug yang unik per jurnal; draf atau kedaluwarsa dari alamat langsung tidak bisa dibuka publik
- [ ] Menu Editorial Team dan Announcements di navbar jurnal mengarah benar dan menyala saat aktif
- [ ] Entri menu manage baru (Tim Editorial, Pengumuman) tersedia; hanya Admin Jurnal jurnal itu yang bisa mengelola, peran lain dan jurnal lain ditolak
- [ ] Tampilan rapi di HP dan desktop sesuai `docs/UI.md`
- [ ] Tes fitur Pest (CRUD, urutan, aturan tampil publik, slug unik, otorisasi, navbar) hijau; Pint dijalankan
