# 02: Detail naskah untuk EIC (data, berkas, riwayat)

**What to build:** EIC membuka satu naskah dari antrean dan melihat semua datanya: judul, subjudul, prefix, abstrak, kata kunci, komentar untuk editor, seksi, jenis naskah, author dan semua co-author (afiliasi, negara, ORCID, korespondensi), snapshot persyaratan beserta waktu persetujuan, serta riwayat lengkap dengan pelaku. EIC mengunduh naskah utama dan semua berkas pendukung tahap submission (termasuk yang tidak terlihat reviewer) lewat controller + Policy.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 9–15; keputusan Akses berkas EIC).

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Halaman detail editorial hanya untuk EIC aktif di jurnal naskah; naskah draft tidak dapat dibuka; jurnal lain 404.
- [ ] Menampilkan seluruh data di atas, termasuk `comments_for_editor` dan snapshot persyaratan.
- [ ] Unduh berkas tahap submission via controller (scoped binding + Policy), termasuk `visible_to_reviewer = false`; berkas di luar tahap submission atau jurnal lain ditolak.
- [ ] Riwayat lengkap dengan pelaku untuk EIC; tampilan author (daftar putih) tidak berubah.
- [ ] Tes HTTP: data tampil, unduhan sukses/ditolak per peran dan lintas jurnal; Pint bersih.
