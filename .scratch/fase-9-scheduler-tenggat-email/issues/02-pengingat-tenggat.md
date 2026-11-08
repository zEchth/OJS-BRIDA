# 02: Pengingat tenggat

**What to build:** Perintah terjadwal mengirim pengingat tenggat (notifikasi in-app dan email) sebelum tenggat (`reminder_days_before`) dan berulang setelah terlambat (`overdue_reminder_every_days`), per tahap jurnal. Penerima = pemegang tindakan: reviewer (review dan `response_due_at`), author (revisi), copy editor (copyediting), SE (evaluasi, production), EIC (screening, keputusan; production bila tanpa SE). Pengingat terlambat juga dikirim ke pengelola tahap (SE, atau EIC bila tahap milik SE). Nilai 0 mematikan jenis pengingat itu. Dedup lewat `reminder_logs` berkunci naskah, pengguna, tahap, dan `due_at`. Tidak ada pengingat untuk naskah berstatus akhir, tahap yang sudah berganti, akun nonaktif, atau jurnal terarsip. Admin Jurnal dapat mengatur kedua nilai per tahap.

**Blocked by:** 01

**Status:** done

- [x] Pengingat sebelum tenggat terkirim sesuai `reminder_days_before`; pengingat terlambat berulang sesuai interval
- [x] Penerima benar per tahap, dan pengelola ikut diberi tahu saat terlambat
- [x] Menjalankan perintah dua kali tidak mengirim ganda
- [x] Nilai 0 mematikan jenis pengingat terkait
- [x] Tidak terkirim untuk naskah berstatus akhir, tahap berganti, akun nonaktif, jurnal terarsip
- [x] Perubahan `due_at` membuat pengingat dihitung ulang
- [x] Admin Jurnal mengatur nilai pengingat per tahap; yang lain ditolak
- [x] Tes Feature Pest dengan waktu dibekukan hijau; Pint dijalankan

## Comments

- `DeadlineReminderSender` (perintah `reminders:send-deadline`, terjadwal tiap jam tanpa tumpang tindih) memindai empat sumber tenggat: undangan dan review reviewer, revisi author, copyediting, dan tahap di naskah (screening, penugasan editor, evaluasi, keputusan EIC, pemeriksaan revisi, production). Pengingat dikirim sebagai notifikasi `deadline_reminder` (in-app + email lewat tiket 01) dan dicatat di `reminder_logs` (channel `email`, satu baris per penerima).
- Penerima: pemegang tindakan (reviewer; author untuk revisi; Copy Editor saat menyusun atau memperbaiki; Section Editor, atau EIC bila tanpa SE, saat menunggu penutupan copyediting atau di tahap milik SE; EIC untuk screening dan keputusan). Pengelola hanya diberi tahu saat terlambat: SE untuk item reviewer, author, dan Copy Editor; EIC untuk item milik SE. Fase copyediting "menunggu author" tidak memicu pengingat.
- `overdue_reminder_every_days = 0` diartikan satu pengingat terlambat saja, tidak diulang (mengikuti komentar skema "0 = tidak diulang"); `reminder_days_before = 0` mematikan pengingat sebelum tenggat. Tahap nonaktif tidak memicu apa pun.
- Dedup pengingat pengelola berkunci naskah, penerima, tahap, dan tenggat; dua reviewer dengan tenggat identik pada naskah yang sama berbagi satu pengingat terlambat untuk SE.
- Form Tenggat Tahap Admin Jurnal sudah punya kolom pengingat; tiket ini menambah tesnya.
