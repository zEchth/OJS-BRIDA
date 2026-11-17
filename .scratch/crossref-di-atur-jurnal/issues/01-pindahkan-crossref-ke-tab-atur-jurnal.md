# 01: Pindahkan Crossref & DOI ke tab Atur Jurnal

**What to build:** Crossref & DOI menjadi tab di Atur Jurnal untuk Admin Jurnal dan Admin Sistem. Menu sidebar dihapus, prefix DOI hanya diedit di tab ini, akses EIC ke pengaturan dicabut, dan pesan "belum lengkap" untuk EIC menyebut Admin Jurnal.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/crossref-di-atur-jurnal/spec.md`. Mengubah keputusan di `.scratch/fase-8-penerbitan/issues/11-pengaturan-crossref-dan-generator-doi.md`.

- [x] Rute `journal.manage.crossref.edit` dan `journal.manage.crossref.update` di grup `manage`; nama dan URL lama dihapus
- [x] View dipindah ke `manage/crossref.blade.php` dengan `x-content-tabs`, tombol Edit di aksi panel, panel samping tetap
- [x] Item "Crossref & DOI" dihapus dari sidebar Admin Jurnal dan EIC; "Atur Jurnal" aktif di tab Crossref
- [x] `doi_prefix` dihapus dari tab Umum dan dari aturan `JournalSettingsRequest`; menyimpan tab Umum tidak mengubah prefix
- [x] EIC ditolak (403) di halaman dan penyimpanan; aksi DOI artikel milik EIC tidak berubah
- [x] Pesan `CrossrefDepositor` dan peringatan penerbitan edisi menyebut Admin Jurnal dan lokasi tab
- [x] Tes Feature hijau: `CrossrefSettingsTest`, `ManageDetailPanelsTest`, `SettingsTabsTest`; Pint dijalankan

## Comments

Selesai. Kredensial tetap tersimpan terenkripsi dan tidak ditampilkan ulang (tidak diubah). Form jurnal Admin Sistem dan halaman detail jurnalnya masih memuat prefix DOI; keduanya sengaja dibiarkan. Tampilan tab belum dilihat di browser.
