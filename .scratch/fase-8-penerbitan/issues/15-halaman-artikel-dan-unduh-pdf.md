# 15: Halaman artikel dan Unduh PDF

**What to build:** Halaman artikel (judul, penulis, afiliasi, abstrak, kata kunci, tanggal, edisi, DOI tertaut, lisensi, daftar pustaka) dan tombol Unduh PDF lewat controller yang mengecek status terbit lalu mengalirkan berkas S3.

**Blocked by:** 14.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Artikel tak terbit: halaman dan unduhan 404.
- [x] Path S3 tidak pernah terbuka ke publik.
- [x] Hanya galley `is_public` yang diunduh.
- [x] Tes lulus.

## Comments

- `ArticleController` (`show`, `download`) dengan rute `/j/{slug}/artikel/{id}` (`journal.article`) dan `/j/{slug}/artikel/{id}/unduh/{galley}` (`journal.article.download`); pola URL sama dengan `ArticleUrl::for()` yang dipakai deposit Crossref (tiket 12). Parameter id memakai `whereNumber` dan dicek lewat `PublicCatalog::findArticle`, sehingga artikel tak terbit, edisi belum terbit, jurnal arsip, dan jurnal lain semuanya 404.
- Unduhan: hanya galley dari `Submission::publicGalleys()` (`is_public` + PDF) milik artikel itu. Galley privat, galley artikel lain, dan berkas yang hilang dari disk → 404. Berkas dialirkan lewat `Storage::download`; path penyimpanan tidak pernah muncul di HTML atau URL.
- Halaman artikel: judul, subjudul, penulis + afiliasi, tombol Unduh per galley, abstrak, kata kunci, daftar pustaka; sidebar Detail artikel (edisi, halaman, tanggal terbit, DOI tertaut ke `doi.org`, lisensi). Judul di kartu artikel kini menaut ke halaman ini dan tombol PDF merah muncul di kartu.
- Metrik unduhan tidak dibuat (di luar cakupan Fase 8). Kebijakan akses non-open-access masih ditunda: semua galley publik diperlakukan terbuka. Tampilan baru belum dilihat di browser.
- Tes: `tests/Feature/Public/JournalArchiveTest.php` (halaman lengkap, 404 artikel tak tayang, unduhan sukses, galley privat atau milik artikel lain, berkas hilang).
