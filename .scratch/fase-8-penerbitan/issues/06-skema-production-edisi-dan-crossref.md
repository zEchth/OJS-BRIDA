# 06: Skema production, edisi, dan Crossref

**What to build:** Fondasi data 8B: model dan factory `ProductionFile`, `ArticleMetadata`, `Issue`, `IssueArticle` dengan relasi; kolom status DOI di `article_metadata` (`none | pending | registered | failed`, waktu deposit, galat terakhir); kolom kredensial Crossref terenkripsi dan mode uji/produksi di jurnal.

**Blocked by:** 05.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Migration baru + `docs/schema.sql` versi berikutnya.
- [ ] Model, relasi, dan factory tersedia; kredensial memakai cast terenkripsi dan tidak tampil di serialisasi.
- [ ] Tes skema lulus; suite hijau; Pint bersih.
