# 09: Menyusun artikel dalam edisi

**What to build:** EIC memasukkan artikel yang siap dijadwalkan ke edisi, mengatur urutan, mengisi halaman awal dan akhir, dan mengeluarkannya dari edisi `draft` atau `scheduled`. Satu artikel hanya satu edisi. EIC yang menjadi penulis naskah tidak bisa mengatur naskahnya sendiri.

**Blocked by:** 07, 08.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Hanya artikel "siap dijadwalkan" yang bisa dimasukkan.
- [x] Satu artikel di dua edisi ditolak.
- [x] Urutan dan halaman tersimpan; mengeluarkan artikel hanya dari edisi non-terbit.
- [x] Aturan EIC-penulis berlaku.
- [x] Tes lulus.

## Comments

- Halaman **susunan edisi** (`journal.editorial.issues.show`, ditaut dari daftar Edisi): tabel artikel dalam edisi (nomor, judul + ID + author, halaman awal/akhir, tombol naik/turun/keluarkan) dan panel "Siap dimasukkan" berisi kandidat. Halaman awal/akhir disimpan sekaligus lewat satu form (input memakai atribut `form`). Edisi terbit atau arsip tampil baca-saja dengan keterangan.
- `Submission::scopeReadyToSchedule()` = `in_production`, belum di edisi mana pun, ada galley PDF, bahasa dan lisensi terisi; sama dengan `ProductionPanel::readiness()` (teruji berdampingan). Kandidat juga mengecualikan naskah yang ditulis EIC yang sedang membuka halaman.
- `IssueComposer` (transaksi + `lockForUpdate` pada edisi dan naskah): `add` (urutan terakhir), `remove` (urutan dirapikan 1..n), `move` (tukar dengan tetangga), `updatePages` (huruf/angka maks 20 karakter; bila keduanya angka, akhir tidak boleh lebih kecil dari awal). EIC penulis/co-author berakun tidak bisa memasukkan, mengeluarkan, memindahkan, atau mengisi halaman naskahnya; EIC lain boleh. Dua permintaan beruntun hanya menghasilkan satu baris (artikel sudah di edisi ditolak).
- Edisi `scheduled`: artikel yang dimasukkan langsung berstatus `scheduled`; dikeluarkan kembali ke `in_production` (transisi `Scheduled → InProduction` ditambahkan ke `SubmissionStatus::allowedNext()`), dengan `from_status`/`to_status` di log agar progress tracker ikut. Edisi `published`/`archived` tidak bisa disusun (403).
- Aksi log baru: `issue_article_added`, `issue_article_removed` (label editorial). `IssuePolicy::view` dan `compose`.
- Tes: `tests/Feature/Editorial/IssueCompositionTest.php`.
