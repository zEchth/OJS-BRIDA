# Spec: Fase 9.2 — Akreditasi SINTA Terstruktur

Status: done

Dikerjakan sesudah Fase 9.1. Mengganti kolom teks `journals.accreditation` ("SINTA 2") dengan data terstruktur. Memakai halaman Akreditasi portal (Fase 8.6), Atur Jurnal, form jurnal Admin Sistem, dan `PublicCatalog`.

## Problem Statement

Akreditasi jurnal hanya berupa satu teks dari dropdown. Akibatnya portal tidak bisa menunjukkan dasar klaim (nomor SK), tidak tahu kapan akreditasi berakhir (peringkat yang sudah kedaluwarsa tetap tampil sebagai klaim aktif), tidak menyimpan riwayat naik/turun peringkat, dan pengunjung tidak punya cara memverifikasi ke sumber resminya, SINTA.

## Solution

Data akreditasi disimpan terstruktur di tabel `journal_accreditations`: peringkat 1–6, nomor SK, masa berlaku, dan tautan profil jurnal di SINTA. Diisi manual (SINTA tidak punya API publik resmi, dan scraping rapuh serta tidak etis). Hanya akreditasi yang **sedang berlaku** yang tampil di publik; yang sudah berakhir atau belum mulai otomatis disembunyikan tanpa menunggu admin. Pengelola diberi peringatan di form saat akreditasi sudah atau segera berakhir (90 hari).

## User Stories

### Pengelolaan

1. Sebagai Admin Jurnal, saya ingin mengisi peringkat SINTA, nomor SK, masa berlaku, dan tautan profil SINTA di Atur Jurnal, supaya klaim akreditasi jurnal saya punya dasar yang bisa diperiksa.
2. Sebagai Admin Sistem, saya ingin mengisi atau memperbaiki isian yang sama dari form jurnal, supaya data portal bisa dikoreksi tanpa masuk sebagai Admin Jurnal.
3. Sebagai pengelola, saya ingin nomor SK dan tanggal berakhir wajib diisi saat peringkat dipilih, supaya tidak ada klaim tanpa dasar dan tanpa batas waktu.
4. Sebagai pengelola, saya ingin tautan SINTA hanya menerima domain SINTA resmi (https), supaya kolom ini tidak dipakai menaut ke situs lain.
5. Sebagai pengelola, saya ingin peringatan di form bila akreditasi sudah berakhir atau berakhir dalam 90 hari, supaya saya segera memperbaruinya.
6. Sebagai pengelola, saya ingin riwayat akreditasi tersimpan saat peringkat atau nomor SK berubah, supaya naik/turun peringkat tercatat; memperbaiki tanggal atau tautan pada SK yang sama cukup memperbarui catatan itu.
7. Sebagai pengelola, saya ingin mengosongkan peringkat untuk menyatakan jurnal belum terakreditasi.
8. Sebagai Admin Sistem, saya ingin menyaring daftar jurnal menurut peringkat yang sedang berlaku dan ekspor CSV memuatnya.

### Publik

9. Sebagai pengunjung, saya ingin hanya melihat akreditasi yang masih berlaku, supaya tidak tertipu peringkat kedaluwarsa.
10. Sebagai pengunjung, saya ingin halaman Akreditasi menampilkan peringkat, masa berlaku, dan tautan verifikasi ke SINTA, urut dari peringkat terbaik lalu nama.
11. Sebagai pengunjung, saya ingin sidebar jurnal menampilkan peringkat, masa berlaku, nomor SK, dan tautan "Verifikasi di SINTA".

## Implementation Decisions

- **Tabel `journal_accreditations`:** `journal_id`, `rank` (1–6), `sk_number`, `valid_from`, `valid_until`, `sinta_url`. Kolom `journals.accreditation` dihapus; migration memindahkan nilai "SINTA n" menjadi baris tanpa SK dan tanpa masa berlaku (data lama dianggap berlaku tanpa batas sampai dilengkapi).
- **Berlaku:** `JournalAccreditation::scopeCurrent()` (sudah mulai atau tanpa tanggal mulai, dan belum lewat tanggal berakhir). `Journal::currentAccreditation()` (`hasOne ofMany`) dan accessor `accreditation` mengembalikan label ("SINTA 2") atau null, sehingga tampilan lama yang membaca `$journal->accreditation` tetap bekerja.
- **Penyimpanan:** `JournalAccreditationRecorder`. Peringkat kosong menghapus catatan terbaru; peringkat atau SK berubah menambah baris; selain itu memperbarui catatan terbaru. Tidak berbuat apa-apa bila field akreditasi tidak ada dalam request.
- **Validasi:** `JournalRequest` (diwarisi `JournalSettingsRequest`): peringkat 1–6, SK dan tanggal berakhir `required_with` peringkat, tanggal berakhir `after_or_equal` tanggal mulai, tautan `url:https` dengan host di `JournalAccreditation::SINTA_HOSTS`. Pemisahan kolom jurnal dan akreditasi lewat `journalAttributes()` dan `accreditationAttributes()`.
- **Form:** satu komponen `x-accreditation-fields` dipakai Atur Jurnal dan form Admin Sistem; memuat catatan terbaru (termasuk kedaluwarsa) dan menampilkan peringatan.
- **Publik:** `PublicCatalog::accreditedJournals()` hanya jurnal aktif dengan akreditasi berlaku, diurutkan di koleksi (peringkat, lalu nama). Halaman Akreditasi dan sidebar menampilkan masa berlaku, SK, dan tautan.
- **Tanpa integrasi SINTA otomatis:** tidak ada API publik resmi.
- **Dokumentasi:** `docs/Progress.md` dan `docs/schema.sql` v3.15.

## Testing Decisions

- Tes fitur Pest tingkat HTTP dan basis data (`tests/Feature/Manage/AccreditationTest.php`), plus penyesuaian `SitePageTest`. Cakupan: simpan dan muat ulang; validasi; riwayat (perbarui vs tambah vs hapus); kedaluwarsa dan belum mulai tersembunyi; peringatan form; tampilan publik dan urutan; filter dan ekspor Admin Sistem.
- **Prior art:** `SitePageTest`, `SettingsTabsTest`, `JournalArchiveTest`.

## Out of Scope

- Pengambilan data otomatis dari SINTA atau ARJUNA.
- Pengingat terjadwal (notifikasi atau email) menjelang berakhir; saat ini peringatan hanya tampil di form. Dikerjakan di Fase 9.3 (`.scratch/fase-9-3-pengingat-akreditasi/`).
- Halaman riwayat akreditasi di UI (data tersimpan, belum ditampilkan).
- Lampiran berkas SK dan akreditasi non-SINTA (mis. DOAJ, Scopus).

## Further Notes

Keputusan yang diambil atas dasar best practice (bukan permintaan eksplisit):

- **Admin Jurnal dan Admin Sistem sama-sama boleh mengisi.** Admin Jurnal memegang SK sehingga datanya paling mutakhir; verifikasi diserahkan ke pengunjung lewat tautan SINTA dan nomor SK yang wajib.
- **Kedaluwarsa disembunyikan otomatis** dari publik tanpa menunggu tindakan admin, supaya klaim yang usang tidak pernah tampil.
