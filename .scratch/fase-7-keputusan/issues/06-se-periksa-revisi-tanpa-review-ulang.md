# 06: SE memeriksa revisi (tanpa review ulang)

**What to build:** SE yang ditugaskan membuka revisi `revision_submitted` (berkas dan balasan author, dapat dibandingkan dengan versi sebelumnya) dan mengisi satu form pemeriksaan: `needs_re_review` (nilai awal: major = ya, minor = tidak; SE bebas mengubah) dan `check_notes`. Bila tidak perlu review ulang, SE sekaligus mengisi rekomendasi baru ke EIC (ditautkan ke ronde terakhir), revisi → `checked`, naskah → `awaiting_decision`. EIC memutuskan lagi lewat halaman Menunggu Keputusan, termasuk reject setelah revisi atau revisi putaran berikutnya (tanpa batas). Story 36–38, 44, 15 (putaran berikutnya), 18.

**Blocked by:** 02, 05

**Status:** resolved

- [x] Hanya SE yang ditugaskan dan status `revision_submitted`; otorisasi sebelum validasi; transaksi `lockForUpdate`.
- [x] Nilai awal `needs_re_review` mengikuti tingkat revisi; pilihan SE yang disimpan.
- [x] Cabang tanpa review ulang membuat `editor_recommendations` baru, mengisi `checked_by/checked_at/check_notes`, status/tahap benar, notifikasi ke EIC.
- [x] Keputusan EIC putaran berikutnya membuat `revision_number` + 1 dan tetap lolos uji kebocoran data.
- [x] Tes HTTP; Pint bersih.

## Comments

- Service `RevisionChecker::check(Submission, User, bool $needsReReview, ?notes, ?recommendation, ?commentsToEic)`: satu transaksi, naskah dan revisi `lockForUpdate`, penjaga SE diulang di dalam. Cabang `needsReReview = true` sementara melempar `RevisionBlockedException`; tiket 07 mengganti cabang itu (membuat ronde baru) dan menambahkan pilihan di form. Form tiket 06 belum menampilkan pilihan review ulang; saran awal (major = ya, minor = tidak) tampil sebagai teks.
- Cabang tanpa review ulang: revisi `checked` (`needs_re_review = false`, `check_notes`, `checked_by/at`), `editor_recommendations` baru terkait ronde terakhir, naskah `awaiting_decision` tahap `eic_decision`, log `revision_checked`, notifikasi `recommendation_sent` ke EIC. Bila EIC dulu memutuskan sebelum ada ronde, dibuat ronde 1 berstatus `closed` sebagai jangkar rekomendasi (kolom `review_round_id` NOT NULL).
- Policy `checkRevision` (= `viewAsSectionEditor` + `revision_submitted`); route `journal.editorial.assigned.revision-check`. Panel `revisions-panel` (balasan author, berkas revisi, hasil pemeriksaan) tampil di detail SE dan EIC; form hanya untuk SE.
- Unduh berkas tahap `revision` kini diizinkan untuk SE yang bertugas dan EIC (daftar "Berkas" tetap tahap `submission`). Reviewer ronde ulang menyusul di tiket 07.
- EIC memutuskan setelah itu lewat form yang sama (rekomendasi baru terdeteksi, tanpa peringatan; revisi putaran berikutnya diuji).
- Tes: `tests/Feature/Editorial/CheckRevisionTest.php` (31). Total 924 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
