# 02: Tampilan publik akreditasi dan penyembunyian otomatis saat kedaluwarsa

**What to build:** Halaman Akreditasi portal dan sidebar jurnal hanya menampilkan akreditasi yang sedang berlaku. Halaman Akreditasi menampilkan peringkat (bertaut ke profil SINTA bila ada), "Berlaku s.d.", dan urut peringkat terbaik lalu nama. Sidebar jurnal menampilkan peringkat, masa berlaku, nomor SK, dan tautan "Verifikasi di SINTA". Akreditasi yang sudah berakhir atau belum mulai tidak tampil di mana pun di publik, tanpa tindakan admin.

**Blocked by:** 01

**Status:** done

- [x] Jurnal dengan akreditasi kedaluwarsa atau belum mulai tidak tampil di halaman Akreditasi, beranda jurnal, dan sidebar
- [x] Halaman Akreditasi menampilkan masa berlaku dan tautan verifikasi SINTA, berurutan menurut peringkat lalu nama
- [x] Sidebar jurnal menampilkan SK dan tautan "Verifikasi di SINTA"
- [x] Daftar jurnal beranda dan portal memuat akreditasi tanpa N+1 (eager load)
- [x] Tes fitur Pest hijau; Pint dijalankan

## Comments

Selesai. Seluruh suite hijau (1643 tes, 5821 assertion). Tampilan belum dicoba di browser. Pengingat terjadwal menjelang berakhir sengaja tidak dibuat (lihat Out of Scope di spec).
