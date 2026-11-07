# 06: Skema production, edisi, dan Crossref

**What to build:** Fondasi data 8B: model dan factory `ProductionFile`, `ArticleMetadata`, `Issue`, `IssueArticle` dengan relasi; kolom status DOI di `article_metadata` (`none | pending | registered | failed`, waktu deposit, galat terakhir); kolom kredensial Crossref terenkripsi dan mode uji/produksi di jurnal.

**Blocked by:** 05.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Migration baru + `docs/schema.sql` versi berikutnya.
- [x] Model, relasi, dan factory tersedia; kredensial memakai cast terenkripsi dan tidak tampil di serialisasi.
- [x] Tes skema lulus; suite hijau; Pint bersih.

## Comments

- Migration baru `2026_11_07_110000_add_crossref_and_doi_status_columns`: `journals.crossref_username`, `crossref_password` (text, cast `encrypted`), `crossref_mode` (`test | production`, bawaan `test`), `doi_sequence` (nomor urut terakhir untuk sufiks DOI, dipakai tiket 11); `article_metadata.doi_status` (`none | pending | registered | failed`, bawaan `none`), `doi_deposited_at`, `doi_last_error`. `docs/schema.sql` v3.6. Tabel `production_files`, `article_metadata`, `issues`, `issue_articles` sudah ada dari migration awal.
- Model baru `ProductionFile`, `ArticleMetadata` (konstanta `DOI_*`, `isDoiLocked()`), `Issue` (konstanta status), `IssueArticle` + factory (`IssueFactory` punya state `scheduled`, `published`, `archived`; `ArticleMetadataFactory` punya `withDoi`, `registered`, `failed`; `JournalFactory::withCrossref()`). Relasi: `Submission::productionFiles/metadata/issueArticle`, `Journal::issues`.
- `Journal::$hidden` menyembunyikan `crossref_username` dan `crossref_password` dari serialisasi; password terenkripsi di database (teruji).
- Tes: `tests/Feature/Schema/PublishingSchemaTest.php`. Catatan: ke depan, form pengaturan Crossref (tiket 11) harus memakai kolom eksplisit, bukan mass assignment, karena `Journal` memakai `$guarded = []`.

- **Direvisi (Crossref dicabut):** migration `2026_11_07_110000_add_crossref_and_doi_status_columns`, kolom kredensial/status DOI, `DOI_*`, `isDoiLocked()`, `Journal::$hidden`, dan `JournalFactory::withCrossref()` dihapus. Database dev yang sudah menjalankan migration itu perlu `migrate:fresh --seed`. `docs/schema.sql` kembali ke v3.5 beserta kolom `doi` manual.
