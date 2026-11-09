# 01: Pengingat terjadwal akreditasi berakhir

**What to build:** Perintah terjadwal harian (`accreditation:send-expiry-reminders`, pukul 03.00, tanpa tumpang tindih) memeriksa catatan akreditasi terbaru tiap jurnal aktif yang punya `valid_until`. Admin Jurnal aktif jurnal itu menerima notifikasi in-app dan email pada ambang sisa hari yang dikonfigurasi (bawaan 90, 30, dan 7 hari) serta satu pemberitahuan saat akreditasi sudah berakhir. Pesan memuat peringkat dan tanggal berakhir, dan menaut ke Atur Jurnal. Tiap ambang dikirim sekali per masa berlaku; memperbarui `valid_until` menghitung ulang ambang. Ambang diatur lewat `config/accreditation.php` (env `ACCREDITATION_REMINDER_DAYS`).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Migration `accreditation_reminder_logs` (unik pada akreditasi, pengguna, ambang, dan `valid_until`); `docs/schema.sql` v3.16
- [ ] Notifikasi `accreditation_expiring` dan `accreditation_expired` terkirim in-app dan email (masuk `EMAIL_TYPES`), tautan ke Atur Jurnal lewat `NotificationLink` hanya bagi Admin Jurnal yang berhak
- [ ] Tiap ambang terkirim sekali; menjalankan perintah dua kali tidak mengirim ganda
- [ ] Perintah yang terlewat beberapa hari hanya mengirim ambang terdekat yang belum terkirim, bukan semuanya
- [ ] Mengubah `valid_until` (perpanjangan) membuat ambang dihitung ulang
- [ ] Dilewati: jurnal tidak aktif, akun nonaktif, catatan tanpa `valid_until`, catatan yang sudah digantikan catatan lebih baru
- [ ] Ambang dapat diubah lewat konfigurasi; daftar kosong mematikan pengingat sebelum berakhir
- [ ] Tes Feature Pest dengan waktu dibekukan hijau; Pint dijalankan

## Comments
