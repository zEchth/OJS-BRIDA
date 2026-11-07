# 10: Naskah revisi dengan tanda perubahan (tracked changes)

**What to build:** Saat menyiapkan revisi, author boleh mengunggah satu berkas tambahan "Naskah dengan tanda perubahan" (Track Changes atau sorotan) di samping naskah revisi versi bersih. Tujuannya agar Section Editor, EIC, dan reviewer ronde ulang melihat perubahan tanpa membandingkan sendiri. Berkas opsional, satu per revisi, terlihat reviewer (aturan anonimitas sama dengan naskah revisi).

**Blocked by:** 05

**Status:** resolved

- [x] Jenis berkas baru `submission_files.file_type = tracked_changes` (VARCHAR, tanpa migration; komentar `docs/schema.sql` diperbarui). Konstanta `SubmissionFile::TYPE_TRACKED_CHANGES` dan `revisionLabel()`.
- [x] Rute unggah `revision.files.store` menerima `kind = tracked_changes`; aturan berkas sama dengan naskah (DOCX, DOC, ODT, RTF, PDF, maks 20 MB, tipe dari isi).
- [x] `RevisionManager::addFile`: satu per revisi, unggah baru mengganti yang lama dan menghapus objek S3 lama; `visible_to_reviewer = true`. `removeFile` boleh menghapus tracked changes (naskah revisi tetap hanya bisa diganti).
- [x] Tampil berlabel di form revisi author, panel Revisi (author, SE, EIC), kartu Periksa revisi, panel Berkas editorial, dan daftar berkas reviewer ronde ulang.
- [x] Tes: simpan/ganti/hapus, terlihat reviewer, format ditolak; Pint bersih.

## Comments

- Tidak ada migration: kolom `file_type` sudah VARCHAR(50). Tidak ada perubahan Policy; unduhan memakai aturan tahap `revision` yang sudah ada (reviewer hanya berkas `visible_to_reviewer` milik revisi ronde yang sedang diundang).
- Tidak wajib, termasuk untuk revisi major. Mewajibkannya untuk revisi major sengaja ditunda; pertimbangkan bila editor sering kesulitan melacak perubahan.
- Perbandingan otomatis antar versi tetap belum ada.
