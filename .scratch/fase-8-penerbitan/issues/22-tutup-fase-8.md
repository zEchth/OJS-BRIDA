# 22: Tutup Fase 8: docs dan suite penuh

**What to build:** Perbarui `docs/Progress.md` (status Fase 8, keputusan baru mulai nomor 48, backlog, jumlah tes) dan `docs/schema.sql`; jalankan seluruh suite.

**Blocked by:** 20, 18, 21.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Seluruh suite hijau; Pint bersih.
- [x] Progress.md dan schema.sql sinkron dengan kode.
- [x] Backlog Fase 8 tercatat (Layout Editor, polling hasil Crossref, akses non-open-access, scheduler).

## Comments

- Suite penuh: **1408 tes hijau** (4965 assertion). `pint --dirty` bersih untuk semua file Fase 8. `pint --test` pada seluruh repo masih melaporkan sekitar 35 file lama di luar Fase 8 (konfigurasi, `lang/id`, `DatabaseSeeder`, beberapa controller dan middleware awal: akhir baris CRLF, `single_blank_line_at_eof`, `binary_operator_spaces`). Saya tidak memformat ulangnya agar commit tidak berisi perubahan tak terkait; bila ingin, jadikan satu commit "pint" terpisah.
- `docs/schema.sql` naik ke **v3.7** (komentar saja, tanpa migration): `copyediting.status` tambah `cancelled`; daftar aksi `submission_logs` dan jenis `user_notifications` dilengkapi (`terminated`, `production_*`, `issue_article_*`, `scheduled`, `unscheduled`, `doi_*`, `submission_terminated`). Struktur tabel Fase 8 sudah ada di v3.5 dan v3.6.
- `docs/Progress.md`: Fase 8 ✅ di tabel status; bagian "Fase 8" di Sudah dikerjakan (8A, 8B, 8C, 8D, log dan notifikasi baru, data demo, perbaikan di tengah jalan); keputusan baru **48–54** (production oleh SE dan copyediting satu putaran, "siap dijadwalkan" turunan, aturan edisi, DOI dan Crossref, `PublicCatalog` sebagai satu pintu aturan tampil publik, keputusan tampilan publik, penghentian naskah yang memperbarui keputusan 14 dan 16); backlog Fase 8 (Layout Editor, polling hasil Crossref, akses non-open-access, scheduler, retraksi, sampul per edisi, nama penulis terpisah, mesin pencari dan OAI-PMH, tampilan belum dilihat di browser, uji konkurensi). Dua baris backlog lama yang sudah usang diperbarui.
- Yang belum terverifikasi di browser: seluruh tampilan baru Fase 8 dan tombol Salin APA (clipboard).
