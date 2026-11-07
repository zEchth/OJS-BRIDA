# 03: EIC memutuskan accept/reject dan halaman Menunggu Keputusan

**What to build:** Halaman EIC "Menunggu Keputusan" (menu aktif, filter, pencarian, paginasi) berisi naskah `awaiting_decision`; kartu dasbor EIC menaut ke sana dengan jumlah yang sama persis (scope bersama). EIC membaca rekomendasi SE, semua review (termasuk komentar rahasia), lampiran, dan riwayat versi, lalu memutuskan `accept` (→ `in_copyediting`) atau `reject` (→ `rejected`). EIC boleh memutuskan tanpa rekomendasi SE, juga dari `in_review`, dengan peringatan dan konfirmasi; ronde ditutup bila masih terbuka. EIC menulis surat untuk author, catatan internal, dan memilih komentar reviewer serta lampiran (`visible_to_author`) yang diteruskan. Author melihat blok "Keputusan" di detail Naskah Saya (jenis, tanggal, surat, komentar reviewer anonim "Reviewer N", lampiran terpilih) dan mendapat notifikasi `decision_made`. Story 8–15, 17 (accept/reject), 18–23, 26, 50 (sebagian).

**Blocked by:** 01, 02

**Status:** resolved

- [x] Halaman Menunggu Keputusan dan kartu dasbor memakai satu scope; menu sidebar aktif.
- [x] Keputusan accept/reject mengubah status sesuai pemetaan, menulis `editorial_decisions` (decision_stage `review`) dan log `decision_made`, dalam transaksi `lockForUpdate`; keputusan ganda dari dua tab tidak tercatat dua kali.
- [x] Tanpa rekomendasi SE: peringatan + konfirmasi; dari `in_review` ronde ditutup.
- [x] EIC tidak dapat memutuskan naskah yang ia tulis sendiri; hanya EIC jurnal URL.
- [x] Kurasi: hanya komentar/lampiran yang dipilih EIC sampai ke author.
- [x] Blok Keputusan author tidak membocorkan nama reviewer, komentar rahasia, catatan internal, rekomendasi SE (diuji termasuk `description` rahasia).
- [x] Author hanya melihat keputusan naskahnya sendiri; notifikasi ke author.
- [x] Tes HTTP lengkap; Pint bersih.

## Comments

- Service `EditorialDecider::decide` (satu transaksi, naskah dan ronde `lockForUpdate`). Mengembalikan `false` bila naskah sudah bukan `in_review`/`awaiting_decision`; `ReviewBlockedException` untuk konfirmasi (`confirm_without_recommendation`) dan kurasi tidak valid. Tanpa rekomendasi = ronde terakhir tidak punya `editor_recommendations` (atau tidak ada ronde).
- `SubmissionStatus::InReview` kini boleh langsung ke `Rejected`, `RevisionRequired`, `InCopyediting` (EIC memutuskan tanpa menunggu rekomendasi). `accept` → `in_copyediting` tahap `copyediting`; `reject` → `rejected` tanpa tahap/tenggat. Revisi minor/major menyusul di tiket 04 (controller baru menerima `accept|reject` saja).
- Kurasi: `reviews.forward_to_author` dan `submission_files.visible_to_author` diatur ulang pada seluruh review ronde itu setiap keputusan. Lampiran hanya sah dari review selesai yang diteruskan dan tercantum di versi terakhir review.
- Policy `decide` = `screen` (EIC aktif, bukan penulis) + status `in_review`/`awaiting_decision`. Scope bersama `Submission::scopeAwaitingDecision` dipakai halaman `journal.editorial.decisions` dan kartu dasbor; menu sidebar EIC aktif.
- Tampilan author memakai `App\Support\AuthorDecisionLetters` (kolom whitelist, label "Reviewer N", nama unduhan netral "Lampiran Reviewer N i.ext"). Rute `submissions.decision-files.download` memakai `withoutScopedBindings` dan memeriksa berkas lewat daftar yang sama.
- Detail EIC: panel rekomendasi SE (baca-saja), panel keputusan, form keputusan, dan keputusan yang sudah dibuat beserta catatan internal; tombol kembali menuju Menunggu Keputusan bila status itu.
- Tes baru: `tests/Feature/Editorial/EicDecisionTest.php` dan `tests/Feature/Submissions/AuthorDecisionTest.php` (48). Total 839 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
