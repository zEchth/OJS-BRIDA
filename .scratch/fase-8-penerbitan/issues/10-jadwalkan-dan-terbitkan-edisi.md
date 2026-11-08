# 10: Jadwalkan dan terbitkan edisi

**What to build:** Tombol jadwalkan (tanggal) dan terbitkan. Edisi dan semua artikelnya berubah status dalam satu transaksi (`scheduled`, lalu `published` dengan tanggal terbit). Edisi kosong atau artikel tanpa galley ditolak. Notifikasi ke author (tautan publik) dan log. Tombol terbit manual aktif untuk edisi `draft` maupun `scheduled` karena scheduler baru di Fase 9.

**Blocked by:** 09.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Perubahan status edisi dan artikel atomik.
- [x] Edisi kosong / artikel tanpa galley ditolak dengan pesan jelas.
- [x] Status di Naskah Saya mengikuti (`scheduled`, `published`).
- [x] Penerbitan ganda dari dua tab hanya sekali.
- [x] Notifikasi dan log; tes lulus.

## Comments

- Panel "Penerbitan" di halaman susunan edisi: **Jadwalkan** (tanggal; waktu WITA, disimpan sebagai 00.00 WITA pada tanggal itu, tidak boleh sebelum hari ini), **Terbitkan sekarang** (edisi draf atau terjadwal), dan **Batalkan jadwal** (tambahan saya: tanpa ini edisi yang salah jadwal tidak bisa diperbaiki; edisi kembali draf, artikel kembali `in_production`).
- `IssuePublisher` (satu transaksi, `lockForUpdate` pada edisi dan semua artikelnya): syarat sebelum perubahan apa pun: edisi tidak kosong, setiap artikel masih `in_production`/`scheduled` dan lolos kesiapan (galley PDF, bahasa, lisensi), dan edisi tidak memuat naskah yang ditulis EIC pelaku. Satu syarat gagal menolak seluruh edisi dengan pesan menyebut ID artikel; kegagalan di tengah (mis. notifikasi) membatalkan semuanya (teruji dengan mock).
- Penerbitan: edisi `published` dengan `published_at = now`, artikel `published` dengan `submissions.published_at` sama, `current_stage` dan `due_at` dikosongkan. Penjadwalan: edisi dan artikel `scheduled`. Log `scheduled` / `published` / `unscheduled` dengan `from_status`/`to_status` (progress tracker ikut), notifikasi author `article_scheduled` dan `published`. Penerbitan ganda: klik kedua ditolak 403 oleh Policy (status sudah `published`), hanya satu set log dan notifikasi.
- `SubmissionStatus::InProduction` kini boleh langsung ke `Published` (terbit dari edisi draf tanpa penjadwalan).
- Tautan notifikasi `published` sementara ke detail naskah author; tiket 15 mengarahkannya ke halaman artikel publik. Hook deposit Crossref saat terbit ditambahkan di tiket 12.
- Tes: `tests/Feature/Editorial/IssuePublishTest.php`.
- **Diperbarui oleh tiket 23:** pemeriksaan kesiapan saat jadwalkan dan terbit memakai `ProductionPanel::readiness()`, yang kini mencakup pemeriksaan galley oleh author. Artikel tanpa persetujuan author (atau perbaikan yang belum dikerjakan) ditolak dengan pesan "Galley sudah diperiksa author".
