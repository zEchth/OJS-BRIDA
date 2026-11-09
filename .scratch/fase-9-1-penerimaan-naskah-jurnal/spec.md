# Spec: Fase 9.1 — Penerimaan Naskah Jurnal (Buka/Tutup Manual)

Status: in-progress

Dikerjakan sesudah Fase 9 (scheduler, pengingat, email). Memakai pengaturan jurnal yang sudah ada (Atur Jurnal, tab Umum), `Journal::scopeOpenToAuthor`, dan `SubmissionSubmitter::blockers()`.

## Problem Statement

Satu-satunya cara menghentikan masuknya naskah baru ke sebuah jurnal adalah menonaktifkan jurnalnya (`status` bukan `active`). Itu ikut menyembunyikan jurnal dari situs publik dan memengaruhi hal lain. Pengelola tidak punya cara untuk berkata "jurnal tetap tampil, tetapi sedang tidak menerima naskah", dan pengunjung maupun Author tidak bisa melihat apakah sebuah jurnal sedang menerima naskah.

## Solution

Satu kotak centang manual **"Jurnal sedang menerima naskah"** di Atur Jurnal (tab Umum), dikelola Admin Jurnal. Saat dimatikan:

- Jurnal tidak muncul di pilihan jurnal wizard Kirim Naskah, dan pembuatan draft baru ke jurnal itu ditolak.
- Draft yang sudah ada tidak bisa dikirim; halaman konfirmasi menampilkan penghalang yang jelas.
- Naskah yang sudah dikirim dan sedang berjalan tidak terpengaruh sama sekali.
- Beranda publik jurnal menampilkan penanda **Tidak menerima naskah** (atau **Sedang menerima naskah** bila dibuka).

Nilai bawaan: menerima naskah, sehingga semua jurnal yang sudah ada berperilaku seperti sebelumnya.

## User Stories

### Pengelolaan (Admin Jurnal)

1. Sebagai Admin Jurnal, saya ingin kotak centang "Jurnal sedang menerima naskah" di Atur Jurnal, supaya saya bisa menutup dan membuka penerimaan naskah tanpa menonaktifkan jurnal.
2. Sebagai Admin Jurnal, saya ingin penjelasan singkat di kotak centang bahwa naskah yang sudah berjalan tidak terpengaruh, supaya saya tidak takut menutupnya.
3. Sebagai pengguna selain Admin Jurnal jurnal tersebut (jurnal lain, author, tamu), saya tidak boleh mengubah kotak centang ini.

### Author

4. Sebagai Author, saya tidak ingin jurnal yang menutup penerimaan muncul di pilihan jurnal saat memulai naskah, supaya saya tidak mengisi wizard yang sia-sia.
5. Sebagai Author, saya ingin pesan jelas "Jurnal tujuan sedang tidak menerima naskah baru" bila draf lama saya tidak bisa dikirim karena jurnal ditutup, supaya saya tahu sebabnya.
6. Sebagai Author, saya ingin draf saya tetap tersimpan saat jurnal ditutup, supaya bisa dikirim ketika dibuka lagi.
7. Sebagai Author dengan naskah yang sudah berjalan, saya ingin proses review, revisi, dan produksi tidak terganggu, supaya naskah saya tidak tertahan.

### Pengunjung

8. Sebagai pengunjung, saya ingin penanda "Sedang menerima naskah" atau "Tidak menerima naskah" di beranda jurnal, supaya saya tahu apakah layak mengirim naskah.

## Implementation Decisions

- **Penyimpanan:** kolom boolean `journals.accepting_submissions`, bawaan `true`, di-cast boolean pada model `Journal`.
- **Aturan tunggal:** `Journal::acceptsSubmissions()` = jurnal aktif DAN `accepting_submissions`. `scopeOpenToAuthor` ikut menyaring `accepting_submissions`, sehingga daftar jurnal wizard dan validasi `StoreSubmissionRequest` otomatis menolak jurnal yang ditutup.
- **Pengiriman draft:** `SubmissionSubmitter::blockers()` menambah penghalang "Jurnal tujuan sedang tidak menerima naskah baru." hanya bila jurnal aktif tetapi ditutup; penghalang "tidak terdaftar sebagai Author aktif" tidak ikut muncul ganda saat jurnal ditutup.
- **Pengaturan:** kotak centang (`<x-checkbox>`) di panel Kebijakan pada Atur Jurnal. `JournalSettingsRequest` memvalidasi boolean; kolom ini tidak masuk form Admin Sistem (`JournalRequest`).
- **Publik:** penanda di beranda jurnal (`public/journal-home`).
- **Otorisasi:** mengikuti rute Atur Jurnal yang ada (Admin Jurnal jurnal itu sendiri). Tidak ada rute baru.
- **Dokumentasi:** `docs/Progress.md` dan `docs/schema.sql` (naik versi) diperbarui saat fase ditutup.

## Testing Decisions

- **Seam tunggal:** tes fitur Pest tingkat HTTP dan basis data, tanpa seam baru.
- Cakupan: nilai bawaan; kotak centang menyimpan dan memulihkan nilai; hanya Admin Jurnal jurnal itu yang boleh mengubah; jurnal ditutup hilang dari pilihan wizard; pembuatan draft ke jurnal ditutup ditolak; pengiriman draft ditolak tanpa mengubah naskah; naskah berjalan tidak terpengaruh; penanda publik berubah mengikuti kotak centang.
- **Prior art:** `SettingsTabsTest`, `WizardStartTest`, `WizardSubmitTest`, `PublicationFlowTest`.

## Out of Scope

- Jadwal buka/tutup otomatis, tanggal batas pengiriman, atau penutupan per edisi.
- Penutupan per seksi atau jenis naskah (sudah ada lewat `is_active` masing-masing).
- Pemberitahuan email ke Author yang punya draft saat jurnal ditutup atau dibuka.
- Pesan penutupan kustom yang bisa diisi pengelola.

## Further Notes

Asumsi yang belum dikonfirmasi pengguna (tandai bila ingin diubah):

- Penutupan **manual** saja, tanpa jadwal otomatis.
- Draft lama **tidak dihapus** saat jurnal ditutup; hanya tidak bisa dikirim.
