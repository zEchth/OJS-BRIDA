Status: done

# Spec: Crossref & DOI menjadi tab Atur Jurnal (khusus Admin Jurnal)

Perubahan lanjutan atas pengaturan Crossref Fase 8 (`.scratch/fase-8-penerbitan/issues/11-pengaturan-crossref-dan-generator-doi.md`). Mengubah keputusan lama bahwa EIC ikut mengelola pengaturan Crossref (cerita 41 di spec Fase 8).

## Problem Statement

Pengaturan Crossref dan prefix DOI berdiri sebagai menu sidebar sendiri, padahal ini konfigurasi jurnal yang diisi sekali dan jarang disentuh, sejenis dengan tab Atur Jurnal lainnya (Umum, Alur Publikasi, Persyaratan & Template). Selain itu `doi_prefix` bisa diubah di dua tempat (tab Umum dan halaman Crossref & DOI), dan halaman itu menyimpan kredensial pihak ketiga yang dapat diubah EIC, padahal tugas EIC adalah keputusan editorial.

## Solution

Pindahkan Crossref & DOI menjadi tab di Atur Jurnal, hanya untuk Admin Jurnal dan Admin Sistem. Hapus menunya dari sidebar Admin Jurnal dan EIC. Prefix DOI hanya diedit di tab ini. Aksi DOI di tingkat artikel tetap milik EIC.

## User Stories

1. Sebagai Admin Jurnal, saya ingin Crossref & DOI menjadi tab di Atur Jurnal, supaya semua konfigurasi jurnal ada di satu tempat dan sidebar lebih ringkas.
2. Sebagai Admin Jurnal, saya ingin prefix DOI hanya diedit di satu tempat, supaya tidak ada dua sumber untuk satu data.
3. Sebagai pemilik sistem, saya ingin kredensial Crossref hanya bisa diubah Admin Jurnal dan Admin Sistem, supaya hak akses sesempit mungkin.
4. Sebagai EIC, saya tetap ingin membuat DOI otomatis, mencoba ulang pendaftaran yang gagal, dan melihat XML deposit untuk artikel, tanpa perlu mengubah kredensial.
5. Sebagai EIC, saya ingin pesan "prefix atau kredensial belum lengkap" menyebut siapa yang bisa melengkapinya, supaya tahu harus menghubungi Admin Jurnal.

## Implementation Decisions

- **Rute:** `crossref.edit` dan `crossref.update` pindah ke grup `journal.manage.*` (peran `journal_admin`, `system_admin`; boleh untuk jurnal belum aktif). Nama baru `journal.manage.crossref.edit` dan `journal.manage.crossref.update`; nama lama dihapus (tidak ada tautan lain yang memakainya).
- **Tampilan:** `resources/views/crossref/edit.blade.php` menjadi `resources/views/manage/crossref.blade.php`, memakai `x-content-tabs` (`active="crossref"`, tab diletakkan sesudah Persyaratan & Template) dan tombol Edit di aksi panel, sama dengan tab lain.
- **Navigasi:** item "Crossref & DOI" dihapus dari sidebar Admin Jurnal dan EIC; pola aktif "Atur Jurnal" ditambah `journal.manage.crossref.*`.
- **Prefix DOI tunggal:** `doi_prefix` dihapus dari tab Umum (detail dan form) dan dikeluarkan dari aturan `JournalSettingsRequest`, sehingga penyimpanan tab Umum tidak menyentuh prefix. Form jurnal Admin Sistem tetap memuat prefix (pembuatan jurnal oleh Admin Sistem memakai `JournalRequest` tanpa perubahan).
- **Hak EIC:** hanya kehilangan akses ke halaman pengaturan. Aksi artikel (`doi.generate`, `doi.retry`, `crossref-xml`) dan policy-nya tidak diubah.
- **Pesan untuk EIC:** pesan `ProductionBlockedException` di `CrossrefDepositor` dan peringatan penerbitan edisi di `IssueController` menambahkan bahwa Admin Jurnal melengkapinya di tab Crossref & DOI pada Atur Jurnal.
- **Tanpa migrasi, tanpa dependensi baru.** Skema tidak berubah.

## Testing Decisions

- **Seam tunggal:** tes HTTP Feature (Pest), memperbarui `CrossrefSettingsTest`, `ManageDetailPanelsTest`, dan `SettingsTabsTest`.
- Cakupan: halaman terbuka untuk Admin Jurnal dan Admin Sistem; ditolak untuk EIC, Section Editor, Copy Editor, Reviewer, Author, dan admin atau EIC jurnal lain; tab tampil di Atur Jurnal; menu tidak ada di sidebar Admin Jurnal dan tidak tertaut di halaman EIC; tab Umum tidak lagi menampilkan atau mengubah `doi_prefix`; penyimpanan oleh Admin Jurnal tetap mengenkripsi kata sandi.

## Out of Scope

- Mengubah form jurnal Admin Sistem (prefix tetap di sana untuk pembuatan jurnal).
- Memindahkan `CrossrefSettingsController` ke namespace `Manage`.
- Peran penerima notifikasi saat pendaftaran DOI gagal.
- Mengubah alur deposit, generator DOI, atau mode uji dan produksi.

## Further Notes

Konsekuensi yang disadari: bila pendaftaran DOI gagal karena kredensial salah, EIC tidak bisa memperbaikinya sendiri dan harus menghubungi Admin Jurnal. Tampilan belum dilihat di browser (`docs/Progress.md` mencatat hal serupa untuk fase lain).
