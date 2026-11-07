# 11: Pengaturan Crossref jurnal dan generator DOI

**What to build:** Form pengaturan Crossref di Kelola Jurnal: prefix DOI, username, password (terenkripsi, tidak pernah ditampilkan ulang), mode uji atau produksi. Generator DOI `{prefix}/{singkatan}.{tahun}.{nomor urut per jurnal}` yang aman dari race condition, bisa diedit manual sebelum `registered`, terkunci sesudahnya.

**Blocked by:** 06.

**Status:** wontfix

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Kredensial tersimpan terenkripsi dan tidak bocor ke view, log, atau respons.
- [x] DOI terbentuk sesuai pola dengan nomor urut per jurnal tanpa duplikat saat bersamaan.
- [x] Edit manual diizinkan sebelum `registered`, ditolak sesudahnya.
- [x] Hanya yang berwenang (EIC / Admin Jurnal untuk pengaturan) yang bisa; tes lulus.

## Comments

- Halaman **Crossref & DOI** (`journal.crossref.edit/update`, `CrossrefSettingsController` + `CrossrefSettingsRequest`) untuk Admin Jurnal, EIC, dan Admin Sistem (EIC ikut sesuai spec cerita 41; karena itu rutenya di luar grup `manage` yang hanya Admin Jurnal/Sistem). Menu "Crossref & DOI" di sidebar Admin Jurnal dan EIC. Prefix DOI juga masih bisa diubah di Pengaturan Jurnal dan form Admin Sistem (kolom yang sama).
- Kolom ditulis satu per satu (bukan mass assignment, karena `Journal` memakai `$guarded = []`). Kata sandi: kosong = tidak diubah, centang "Hapus" untuk menghapus; tidak pernah dikirim ke tampilan (hanya penanda tersimpan); `crossref_password` ditambahkan ke `dontFlash` agar tidak masuk sesi saat validasi gagal. Mode produksi mewajibkan prefix, username, dan kata sandi (baru atau tersimpan). Jurnal yang belum aktif boleh dikonfigurasi.
- **`DoiGenerator`**: `{prefix}/{singkatan}.{tahun WITA}.{nomor urut 4 digit}` (singkatan dibersihkan ke huruf kecil alfanumerik; bila kosong memakai slug). Nomor urut dari `journals.doi_sequence` di bawah `lockForUpdate` pada baris jurnal (aman dari race condition di database yang sama); nomor yang sudah dipakai DOI manual dilewati; DOI yang sudah ada tidak pernah ditimpa dan tidak menghabiskan nomor; tanpa prefix tidak membuat apa pun. Dibuat otomatis saat artikel dimasukkan ke edisi (`IssueComposer::add`) dan lewat tombol "Buat DOI otomatis" di tab Produksi.
- Edit manual DOI diizinkan sebelum `registered` (form metadata, tiket 07) dan ditolak sesudahnya; tombol DOI otomatis juga menolak bila sudah ada DOI. Uji konkurensi sungguhan tetap backlog (kunci diuji berurutan).
- Tes: `tests/Feature/Crossref/CrossrefSettingsTest.php` dan `DoiGeneratorTest.php`.


## Dicabut

- Pengaturan Crossref dan generator DOI otomatis dibatalkan atas keputusan pengguna: proyek ini tidak memakai layanan pihak ketiga (Crossref). Kode dan tesnya dihapus; versi lama ada di riwayat git (commit tiket 11 `14491f2` dan tiket 12 `6dac855`).
- Yang tersisa: kolom `article_metadata.doi` (unik, opsional) diisi manual di tab Produksi dan boleh diubah kapan saja.
