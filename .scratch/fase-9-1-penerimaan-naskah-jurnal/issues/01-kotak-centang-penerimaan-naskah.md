# 01: Kotak centang penerimaan naskah jurnal

**What to build:** Admin Jurnal dapat membuka atau menutup penerimaan naskah lewat kotak centang "Jurnal sedang menerima naskah" di Atur Jurnal (tab Umum, panel Kebijakan). Saat ditutup, jurnal hilang dari pilihan jurnal di wizard Kirim Naskah, pembuatan draft baru ditolak, dan draft lama tidak bisa dikirim dengan pesan penghalang yang jelas. Naskah yang sudah berjalan tidak terpengaruh. Beranda publik jurnal menampilkan penanda "Sedang menerima naskah" atau "Tidak menerima naskah". Nilai bawaan menerima naskah, sehingga jurnal yang ada tidak berubah perilaku.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Kolom `journals.accepting_submissions` (bawaan menerima) lewat migration; model `Journal` punya `acceptsSubmissions()`
- [x] Kotak centang di Atur Jurnal menyimpan dan memulihkan nilai; hanya Admin Jurnal jurnal itu yang bisa mengubah
- [x] Jurnal ditutup tidak muncul di pilihan jurnal wizard; pembuatan draft ke jurnal itu ditolak
- [x] Pengiriman draft ke jurnal ditutup ditolak tanpa mengubah naskah dan tanpa log; pesan penghalang jelas
- [x] Naskah yang sudah dikirim dan berjalan tidak terpengaruh
- [x] Beranda publik menampilkan penanda penerimaan naskah yang mengikuti kotak centang
- [x] Tes fitur Pest (kotak centang, otorisasi, wizard, pengiriman, naskah berjalan, penanda publik) hijau; Pint dijalankan
- [x] `docs/Progress.md` dan `docs/schema.sql` diperbarui

## Comments

Selesai. Seluruh suite hijau (1622 tes, 5757 assertion) dan Pint dijalankan di container `app`. Tampilan belum dicoba di browser. Factory `Journal` kini mengisi `accepting_submissions` agar model yang belum di-refresh tidak bernilai null. `docs/schema.sql` v3.14 dan `docs/Progress.md` diperbarui.
