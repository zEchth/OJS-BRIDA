# 23: Pemeriksaan galley final oleh author sebelum terbit

**What to build:** Setelah SE menyiapkan galley, SE (atau EIC) mengirimnya ke author untuk diperiksa sekali. Author mengunduh galley, lalu menyetujui (tidak ada perbaikan) atau meminta perbaikan dengan catatan wajib; jawaban final. Bila perbaikan diminta, SE mengganti galley tanpa putaran kedua. Artikel baru "siap dijadwalkan" setelah pemeriksaan tuntas.

**Blocked by:** 07, 10.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md` (cerita 32a–32f, bagian Implementation Decisions 8B).

- [x] Tabel `production_proofs` (satu per naskah, unik) dan model/factory; `docs/schema.sql` v3.13.
- [x] SE bertugas atau EIC mengirim galley sekali (butuh galley PDF, naskah `in_production`); pengiriman kedua ditolak.
- [x] Author pemilik naskah mengunduh galley dan menjawab sekali, final; catatan wajib bila minta perbaikan; orang lain ditolak (403), galley milik naskah lain 404.
- [x] Galley terkunci selagi author belum menjawab dan setelah disetujui; terbuka bila perbaikan diminta, dan mengganti galley menandai perbaikan dikerjakan.
- [x] `ProductionPanel::readiness()`, scope `Submission::readyToSchedule()`, dan `IssuePublisher` memakai syarat yang sama (tes kesamaan scope diperluas).
- [x] Notifikasi `proof_sent` dan `proof_responded`, aksi log `production_proof_*`, tautan notifikasi.
- [x] Tampilan: kartu "Pemeriksaan author" di tab Produksi dan panel "Pemeriksaan galley" di detail Naskah Saya.
- [x] Data demo: artikel siap dan artikel jatuh tempo punya pemeriksaan disetujui.

## Comments

- Pola mengikuti jawaban author pada copyediting (`CopyeditAuthorResponder`): satu transaksi dengan `lockForUpdate`, otorisasi lewat `SubmissionPolicy` (`sendProof`, `viewProof`, `answerProof`), jawaban tidak bisa diubah.
- Pilihan yang dikonfirmasi pengguna: perbaikan dikerjakan SE (author hanya menulis catatan) dan jawaban author wajib sebelum artikel siap dijadwalkan.
- "Perbaikan sudah dikerjakan" diturunkan dari `revised_at` yang terisi otomatis saat SE menambah atau mengganti galley setelah author meminta perbaikan; tidak ada verifikasi isi.
- Berkas: `ProductionProofManager`, `Author\ProofController`, `ProductionController::sendProof`, `author/partials/proofing.blade.php`, `editorial/partials/production-panel.blade.php`.
- Tes: `tests/Feature/Editorial/ProductionProofTest.php`; helper "siap" di tes edisi, auto-publish, DOI, dan produksi disesuaikan.
- Suite penuh dijalankan di container `app` (PHP 8.4): **1612 tes hijau** (5726 assertion); Pint bersih. Helper deposit Crossref dan tes daftar edisi ikut disesuaikan.
