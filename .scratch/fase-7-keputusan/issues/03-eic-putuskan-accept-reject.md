# 03: EIC memutuskan accept/reject dan halaman Menunggu Keputusan

**What to build:** Halaman EIC "Menunggu Keputusan" (menu aktif, filter, pencarian, paginasi) berisi naskah `awaiting_decision`; kartu dasbor EIC menaut ke sana dengan jumlah yang sama persis (scope bersama). EIC membaca rekomendasi SE, semua review (termasuk komentar rahasia), lampiran, dan riwayat versi, lalu memutuskan `accept` (→ `in_copyediting`) atau `reject` (→ `rejected`). EIC boleh memutuskan tanpa rekomendasi SE, juga dari `in_review`, dengan peringatan dan konfirmasi; ronde ditutup bila masih terbuka. EIC menulis surat untuk author, catatan internal, dan memilih komentar reviewer serta lampiran (`visible_to_author`) yang diteruskan. Author melihat blok "Keputusan" di detail Naskah Saya (jenis, tanggal, surat, komentar reviewer anonim "Reviewer N", lampiran terpilih) dan mendapat notifikasi `decision_made`. Story 8–15, 17 (accept/reject), 18–23, 26, 50 (sebagian).

**Blocked by:** 01, 02

**Status:** ready-for-agent

- [ ] Halaman Menunggu Keputusan dan kartu dasbor memakai satu scope; menu sidebar aktif.
- [ ] Keputusan accept/reject mengubah status sesuai pemetaan, menulis `editorial_decisions` (decision_stage `review`) dan log `decision_made`, dalam transaksi `lockForUpdate`; keputusan ganda dari dua tab tidak tercatat dua kali.
- [ ] Tanpa rekomendasi SE: peringatan + konfirmasi; dari `in_review` ronde ditutup.
- [ ] EIC tidak dapat memutuskan naskah yang ia tulis sendiri; hanya EIC jurnal URL.
- [ ] Kurasi: hanya komentar/lampiran yang dipilih EIC sampai ke author.
- [ ] Blok Keputusan author tidak membocorkan nama reviewer, komentar rahasia, catatan internal, rekomendasi SE (diuji termasuk `description` rahasia).
- [ ] Author hanya melihat keputusan naskahnya sendiri; notifikasi ke author.
- [ ] Tes HTTP lengkap; Pint bersih.
