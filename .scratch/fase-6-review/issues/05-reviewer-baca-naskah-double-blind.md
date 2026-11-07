# 05: Reviewer membaca naskah (double-blind)

**What to build:** Reviewer yang sudah menerima undangan membuka detail naskah versi aman: judul, abstrak, kata kunci, seksi, dan berkas yang ditandai `visible_to_reviewer`, tanpa data yang menyingkap author. Story 24–25, 31.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 04

**Status:** resolved

- [x] View dibangun dari data terpilih (whitelist): tanpa nama, afiliasi, email, co-author, atau pelaku riwayat.
- [x] Unduh hanya berkas `visible_to_reviewer` lewat controller + Policy; berkas lain 403; sebelum menerima undangan 403.
- [x] Reviewer lain, undangan `declined`/`cancelled`, dan jurnal lain tidak bisa mengakses.
- [x] `single_blind` dan `open` diperlakukan seperti `double_blind` dengan satu tes yang menyatakan perilaku sementara itu.
- [x] Tes kebocoran: nama author tidak muncul di HTML; Pint bersih.

## Comments

- `ReviewPolicy` (baru): `view` = review milik reviewer, peran Reviewer masih aktif, status `completed`, atau `accepted` dengan naskah `in_review` dan ronde `open`; `downloadFile` = `view` + berkas milik naskah itu, tahap `submission`, `visible_to_reviewer`.
- Route (grup `role:reviewer`, `withoutScopedBindings`): `journal.review.show` dan `journal.review.files.download`. Kepemilikan/jurnal salah = 404; undangan belum diterima, ditolak, dibatalkan, atau naskah keluar dari review = 403; berkas tidak terlihat reviewer = 403; berkas naskah lain = 404.
- View hanya menerima kolom naskah yang dipilih eksplisit (`title, prefix, subtitle, abstract, keywords`, seksi, jenis) dan berkas terlihat reviewer. Judul di Review Berjalan menaut ke halaman ini.
- `single_blind` dan `open` diperlakukan seperti `double_blind` (tes menyatakan perilaku ini). Risiko yang belum ditangani: nama berkas dan isi judul/abstrak bisa menyingkap author; masuk backlog bersama pembersihan metadata berkas.
- Tes baru: `tests/Feature/Reviewer/ReadManuscriptTest.php` (20). Total lulus; Pint bersih. Tampilan belum dilihat di browser.
