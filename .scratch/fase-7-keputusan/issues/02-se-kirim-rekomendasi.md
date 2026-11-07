# 02: Section Editor mengirim rekomendasi

**What to build:** SE yang ditugaskan membuka form rekomendasi di detail naskah: ringkasan semua review ronde (rekomendasi, komentar, komentar rahasia, lampiran), pilihan accept/minor_revision/major_revision/reject, dan komentar untuk EIC. Syarat minimal satu review `completed` di ronde terbuka. Bila masih ada undangan aktif, tampil peringatan dan konfirmasi. Kirim bersifat final: ronde ditutup, naskah `awaiting_decision` tahap `eic_decision`, EIC dapat notifikasi `recommendation_sent`, log `recommendation_sent` tercatat. Story 1–7, 48.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Hanya SE yang ditugaskan, naskah `in_review`, bukan penulis naskah; otorisasi sebelum validasi dan diulang di dalam transaksi `lockForUpdate`.
- [ ] Ditolak bila tidak ada review `completed` di ronde terbuka.
- [ ] Undangan aktif memicu peringatan/konfirmasi; undangan itu ikut terkunci saat ronde ditutup.
- [ ] Ronde ditutup (`ReviewRound::isOpen()` false), edit review dan lampiran terkunci.
- [ ] Ganda-klik/dua tab tidak membuat dua rekomendasi; rekomendasi tidak dapat diubah.
- [ ] Notifikasi ke EIC; log masuk daftar aksi editorial; tidak terlihat author.
- [ ] Tes HTTP: syarat, peringatan, penutupan ronde, status/tahap, final, otorisasi, isolasi jurnal; Pint bersih.
