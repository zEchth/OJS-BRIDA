# 07: Ronde ulang

**What to build:** Bila SE memilih `needs_re_review = 1`, dibuat ronde baru (`round_number` + 1), naskah kembali `in_review` tahap `reviewer_response`, revisi → `checked`. Reviewer ronde sebelumnya yang review-nya `completed` otomatis diundang di ronde baru (undangan `invited`, notifikasi seperti undangan biasa); yang menolak atau dibatalkan tidak ikut. SE dapat membatalkan undangan otomatis dengan aksi batal yang ada dan mengundang reviewer lain. Reviewer ronde baru hanya melihat berkas revisi terbaru dan balasan author, tidak review reviewer lain; double-blind tetap. Ronde lama terkunci. Story 39–42, 45–47.

**Blocked by:** 06

**Status:** resolved

- [x] Ronde baru dibuat sekali (tidak ganda saat ganda-klik); status/tahap benar; scope `needsReviewer`/`readyForEvaluation` membaca ronde baru.
- [x] Undangan otomatis hanya untuk reviewer ronde sebelumnya dengan review `completed`, tidak mengundang akun nonaktif atau yang kehilangan peran; satu undangan per reviewer per ronde.
- [x] Pembatalan dan undangan reviewer lain bekerja di ronde baru.
- [x] Reviewer ronde baru: berkas revisi terbaru dan balasan author terlihat; review reviewer lain dan identitas author tidak; review ronde lama tidak dapat diedit.
- [x] Alur lengkap teruji hingga keputusan EIC di ronde 2.
- [x] Tes HTTP; Pint bersih.

## Comments

- `RevisionChecker::check` kini menangani `needsReReview = true`: ronde baru (`round_number` = terakhir + 1; 1 bila belum pernah ada ronde), status `in_review` tahap `reviewer_response`, revisi `checked` (`needs_re_review = true`), log `revision_checked` (meta `carried_over_reviewers`). Reviewer ronde sebelumnya yang review-nya `completed` dan masih memenuhi syarat (`ReviewInvitationManager::candidates`: akun aktif, peran Reviewer aktif, bukan penulis/SE) diundang otomatis (`invited`, notifikasi `reviewer_invited`, log dengan `carried_over = true`). Yang menolak, dibatalkan, atau tak lagi memenuhi syarat dilewati. Tidak ada rekomendasi dan tidak ada notifikasi ke EIC pada cabang ini.
- Catatan desain: undangan otomatis langsung berstatus `invited` dan langsung dinotifikasi (SE membatalkannya dengan aksi batal yang ada). Status "draf undangan" belum ada; dicatat sebagai backlog.
- `ReviewRound::triggeringRevision()` = revisi `checked` dengan `needs_re_review = true` dan `checked_at <= started_at` ronde (terbaru). Dipakai halaman reviewer dan `ReviewPolicy::downloadFile`: ronde ulang hanya memperlihatkan/menyediakan berkas revisi bertanda `visible_to_reviewer` dari revisi pemicu plus balasan author; ronde pertama hanya naskah awal. Review reviewer lain dan identitas author tidak pernah tampil (diuji).
- Form pemeriksaan SE kini memakai pilihan "Perlu / tidak perlu review ulang" (nilai awal major = ya, minor = tidak); blok rekomendasi tersembunyi saat review ulang. Panel Reviewer dikelompokkan per ronde ("Ronde N (berjalan)"); status "Sudah diundang" dan tombol batal hanya menghitung ronde berjalan.
- **Perbaikan bug laten:** `Submission::reviewRounds()` sudah berurutan naik, sehingga `->latest('round_number')` di undang reviewer, rekomendasi SE, keputusan EIC, dan halaman detail sebenarnya mengembalikan ronde PERTAMA bila ada lebih dari satu ronde. Semua pemakaian diganti `reorder('round_number', 'desc')`.
- Tes: `tests/Feature/Editorial/ReReviewRoundTest.php` (31); `CheckRevisionTest` disesuaikan. Total 954 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
