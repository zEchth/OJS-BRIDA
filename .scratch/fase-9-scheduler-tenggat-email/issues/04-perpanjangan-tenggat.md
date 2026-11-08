# 04: Perpanjangan tenggat

**What to build:** SE atau EIC memperpanjang tenggat review reviewer, tenggat revisi author, serta tenggat copyediting dan production, dengan tanggal baru (harus lebih lambat dari tenggat saat ini, diakhiri 23.59 WITA) dan alasan wajib. Tercatat di `deadline_extensions` dan log `deadline_extended`; pihak terkait diberi tahu (in-app dan email). Alasan hanya terlihat staf editorial; author melihat tanggal baru lewat notifikasi dan halaman. Tidak ada perpanjangan `response_due_at`. Pengingat dihitung ulang dari tenggat baru.

**Blocked by:** 01

**Status:** done

- [x] Hanya SE/EIC naskah itu yang dapat memperpanjang; Admin Jurnal, author, reviewer, jurnal lain ditolak (otorisasi sebelum validasi)
- [x] Tanggal baru wajib lebih lambat dari tenggat saat ini dan alasan wajib
- [x] Catatan `deadline_extensions` dan log tersimpan; pihak terkait diberi tahu
- [x] Alasan tidak terlihat author
- [x] Setelah perpanjangan, pengingat lama tidak terkirim dan pengingat baru mengikuti tenggat baru
- [x] Tes Feature Pest hijau; Pint dijalankan

## Comments

- `DeadlineExtender` + `DeadlineExtensionController` (rute `journal.editorial.deadlines.extend`) + policy `extendDeadline` (EIC aktif bukan penulis, atau SE yang bertugas, selama naskah berjalan). Target: `review` (hanya review `accepted` di ronde terbuka), `revision`, `copyediting` (assigned/in_progress), `production`. Revisi, copyediting, dan production juga menggeser `submissions.due_at` agar label dan kartu "Terlambat" sejalan.
- Tanggal diinput sebagai tanggal (akhir hari seperti penugasan copyediting), wajib lebih lambat dari tenggat saat ini dan setelah hari ini. `journal_stage_deadlines.max_extension_days` (sudah ada di form Tenggat Tahap) kini ditegakkan sebagai batas **sekali perpanjang** (selisih tenggat lama ke baru); kosong = tanpa batas. Tiket tidak menyebutnya, tapi pengaturannya sudah ada di UI sehingga dibiarkan tidak berefek akan menyesatkan.
- Jejak: `deadline_extensions` (tenggat lama/baru, alasan, pelaku) dan log `deadline_extended` (internal, tidak masuk daftar putih author). Notifikasi `deadline_extended` (in-app + email): pemegang tindakan (tanpa alasan) dan SE bila EIC yang memperpanjang.
- UI: tombol "Perpanjang" + modal di baris reviewer (review diterima), di samping badge tenggat tahap (revisi, production), dan di panel Copyediting.
- Pengingat dihitung ulang otomatis (dedup berkunci pada `due_at`); ada tes.
