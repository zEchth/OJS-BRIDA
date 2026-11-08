# 06: Penerbitan otomatis edisi terjadwal

**What to build:** Perintah terjadwal tiap jam menerbitkan edisi `scheduled` yang tanggal jadwalnya (00.00 WITA) sudah lewat, lewat `IssuePublisher` yang sama dengan tombol manual, pelaku "Sistem". Bila syarat gagal (mis. artikel kehilangan galley), edisi tetap `scheduled`, EIC diberi tahu sekali (in-app dan email), dan tidak dicoba terus tanpa perubahan. Tombol terbit manual tetap ada. Alur Crossref mengikuti penerbitan yang ada.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Edisi jatuh tempo terbit bersama semua artikelnya; yang belum jatuh tempo, `draft`, atau jurnal terarsip tidak tersentuh
- [ ] Syarat gagal membuat edisi tetap `scheduled` dan EIC diberi tahu sekali
- [ ] Menjalankan dua kali idempoten
- [ ] Log mencatat pelaku "Sistem"; notifikasi author seperti terbit manual
- [ ] Tombol manual tetap bekerja untuk `draft` dan `scheduled`
- [ ] Tes Feature Pest dengan waktu dibekukan dan `Http::fake()` untuk Crossref hijau; Pint dijalankan
