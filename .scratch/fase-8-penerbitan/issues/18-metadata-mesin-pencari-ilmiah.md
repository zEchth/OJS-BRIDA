# 18: Metadata mesin pencari ilmiah

**What to build:** Tag Highwire/Dublin Core di kepala halaman artikel agar terindeks mesin pencari ilmiah. Kecil dan opsional.

**Blocked by:** 15.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Tag judul, penulis, tanggal, jurnal, DOI, dan URL PDF muncul di halaman artikel terbit.
- [x] Tidak muncul di halaman yang tidak publik.
- [x] Tes lulus.

## Comments

- Partial `resources/views/public/article-meta.blade.php` didorong ke kepala halaman artikel lewat `@push('head')`; layout publik kini punya `@stack('head')`. Tag Highwire/Google Scholar: `citation_title`, `citation_author` (+ `citation_author_institution`), `citation_publication_date` (Y/m/d), `citation_journal_title`/`_abbrev`, `citation_issn`, `citation_publisher`, `citation_volume`, `citation_issue`, `citation_firstpage`/`lastpage`, `citation_doi`, `citation_language`, `citation_keywords`, `citation_abstract_html_url`, `citation_pdf_url` (galley publik pertama). Dublin Core: `DC.Title`, `DC.Creator`, `DC.Date`, `DC.Publisher`, `DC.Source`, `DC.Type`, `DC.Language`, `DC.Subject`, `DC.Description`, `DC.Rights`, `DC.Identifier.DOI`, `DC.Identifier.URI`. Tag yang datanya kosong dilewati; semua nilai di-escape Blade.
- Hanya ada di halaman artikel yang tayang; artikel tak tayang 404 sehingga tidak ada metadata, dan beranda atau arsip tidak memuatnya.
- Backlog: `citation_reference` dari daftar pustaka (teks bebas, belum terstruktur), JSON-LD/schema.org, `sitemap.xml`, dan OAI-PMH. Efek di Google Scholar bergantung pada pengindeksan mereka dan tidak bisa diuji lokal.
- Tes: `tests/Feature/Public/ArticleCitationTest.php` (tag lengkap, tanpa galley publik tanpa `citation_pdf_url`, tidak muncul di artikel tak tayang atau halaman lain).
