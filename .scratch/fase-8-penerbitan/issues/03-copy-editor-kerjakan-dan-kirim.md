# 03: Copy Editor mengerjakan dan mengirim ke author

**What to build:** Dasbor Copy Editor (kartu Ditugaskan/Dikerjakan/Selesai/Terlambat) menaut ke halaman tugas. Copy Editor mengunduh naskah final, mengunggah satu atau lebih berkas hasil sunting ke S3 lewat controller + Policy, menulis catatan untuk author, lalu mengirim ke author. Status `assigned` menjadi `in_progress` di unggahan pertama; berkas terkunci setelah kirim.

**Blocked by:** 02.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Hanya Copy Editor yang ditugaskan yang bisa membuka tugas dan mengunggah; lainnya ditolak.
- [x] Berkas divalidasi seperti berkas naskah (tipe dari isi, batas ukuran) dan disimpan `file_stage = copyedit`, `file_type = copyedited` di path jurnal.
- [x] Kirim butuh minimal satu berkas; setelah kirim tidak bisa unggah atau hapus.
- [x] Notifikasi ke author saat dikirim; log tercatat.
- [x] Kartu dasbor Copy Editor sama persis dengan daftar tugas.
- [x] Tes lulus termasuk kasus negatif otorisasi.

## Catatan desain (dari tiket 02)

- Sisi editorial (SE/EIC) melihat hasil sunting dan catatan di bagian Copyediting pada halaman detail naskah (panel dan utas dari tiket 02), bukan halaman terpisah.

## Comments

- Area Copy Editor (`journal.copyediting.*`): daftar tugas (`TaskController@index`, filter `assigned | in_progress | completed | terlambat`, bawaan = yang belum selesai, cari judul/ID), halaman tugas, unggah/hapus berkas hasil sunting, kirim ke author, dan unduh. Kartu dasbor menaut ke daftar berfilter dengan jumlah yang sama persis (teruji); menu sidebar Penugasan dan Selesai.
- `SubmissionPolicy`: `viewAsCopyEditor` (yang ditugaskan, peran aktif, bukan penulis; tetap terbuka sebagai riwayat setelah copyediting, tertutup untuk naskah dihentikan), `editCopyedit` (hanya selama `in_copyediting` dan belum dikirim ke author), `downloadFileAsCopyEditor`.
- `CopyeditManager` (transaksi + `lockForUpdate`): `addFile` (maks 10 berkas; unggahan pertama mengubah status ke `in_progress`), `removeFile`, `sendToAuthor` (butuh minimal satu berkas; berkas menjadi `visible_to_author`; log `copyedit_sent`; notifikasi `copyedit_sent` ke author). `Submission::finalManuscript()` = naskah revisi terakhir yang dikirim, atau naskah awal.
- Copy Editor hanya bisa mengunduh naskah final dan hasil sunting; berkas pendukung dan lampiran review tidak disajikan. EIC dan SE melihat berkas dan catatan di tab Copyediting dan mengunduhnya lewat `journal.editorial.copyediting.files.download`.
- Tes: `tests/Feature/CopyEditor/CopyeditTaskTest.php`. Tampilan belum dilihat di browser.
