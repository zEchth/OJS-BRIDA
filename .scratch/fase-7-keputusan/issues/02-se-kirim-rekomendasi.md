# 02: Section Editor mengirim rekomendasi

**What to build:** SE yang ditugaskan membuka form rekomendasi di detail naskah: ringkasan semua review ronde (rekomendasi, komentar, komentar rahasia, lampiran), pilihan accept/minor_revision/major_revision/reject, dan komentar untuk EIC. Syarat minimal satu review `completed` di ronde terbuka. Bila masih ada undangan aktif, tampil peringatan dan konfirmasi. Kirim bersifat final: ronde ditutup, naskah `awaiting_decision` tahap `eic_decision`, EIC dapat notifikasi `recommendation_sent`, log `recommendation_sent` tercatat. Story 1–7, 48.

**Blocked by:** 01

**Status:** resolved

- [x] Hanya SE yang ditugaskan, naskah `in_review`, bukan penulis naskah; otorisasi sebelum validasi dan diulang di dalam transaksi `lockForUpdate`.
- [x] Ditolak bila tidak ada review `completed` di ronde terbuka.
- [x] Undangan aktif memicu peringatan/konfirmasi; undangan itu ikut terkunci saat ronde ditutup.
- [x] Ronde ditutup (`ReviewRound::isOpen()` false), edit review dan lampiran terkunci.
- [x] Ganda-klik/dua tab tidak membuat dua rekomendasi; rekomendasi tidak dapat diubah.
- [x] Notifikasi ke EIC; log masuk daftar aksi editorial; tidak terlihat author.
- [x] Tes HTTP: syarat, peringatan, penutupan ronde, status/tahap, final, otorisasi, isolasi jurnal; Pint bersih.

## Comments

- Service `RecommendationSender::send` (satu transaksi, naskah dan ronde `lockForUpdate`, penjaga SE diulang di dalam). Kesalahan lewat `ReviewBlockedException`; konfirmasi undangan aktif memakai field `confirm_active`.
- Route `journal.editorial.assigned.recommendation.store` (POST), Policy `sendRecommendation` (= `manageReviews`). Setelah rekomendasi, naskah `awaiting_decision` sehingga kirim ulang dari tab lain mendapat 403.
- Panel `recommendation-panel` di detail naskah SE: form (saat ada review selesai), pesan syarat (bila belum), dan rekomendasi terkirim (baca-saja). EIC melihat rekomendasi di tiket 03.
- `SubmissionNotifier::recommendationSent` ke semua EIC aktif; log `recommendation_sent` hanya di `EDITORIAL_LABELS` (tidak di daftar putih author).
- Tes: `tests/Feature/Editorial/EditorRecommendationTest.php` (30). Total 791 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
