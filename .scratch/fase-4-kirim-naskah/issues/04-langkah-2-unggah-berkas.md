# 04: Langkah 2 — Unggah berkas naskah

**What to build:** Author mengunggah satu berkas naskah utama (wajib) dan hingga 10 berkas pendukung, bisa mengganti atau menghapusnya selama draft, dan mengunduh berkasnya sendiri. Berkas tersimpan di S3 dengan pola 3C-2 dan hanya bisa diunduh lewat controller dengan Policy. Naskah utama otomatis terlihat oleh reviewer, berkas pendukung tidak.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q6; story 14–21).

**Blocked by:** 02

**Status:** resolved

- [x] Naskah utama: `file_type=manuscript`, `file_stage=submission`, DOCX/DOC/ODT/RTF/PDF, maks 20 MB, divalidasi dari isi berkas; mengganti berkas menghapus objek S3 lama.
- [x] Berkas pendukung: `file_type=supplementary`, maks 50 MB per berkas, hingga 10 berkas; ekstensi yang diterima (daftar putih, sudah diputuskan): `pdf, doc, docx, odt, rtf, txt, xls, xlsx, ods, csv, ppt, pptx, png, jpg, jpeg, tif, tiff, zip`; SVG, HTML, dan berkas yang dapat dieksekusi ditolak. Tes memuat satu contoh tiap kelompok (diterima) dan `svg`, `html`, `exe`, `php` (ditolak).
- [x] `visible_to_reviewer` = 1 untuk naskah utama, 0 untuk pendukung.
- [x] Path `journals/{journal_id}/submissions/{submission_id}/{uuid}.{ext}`; nama asli di `file_name`; mime dan ukuran dicatat.
- [x] Hapus berkas pendukung menghapus baris dan objek S3; tidak bisa dilakukan setelah naskah terkirim.
- [x] Unduhan hanya lewat controller dengan `SubmissionPolicy`; tidak ada URL publik; berkas milik submission lain → 404.
- [x] Lanjut ke langkah berikutnya ditolak tanpa naskah utama.
- [x] Tes HTTP (`Storage::fake('s3')`): unggah sukses, format/ukuran/jumlah ditolak, ganti berkas menghapus objek lama, visibilitas reviewer, hapus pendukung, unduh pemilik vs orang lain.

## Comments

- Route: `GET /submissions/{submission}/upload` (halaman), `POST .../files/manuscript`, `POST .../files/supplementary`, `DELETE .../files/{file}`, dan unduh `GET /submissions/{submission}/files/{file}` (`submissions.files.download`, juga dipakai Naskah Saya). `{file}` memakai scoped binding ke `Submission::files()`, jadi berkas naskah lain → 404 walau naskahnya juga milik pengguna yang sama.
- **Satu berkas pendukung per permintaan** (bukan beberapa sekaligus): batas permintaan PHP/nginx 55 MB akan membuang seluruh unggahan secara diam-diam bila total melebihi batas. Pembatasan 10 berkas dihitung di server.
- Naskah utama diganti **di tempat** (satu baris, `version_number` tetap 1), objek lama dihapus setelah baris diperbarui. Naskah utama tidak bisa dihapus (403), hanya diganti.
- Nama di S3 memakai UUID + ekstensi hasil deteksi isi berkas (`guessExtension`), bukan ekstensi dari klien. Catatan: `JournalTemplate::storeUpload` (3C-2) masih memakai ekstensi dari klien; layak diseragamkan nanti (tidak berbahaya karena unduhan lewat controller).
- Unggah dan hapus ditolak (403) bila persyaratan belum disetujui atau naskah bukan draft, dan 403 muncul sebelum validasi (otorisasi di `FormRequest::authorize`).
- Ekstensi pendukung sesuai daftar putih spec; tes memuat xlsx/csv/txt/pptx/png/zip/pdf (diterima) dan svg/html/exe/php/sh (ditolak).
- Langkah Metadata masih kerangka (`wizard.metadata`, diganti tiket 05) dan menolak lanjut tanpa naskah utama.
- 276 tes lulus; Pint bersih. Belum diuji manual di browser/RustFS nyata.
