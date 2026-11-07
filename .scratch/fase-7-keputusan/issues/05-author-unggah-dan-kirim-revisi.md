# 05: Author mengunggah dan mengirim revisi

**What to build:** Pada naskah `revision_required`, author mengunggah satu atau lebih berkas revisi (pola unggah Fase 4: tipe dari isi, S3, unduh lewat controller + Policy; `file_stage = revision`, `revision_id`) dan menulis balasan ke reviewer. Draft tersimpan dan berkas draft bisa dihapus. Kirim final: minimal satu berkas dan balasan terisi, status → `revision_submitted`, Submission ID tetap, berkas lama tetap tersimpan. Kirim setelah tenggat tetap boleh. Tarik naskah saat `revision_required`/`revision_submitted` menutup revisi yang berjalan. SE dapat notifikasi `revision_submitted`; log `revision_uploaded`. Story 27–35, 49.

**Blocked by:** 04

**Status:** resolved

- [x] Unggah/hapus berkas draft hanya oleh author naskah, status `revision_required`, revisi `awaiting_author`.
- [x] Kirim ditolak tanpa berkas atau tanpa balasan; setelah kirim tidak dapat diedit.
- [x] Revisi `submitted`, status naskah `revision_submitted`, `submitted_at` terisi; kirim ganda tidak membuat dua perubahan (`lockForUpdate`).
- [x] Tarik naskah saat revisi: revisi berjalan ditutup dan tes withdraw yang ada tetap hijau.
- [x] Notifikasi ke SE; riwayat author menampilkan `revision_uploaded` dengan label tetap.
- [x] Tes HTTP: validasi berkas, otorisasi, isolasi, terlambat; Pint bersih.

## Comments

- Service `RevisionManager` (`addFile`, `removeFile`, `submit`): satu transaksi, naskah `lockForUpdate`, penjaga pemilik/status/revisi `awaiting_author` diulang di dalam. Kesalahan lewat `RevisionBlockedException`. Policy `revise` (pemilik + `revision_required` + ada revisi `awaiting_author`); unggah lewat `UploadRevisionFileRequest` (otorisasi dulu, 403).
- Draft revisi = baris `submission_files` dengan `file_stage = revision`, `revision_id`, tipe `manuscript` (satu; mengganti yang lama dan menghapus objek S3 lama; `visible_to_reviewer` true) atau `supplementary` (maks 10; tersembunyi dari reviewer). Konstanta `SubmissionFile::STAGE_SUBMISSION/STAGE_REVISION`.
- Kirim: butuh naskah revisi dan balasan (10–5000 karakter). Revisi `submitted`, naskah `revision_submitted` tahap `revision_check` (due_at dari pengaturan tahap), log `revision_uploaded` (tanpa description), notifikasi `revision_submitted` ke SE. Setelah itu semua aksi ditolak 403.
- Tarik naskah saat revisi memakai aturan withdraw yang ada; baris `submission_revisions` tetap sebagai riwayat dan semua aksi revisi terblokir lewat status `withdrawn` (tidak ada status "closed" di skema).
- **Perbaikan kebocoran lama:** rute unduh berkas naskah author (`submissions.files.download`) sebelumnya tidak memeriksa tahap berkas sehingga lampiran review bisa diunduh lewat tebakan id. Kini hanya tahap `submission` dan `revision` (diuji 404).
- Halaman author: panel "Kirim revisi" (saat `revision_required`) dan panel "Revisi ke-N" baca-saja untuk revisi terkirim. Akses SE/EIC ke berkas revisi dikerjakan di tiket 06.
- Tes baru: `tests/Feature/Submissions/SubmitRevisionTest.php` (35). Total 893 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
