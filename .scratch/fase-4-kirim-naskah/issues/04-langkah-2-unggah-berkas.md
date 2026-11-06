# 04: Langkah 2 — Unggah berkas naskah

**What to build:** Author mengunggah satu berkas naskah utama (wajib) dan hingga 10 berkas pendukung, bisa mengganti atau menghapusnya selama draft, dan mengunduh berkasnya sendiri. Berkas tersimpan di S3 dengan pola 3C-2 dan hanya bisa diunduh lewat controller dengan Policy. Naskah utama otomatis terlihat oleh reviewer, berkas pendukung tidak.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q6; story 14–21).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Naskah utama: `file_type=manuscript`, `file_stage=submission`, DOCX/DOC/ODT/RTF/PDF, maks 20 MB, divalidasi dari isi berkas; mengganti berkas menghapus objek S3 lama.
- [ ] Berkas pendukung: `file_type=supplementary`, maks 50 MB per berkas, hingga 10 berkas; ekstensi yang diterima (daftar putih, sudah diputuskan): `pdf, doc, docx, odt, rtf, txt, xls, xlsx, ods, csv, ppt, pptx, png, jpg, jpeg, tif, tiff, zip`; SVG, HTML, dan berkas yang dapat dieksekusi ditolak. Tes memuat satu contoh tiap kelompok (diterima) dan `svg`, `html`, `exe`, `php` (ditolak).
- [ ] `visible_to_reviewer` = 1 untuk naskah utama, 0 untuk pendukung.
- [ ] Path `journals/{journal_id}/submissions/{submission_id}/{uuid}.{ext}`; nama asli di `file_name`; mime dan ukuran dicatat.
- [ ] Hapus berkas pendukung menghapus baris dan objek S3; tidak bisa dilakukan setelah naskah terkirim.
- [ ] Unduhan hanya lewat controller dengan `SubmissionPolicy`; tidak ada URL publik; berkas milik submission lain → 404.
- [ ] Lanjut ke langkah berikutnya ditolak tanpa naskah utama.
- [ ] Tes HTTP (`Storage::fake('s3')`): unggah sukses, format/ukuran/jumlah ditolak, ganti berkas menghapus objek lama, visibilitas reviewer, hapus pendukung, unduh pemilik vs orang lain.

## Comments
