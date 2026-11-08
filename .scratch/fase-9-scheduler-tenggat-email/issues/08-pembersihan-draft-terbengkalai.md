# 08: Pembersihan draft terbengkalai

**What to build:** Perintah terjadwal harian memberi peringatan ke author (in-app dan email) sejumlah hari sebelum draft yang tidak disentuh melewati batas waktu konfigurasi, lalu menghapus draft itu beserta berkas S3-nya. Batas umur dan hari peringatan diatur lewat konfigurasi (nilai awal diputuskan saat implementasi). Naskah yang sudah dikirim tidak pernah disentuh.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Peringatan terkirim sekali sebelum penghapusan; draft yang disentuh kembali tidak dihapus
- [ ] Draft kedaluwarsa dihapus bersama berkas S3-nya
- [ ] Naskah berstatus selain draft tidak tersentuh
- [ ] Menjalankan dua kali idempoten
- [ ] Tes Feature Pest dengan waktu dibekukan hijau; Pint dijalankan
