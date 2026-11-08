# 16: Kutip (APA, BibTeX, RIS)

**What to build:** Tombol Kutip menampilkan sitasi APA yang bisa disalin dan unduhan BibTeX serta RIS, dibangun dari satu kelas pembentuk sitasi.

**Blocked by:** 15.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Tiga format menghasilkan keluaran benar untuk artikel dengan satu dan banyak penulis, dengan dan tanpa DOI.
- [x] Artikel tak terbit tidak bisa disitasi lewat rute ini.
- [x] Tes lulus.

## Comments

- `App\Services\ArticleCitation` (`apa`, `bibtex`, `ris`, `download`) membentuk tiga format dari data yang sama. APA 7 berupa teks biasa (penulis `Keluarga, I. I.`, `&` sebelum penulis terakhir, maksimal 20 penulis; akhir kalimat DOI sebagai `https://doi.org/…`, atau alamat halaman artikel bila DOI kosong). BibTeX: kunci `{keluarga}{tahun}_{id}`, karakter khusus LaTeX di-escape, judul berkurung ganda, halaman `--`. RIS: `TY - JOUR`, satu `AU` per penulis, `KW` per kata kunci, baris CRLF, ditutup `ER  - `.
- Rute `/j/{slug}/artikel/{id}/kutip/{bibtex|ris}` (`journal.article.cite`, format dibatasi `whereIn`); artikel tak terbit atau jurnal lain → 404. Halaman artikel punya kotak "Kutip artikel ini" (Salin APA lewat Alpine + clipboard, tautan BibTeX dan RIS); kartu artikel di dalam jurnal punya tombol Kutip yang menuju kotak itu.
- Nama penulis dipecah dengan kata terakhir sebagai nama keluarga (sama dengan `CrossrefXml`), jadi nama berkeluarga dua kata (mis. "Budi van Dijk") salah. Catat sebagai backlog bersama untuk Crossref dan sitasi (mis. kolom nama depan/keluarga terpisah).
- Tahun diambil dari `published_at` (cadangan: tahun edisi). Tombol Salin belum dicoba di browser.
- Tes: `tests/Feature/Public/ArticleCitationTest.php` (satu, dua, banyak penulis; dengan dan tanpa DOI; BibTeX dan RIS; 404 untuk artikel tak terbit, edisi draf, jurnal lain, dan format tak dikenal).
- Uji ke aplikasi dev (`curl` ke `localhost:8000`, artikel demo 1): halaman, APA, BibTeX, dan RIS tampil dan terunduh dengan header benar; format asing, artikel tak ada, dan jurnal lain → 404. Menemukan artikel tanpa penulis (data demo belum mengisi `submission_authors` untuk artikel terbit; tiket 20 perlu mengisinya): APA kini memindahkan judul ke posisi penulis ("Judul. (2026). Jurnal, ..."). Tombol Salin (clipboard) dan tampilan visual hanya bisa dicek di browser.
