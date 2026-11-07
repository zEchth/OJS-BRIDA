# 08: Lampiran review

**What to build:** Reviewer melampirkan berkas pada review (unggah, ganti, hapus) dengan pola unggah/unduh S3 seperti berkas naskah. Daftar lampiran disimpan di snapshot riwayat; berkas lama tidak dihapus dari S3. Story 27, 37.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 07

**Status:** resolved

- [x] Berkas tersimpan di `submission_files` dengan `file_stage = review`, `file_type = review_attachment`, `review_round_id`, `review_id`, `uploaded_by` reviewer; jenis dan ukuran sama dengan berkas naskah.
- [x] Ganti/hapus saat edit membuat versi baru; snapshot versi lama tetap menyebut berkas lama dan berkasnya masih di S3.
- [x] Unduh lewat controller + Policy hanya untuk reviewer pemilik, SE naskah, dan EIC; Author dan reviewer lain 403; `visible_to_author` tetap 0.
- [x] Tes HTTP dengan `Storage::fake('s3')`: unggah, ganti, hapus, unduh per peran, isolasi; Pint bersih.

## Comments

- Tanpa migration baru: kolom `review_id` dan `visible_to_author` dari tiket 02. Lampiran = baris `submission_files` (`file_stage = review`, `file_type = review_attachment`, `review_id`, `review_round_id`, `uploaded_by` reviewer, `visible_to_reviewer = 0`, `visible_to_author = 0`). Jenis dan ukuran sama dengan berkas pendukung naskah; maksimal 5 lampiran berlaku (`SubmissionFile::REVIEW_ATTACHMENT_MAX_COUNT`); satu berkas per permintaan (batas unggah 55 MB, seperti wizard).
- Model data: **sebelum review dikirim** lampiran adalah draft (hapus = hapus sungguhan dari tabel dan S3, tanpa versi/log/notifikasi) dan ikut di snapshot versi 1. **Sesudah dikirim** lampiran yang berlaku = yang tercantum di versi terbaru (`Review::currentFiles()`); tiap tambah/hapus menambah versi (teks sama, daftar lampiran baru), log `review_updated` + notifikasi ke SE. Lampiran yang dihapus tetap ada di tabel dan S3 supaya versi lama utuh. "Ganti" = hapus lalu unggah (dua versi).
- Service `ReviewAttachmentManager` (`add`, `remove`) memakai `ReviewSubmitter::lock/guardOpen/appendFilesVersion`. Objek S3 dibersihkan bila transaksi gagal. Terkunci (ronde tertutup/naskah keluar dari review) = 403.
- Policy `ReviewPolicy::manageAttachments` (= `submit` atau `edit`) dan `downloadAttachment` (reviewer pemilik; termasuk lampiran yang sudah dihapus dari versi terbaru). Request `UploadReviewAttachmentRequest` mengotorisasi sebelum validasi (review orang lain = 404).
- Route reviewer: `journal.review.attachments.store|destroy|download`. Route SE: `journal.editorial.assigned.reviews.files.download` (hanya lampiran yang pernah tercantum di versi terkirim; draft = 404). Panel Reviewer SE menampilkan lampiran terkini sebagai tautan; riwayat versi menampilkan nama lampiran tiap versi. Tautan untuk EIC menyusul di tiket 09 (perlu ability sejenis).
- Tes baru: `tests/Feature/Reviewer/ReviewAttachmentsTest.php` (26). Pint bersih. Tampilan belum dilihat di browser.
