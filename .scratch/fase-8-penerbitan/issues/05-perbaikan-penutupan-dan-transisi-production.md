# 05: Perbaikan, penutupan, dan transisi ke production

**What to build:** Bila author meminta perbaikan, Copy Editor mengunggah berkas perbaikan dan mengirim sekali ke SE. SE menutup copyediting hanya setelah author menjawab: status tugas `completed`, naskah menjadi `in_production` (tahap production), dan berkas hasil sunting terakhir menjadi naskah final untuk production. Tenggat copyediting hanya ditampilkan (label terlambat).

**Blocked by:** 04.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Kiriman perbaikan hanya satu kali dan hanya bila author meminta perbaikan.
- [x] SE yang ditugaskan tidak bisa menutup sebelum author menjawab.
- [x] Penutupan mengisi `completed_at`, status naskah `in_production`, tahap production, log, dan notifikasi.
- [x] Penutupan ganda dari dua tab hanya membuat satu transisi.
- [x] `SubmissionStatus` / progress naskah di Naskah Saya mengikuti.
- [x] Tes lulus.

## Catatan desain (dari tiket 02)

- Tombol tutup copyediting oleh SE berada di bagian Copyediting pada halaman detail naskah (tiket 02); hasil sunting, jawaban author, dan perbaikan tampil di Utas Copyediting.

## Comments

- `Copyediting::phase()` menurunkan fase tugas dari kolom yang ada (tanpa migration): `drafting → awaiting_author → correcting (bila author minta perbaikan) → awaiting_close → completed`. Policy `editCopyedit` (fase drafting/correcting) dan `closeCopyediting` (fase awaiting_close) memakainya.
- Perbaikan: pada fase `correcting`, Copy Editor mengunggah berkas baru (`visible_to_author = false`; berkas yang sudah dikirim ke author terkunci) lalu `CopyeditManager::sendRevision` sekali ke SE (butuh minimal satu berkas perbaikan; notifikasi `copyedit_revision_sent`, log). Berkas perbaikan tidak otomatis terlihat author.
- Penutupan: `CopyeditCloser` (transaksi + `lockForUpdate`) oleh SE yang bertugas atau EIC (cadangan bila SE tidak responsif; keduanya bukan penulis). Tugas `completed` + `completed_at`, naskah `in_production`, tahap `production` dengan tenggat dari `StageDueDate`, log `copyedit_completed` dengan `from_status`/`to_status` (progress tracker ikut), notifikasi `copyedit_completed` ke author dan Copy Editor. Tenggat terlewat tidak memblokir.
- `Submission::latestCopyeditedFile()` (berkas sunting terakhir, perbaikan bila ada) disiapkan sebagai naskah final untuk production (tiket 07). Bug yang ditemukan tes: `files()` sudah berurutan naik sehingga perlu `reorder`.
- Tampilan: tombol "Tutup copyediting" dan keterangan fase di tab Copyediting; berkas dikelompokkan (dikirim ke author, perbaikan, draf). Tampilan hasil sunting di sisi author dan Copy Editor diperkecil.
- Tes: `tests/Feature/Editorial/CloseCopyeditingTest.php`.

## Perbaikan dari code review (8A)

- Berkas perbaikan kini diberi `version_number = 2` (hasil sunting awal = 1) dan menjadi terlihat author saat dikirim ke SE; author mendapat notifikasi `copyedit_revision_sent` dan melihat grup "Perbaikan dari Copy Editor". Keputusan pengguna: perbaikan terlihat author (menggantikan catatan sebelumnya bahwa perbaikan hanya ke SE).
- `notifyEditor` jatuh ke EIC aktif (selain penulis) bila naskah tanpa Section Editor.
- Tenggat lama yang terisi ulang tidak lagi ditolak `after:today`; hanya tenggat yang diubah wajib setelah hari ini.
- Daftar tugas dan kartu dasbor Copy Editor hanya memuat naskah berstatus `Copyediting::taskVisibleStatuses()`; daftar Copyediting EIC mengecualikan naskah yang ia tulis.
- Objek S3 dihapus setelah transaksi di `removeFile`; Copy Editor lama dinotifikasi saat diganti; `isLocked` memakai konstanta tahap.
- Ditunda ke perapian akhir fase: penjaga hak akses bersama (Assigner, Closer, Policy) dan efisiensi rantai Policy.
- Tes: `tests/Feature/Editorial/CopyeditingReviewFixesTest.php`.
