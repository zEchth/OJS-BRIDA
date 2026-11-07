# 02: Detail naskah untuk EIC (data, berkas, riwayat)

**What to build:** EIC membuka satu naskah dari antrean dan melihat semua datanya: judul, subjudul, prefix, abstrak, kata kunci, komentar untuk editor, seksi, jenis naskah, author dan semua co-author (afiliasi, negara, ORCID, korespondensi), snapshot persyaratan beserta waktu persetujuan, serta riwayat lengkap dengan pelaku. EIC mengunduh naskah utama dan semua berkas pendukung tahap submission (termasuk yang tidak terlihat reviewer) lewat controller + Policy.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 9–15; keputusan Akses berkas EIC).

**Blocked by:** 01

**Status:** resolved

- [x] Halaman detail editorial hanya untuk EIC aktif di jurnal naskah; naskah draft tidak dapat dibuka; jurnal lain 404.
- [x] Menampilkan seluruh data di atas, termasuk `comments_for_editor` dan snapshot persyaratan.
- [x] Unduh berkas tahap submission via controller (scoped binding + Policy), termasuk `visible_to_reviewer = false`; berkas di luar tahap submission atau jurnal lain ditolak.
- [x] Riwayat lengkap dengan pelaku untuk EIC; tampilan author (daftar putih) tidak berubah.
- [x] Tes HTTP: data tampil, unduhan sukses/ditolak per peran dan lintas jurnal; Pint bersih.

## Comments

- Route `journal.editorial.submissions.show` dan `journal.editorial.submissions.files.download` (grup `role:eic`, scoped binding) di `Editorial\SubmissionController`. Tambahan Policy: `downloadFileAsEditor` (= `viewAsEditor`).
- Draft atau bukan EIC → 403; naskah/berkas jurnal lain → 404; berkas di luar tahap `submission` → 404; objek hilang di S3 → 404.
- Riwayat untuk EIC memuat semua aksi dengan pelaku (label dari `AUTHOR_VISIBLE`, aksi lain memakai nama aksi); tampilan author tidak berubah. Berkas non-reviewer diberi badge "Tidak terlihat reviewer".
- Judul di antrean Screening kini menaut ke detail. Halaman belum memuat form keputusan (tiket 03/04).
- Tes baru: `tests/Feature/Editorial/SubmissionDetailTest.php` (18). Total 437 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
