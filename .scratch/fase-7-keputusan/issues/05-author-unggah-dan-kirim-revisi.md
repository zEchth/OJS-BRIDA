# 05: Author mengunggah dan mengirim revisi

**What to build:** Pada naskah `revision_required`, author mengunggah satu atau lebih berkas revisi (pola unggah Fase 4: tipe dari isi, S3, unduh lewat controller + Policy; `file_stage = revision`, `revision_id`) dan menulis balasan ke reviewer. Draft tersimpan dan berkas draft bisa dihapus. Kirim final: minimal satu berkas dan balasan terisi, status → `revision_submitted`, Submission ID tetap, berkas lama tetap tersimpan. Kirim setelah tenggat tetap boleh. Tarik naskah saat `revision_required`/`revision_submitted` menutup revisi yang berjalan. SE dapat notifikasi `revision_submitted`; log `revision_uploaded`. Story 27–35, 49.

**Blocked by:** 04

**Status:** ready-for-agent

- [ ] Unggah/hapus berkas draft hanya oleh author naskah, status `revision_required`, revisi `awaiting_author`.
- [ ] Kirim ditolak tanpa berkas atau tanpa balasan; setelah kirim tidak dapat diedit.
- [ ] Revisi `submitted`, status naskah `revision_submitted`, `submitted_at` terisi; kirim ganda tidak membuat dua perubahan (`lockForUpdate`).
- [ ] Tarik naskah saat revisi: revisi berjalan ditutup dan tes withdraw yang ada tetap hijau.
- [ ] Notifikasi ke SE; riwayat author menampilkan `revision_uploaded` dengan label tetap.
- [ ] Tes HTTP: validasi berkas, otorisasi, isolasi, terlambat; Pint bersih.
