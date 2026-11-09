# 01: Pengingat terjadwal akreditasi berakhir

**What to build:** Perintah terjadwal harian (`accreditation:send-expiry-reminders`, pukul 03.00, tanpa tumpang tindih) memeriksa catatan akreditasi terbaru tiap jurnal aktif yang punya `valid_until`. Admin Jurnal aktif jurnal itu menerima notifikasi in-app dan email pada ambang sisa hari yang dikonfigurasi (bawaan 90, 30, dan 7 hari) serta satu pemberitahuan saat akreditasi sudah berakhir. Pesan memuat peringkat dan tanggal berakhir, dan menaut ke Atur Jurnal. Tiap ambang dikirim sekali per masa berlaku; memperbarui `valid_until` menghitung ulang ambang. Ambang diatur lewat `config/accreditation.php` (env `ACCREDITATION_REMINDER_DAYS`).

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Migration `accreditation_reminder_logs` (unik pada akreditasi, pengguna, ambang, dan `valid_until`); `docs/schema.sql` v3.16
- [x] Notifikasi `accreditation_expiring` dan `accreditation_expired` terkirim in-app dan email (masuk `EMAIL_TYPES`), tautan ke Atur Jurnal lewat `NotificationLink` hanya bagi Admin Jurnal yang berhak
- [x] Tiap ambang terkirim sekali; menjalankan perintah dua kali tidak mengirim ganda
- [x] Perintah yang terlewat beberapa hari hanya mengirim ambang terdekat yang belum terkirim, bukan semuanya
- [x] Mengubah `valid_until` (perpanjangan) membuat ambang dihitung ulang
- [x] Dilewati: jurnal tidak aktif, akun nonaktif, catatan tanpa `valid_until`, catatan yang sudah digantikan catatan lebih baru
- [x] Ambang dapat diubah lewat konfigurasi; daftar kosong mematikan pengingat sebelum berakhir
- [x] Tes Feature Pest dengan waktu dibekukan hijau; Pint dijalankan

## Comments

Selesai. `AccreditationExpiryReminder` + perintah `accreditation:send-expiry-reminders` (harian 03.00), `config/accreditation.php`, migration `accreditation_reminder_logs`. Ambang terdekat saja yang dikirim: mis. sisa 5 hari dengan ambang 90/30/7 hanya mengirim ambang 7. Tes: `tests/Feature/Manage/AccreditationReminderTest.php`.
