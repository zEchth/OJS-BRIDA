# 03: Data demo dan tutup Fase 9.3

**What to build:** `DemoDataSeeder` menambahkan contoh yang bisa dicoba langsung: satu jurnal dengan akreditasi berakhir dalam kurang dari 30 hari (pengingat 30 hari terkirim bila perintah dijalankan), satu jurnal dengan akreditasi sudah berakhir, dan satu jurnal dengan akreditasi "perlu dilengkapi". Seeder idempoten. Dokumentasi diperbarui dan fase ditutup.

**Blocked by:** 01, 02

**Status:** ready-for-agent

- [ ] Data demo mencakup akreditasi segera berakhir, berakhir, dan perlu dilengkapi; menjalankan seeder dua kali tidak menggandakan
- [ ] Menjalankan `accreditation:send-expiry-reminders` pada data demo menghasilkan notifikasi untuk Admin Jurnal terkait
- [ ] `docs/Progress.md` dan `docs/schema.sql` (v3.16) diperbarui; suite penuh hijau; Pint dijalankan

## Comments
