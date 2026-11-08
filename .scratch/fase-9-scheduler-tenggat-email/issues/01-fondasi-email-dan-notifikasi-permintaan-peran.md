# 01: Fondasi email dan notifikasi permintaan peran

**What to build:** Notifikasi penting dikirim lewat dua channel dari satu titik: in-app (tabel notifikasi kustom, dalam transaksi) dan email berbahasa Indonesia lewat queue Redis (diantrekan setelah commit). Jenis yang diemailkan: undangan reviewer, keputusan EIC ke author, permintaan revisi, penugasan SE, penugasan copy editor, artikel terbit, pergantian SE, permintaan peran baru, dan pengingat tenggat. Jenis informatif lain tetap in-app saja. Admin Jurnal aktif mendapat notifikasi dan email saat ada permintaan peran baru di jurnalnya. Email hanya ke akun aktif, tanpa preferensi pengguna, dan kegagalan kirim tidak menggagalkan aksi pengguna. Termasuk migration untuk tipe notifikasi/aksi log baru yang diperlukan Fase 9 dan pendaftaran jadwal Laravel.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Event yang disepakati mengirim notifikasi in-app dan email ke penerima yang benar; jenis informatif tidak mengirim email
- [x] Email diantrekan (bukan sinkron) dan kegagalan kirim tidak menggagalkan aksi pengguna
- [x] Akun nonaktif tidak menerima email
- [x] Permintaan peran baru memberi notifikasi dan email ke Admin Jurnal aktif jurnal itu saja
- [x] Tabel notifikasi bawaan Laravel tidak bentrok dengan tabel kustom
- [x] Migration, `docs/schema.sql`, dan tes skema diperbarui bila ada perubahan skema
- [x] Tes Feature Pest (`Mail::fake()`, `Queue::fake()`) hijau; Pint dijalankan

## Comments

- Satu pintu pengiriman email: event `created` pada `UserNotification` mengantrekan `NotificationMail` untuk jenis di `UserNotification::EMAIL_TYPES` (termasuk `editor_reassigned` dan `deadline_reminder` untuk tiket berikutnya). Pembuat notifikasi baru tidak perlu mengurus email.
- Migration baru menambah `user_notifications.journal_id` (nullable) agar notifikasi tanpa naskah (permintaan peran) bisa menautkan ke daftar permintaan pending. `docs/schema.sql` ke v3.12.
- Pendaftaran jadwal Laravel belum ada isinya; ditambahkan oleh tiket yang membuat perintah terjadwal pertama (02, 03, 06, atau 08).
- Empat tes Crossref diubah dari `Queue::assertNothingPushed()` ke `assertNotPushed(DepositArticleDoi::class)` karena email kini ikut diantrekan.
