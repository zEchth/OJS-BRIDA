# 05: Reviewer membaca naskah (double-blind)

**What to build:** Reviewer yang sudah menerima undangan membuka detail naskah versi aman: judul, abstrak, kata kunci, seksi, dan berkas yang ditandai `visible_to_reviewer`, tanpa data yang menyingkap author. Story 24–25, 31.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 04

**Status:** ready-for-agent

- [ ] View dibangun dari data terpilih (whitelist): tanpa nama, afiliasi, email, co-author, atau pelaku riwayat.
- [ ] Unduh hanya berkas `visible_to_reviewer` lewat controller + Policy; berkas lain 403; sebelum menerima undangan 403.
- [ ] Reviewer lain, undangan `declined`/`cancelled`, dan jurnal lain tidak bisa mengakses.
- [ ] `single_blind` dan `open` diperlakukan seperti `double_blind` dengan satu tes yang menyatakan perilaku sementara itu.
- [ ] Tes kebocoran: nama author tidak muncul di HTML; Pint bersih.
