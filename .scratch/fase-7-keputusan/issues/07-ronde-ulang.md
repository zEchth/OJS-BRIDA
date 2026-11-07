# 07: Ronde ulang

**What to build:** Bila SE memilih `needs_re_review = 1`, dibuat ronde baru (`round_number` + 1), naskah kembali `in_review` tahap `reviewer_response`, revisi → `checked`. Reviewer ronde sebelumnya yang review-nya `completed` otomatis diundang di ronde baru (undangan `invited`, notifikasi seperti undangan biasa); yang menolak atau dibatalkan tidak ikut. SE dapat membatalkan undangan otomatis dengan aksi batal yang ada dan mengundang reviewer lain. Reviewer ronde baru hanya melihat berkas revisi terbaru dan balasan author, tidak review reviewer lain; double-blind tetap. Ronde lama terkunci. Story 39–42, 45–47.

**Blocked by:** 06

**Status:** ready-for-agent

- [ ] Ronde baru dibuat sekali (tidak ganda saat ganda-klik); status/tahap benar; scope `needsReviewer`/`readyForEvaluation` membaca ronde baru.
- [ ] Undangan otomatis hanya untuk reviewer ronde sebelumnya dengan review `completed`, tidak mengundang akun nonaktif atau yang kehilangan peran; satu undangan per reviewer per ronde.
- [ ] Pembatalan dan undangan reviewer lain bekerja di ronde baru.
- [ ] Reviewer ronde baru: berkas revisi terbaru dan balasan author terlihat; review reviewer lain dan identitas author tidak; review ronde lama tidak dapat diedit.
- [ ] Alur lengkap teruji hingga keputusan EIC di ronde 2.
- [ ] Tes HTTP; Pint bersih.
