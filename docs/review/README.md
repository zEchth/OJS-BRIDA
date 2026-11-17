# Prioritas temuan review

Gabungan temuan dari [001](001-gabung-menu-reviewer-dan-copy-editor.md) dan
[002](002-review-35-commit-belum-push.md), diurutkan menurut prioritas. Temuan yang muncul di kedua catatan
ditulis sekali.

Jenis perubahan:

- **Perbaikan**: alur tetap sama, hanya bug yang hilang.
- **Keputusan**: mengubah perilaku, jadi perlu persetujuan dulu.
- **Refactor**: hasil tidak berubah, tetapi banyak file tersentuh.

Status per 2026-11-18: semua temuan **Perbaikan** dan **Keputusan** sudah diperbaiki, dan seluruh test suite
lolos (1817 test). Setiap perbaikan bug punya test yang gagal pada kode lama. Dua dari tiga **Refactor** juga
selesai; yang tersisa hanya penggabungan query COUNT, yang sengaja ditunda sampai terbukti lambat.

## P1 — Segera: data hilang atau salah, atau pengguna terblokir

| # | Temuan | Jenis | Status |
|---|---|---|---|
| [002 #1](002-review-35-commit-belum-push.md#1-upload-file-terbawa-ke-item-berikutnya) | Upload file terbawa ke anggota/template/pengumuman berikutnya | Perbaikan | ✅ Diperbaiki |
| [002 #3](002-review-35-commit-belum-push.md#3-foto-profil-lama-terhapus-bila-upload-gagal) | Foto profil lama terhapus bila upload ke S3 gagal | Perbaikan | ✅ Diperbaiki |
| [001 #2](001-gabung-menu-reviewer-dan-copy-editor.md#2-jurnal-nonaktif-membuat-reviewercopy-editor-kena-404) / [002 #4](002-review-35-commit-belum-push.md#4-reviewercopy-editor-kena-404-di-jurnal-nonaktif) | Reviewer/Copy Editor kena 404 setelah login bila jurnalnya nonaktif | Keputusan | ✅ Diperbaiki: peran EIC, Section Editor, Reviewer, dan Copy Editor di jurnal nonaktif dilewati saat memilih peran aktif dan tidak muncul di pemilih peran |
| [002 #2](002-review-35-commit-belum-push.md#2-panel-staf-tertutup-setelah-error-validasi) | Panel staf tertutup setelah error validasi, pesan error tak terlihat | Perbaikan | ✅ Diperbaiki |

## P2 — Penting: bug nyata dengan dampak sedang

| # | Temuan | Jenis | Status |
|---|---|---|---|
| [001 #1](001-gabung-menu-reviewer-dan-copy-editor.md#1-pesan-flash-hilang-saat-ganti-peran-ke-reviewercopy-editor) | Pesan "Peran aktif diganti" hilang (ternyata untuk semua peran, termasuk Author) | Perbaikan | ✅ Diperbaiki |
| [002 #5](002-review-35-commit-belum-push.md#5-panel-staf-jurnal-baru-kosong-bila-jurnal-tidak-di-halaman-1) | Panel staf jurnal baru kosong bila jurnal tidak di halaman 1 | Keputusan | ✅ Diperbaiki: redirect ke halaman tempat jurnal baru berada |
| [001 #3](001-gabung-menu-reviewer-dan-copy-editor.md#3-tab-selesai-bentrok-dengan-filter) | Tab "Selesai" bentrok dengan dropdown/chip filter | Keputusan | ✅ Diperbaiki: filter disembunyikan di tab Selesai, opsi Selesai dihapus dari dropdown Penugasan |
| [002 #10](002-review-35-commit-belum-push.md#10-tiga-field-upload-namefile-di-satu-form-revisi) | Field upload `name="file"` ganda: id ganda, error tampil di semuanya (form revisi dan wizard upload) | Perbaikan | ✅ Diperbaiki |
| [002 #12](002-review-35-commit-belum-push.md#12-autocompleteoff-dipindah-ke-div) | `autocomplete="off"` Crossref di `<div>` tidak berefek | Perbaikan | ✅ Diperbaiki |
| [001 #4](001-gabung-menu-reviewer-dan-copy-editor.md#4-cek-tab-penugasan-aktif-tertipu-sidebar) | Test tab Penugasan aktif tertipu sidebar | Perbaikan (test) | ✅ Diperbaiki |
| [001 #5](001-gabung-menu-reviewer-dan-copy-editor.md#5-cek-angka-badge-tertipu-nama-class) | Test angka badge tertipu nama class | Perbaikan (test) | ✅ Diperbaiki |

## P3 — Sedang: perlu diputuskan atau dampaknya kecil

| # | Temuan | Jenis | Status |
|---|---|---|---|
| [002 #7](002-review-35-commit-belum-push.md#7-ganti-email-tanpa-verifikasi) | Ganti email tanpa verifikasi (fitur baru bila ditambahkan) | Keputusan | ✅ Diperbaiki: email baru berlaku setelah link konfirmasi (60 menit) dibuka; spec di `.scratch/verifikasi-ganti-email/` |
| [002 #6](002-review-35-commit-belum-push.md#6-pesan-validasi-password-email-tidak-pernah-tampil) | Pesan validasi password email kustom tidak tampil | Perbaikan | ✅ Diperbaiki |
| [002 #11](002-review-35-commit-belum-push.md#11-aria-labelledby-modal-rusak) | `aria-labelledby` modal rusak, dialog tanpa nama di pembaca layar | Perbaikan | ✅ Diperbaiki |
| [002 #8](002-review-35-commit-belum-push.md#8-respons-304-avatar-tetap-mengunduh-dari-s3) | Respons 304 avatar tetap mengunduh dari S3 | Perbaikan | ✅ Diperbaiki |
| [002 #9](002-review-35-commit-belum-push.md#9-userphotourl-selalu-foto-pengguna-yang-login) | `User::photoUrl()` selalu foto pengguna login (belum dipakai untuk user lain) | Perbaikan (docblock) | ✅ Docblock diperjelas, perilaku tetap |

## P4 — Rendah: kebersihan kode

| # | Temuan | Jenis | Status |
|---|---|---|---|
| [001 #6](001-gabung-menu-reviewer-dan-copy-editor.md#6-fallback-diam-diam-ke-halaman-copy-editor) | Fallback diam-diam ke halaman Copy Editor, ganti dengan `match` | Perbaikan | ✅ Diperbaiki |
| [001 #7](001-gabung-menu-reviewer-dan-copy-editor.md#7-elemen-kelima-filter-di-navigation-sudah-mati) / [002 #14](002-review-35-commit-belum-push.md#14-elemen-kelima-filter-di-navigation-mati) | Elemen kelima `filter` di Navigation mati | Perbaikan | ✅ Diperbaiki |
| [001 #8](001-gabung-menu-reviewer-dan-copy-editor.md#8-guard-dan-fallback-stats-yang-tidak-pernah-berlaku) | Guard dan fallback stats yang tidak pernah berlaku | Perbaikan | ✅ Diperbaiki (fallback stats Reviewer tetap, masih dipakai tab Berjalan/Riwayat) |
| [002 #16](002-review-35-commit-belum-push.md#16-docblock-contributions-salah-tempat) | Docblock `contributions()` salah tempat | Perbaikan | ✅ Diperbaiki |
| [002 #17](002-review-35-commit-belum-push.md#17-dua-statement-php-dalam-satu-baris) | Dua statement `@php` dalam satu baris | Perbaikan | ✅ Diperbaiki |
| [002 #18](002-review-35-commit-belum-push.md#18-komentar-inline-untuk-logika-biasa) | Komentar inline di `DemoDataSeeder` | Perbaikan | ✅ Diperbaiki (diganti nama variabel yang jelas) |
| [002 #19](002-review-35-commit-belum-push.md#19-redirect-settingspassword-memakai-path-hardcode) | Redirect `/settings/password` memakai path hardcode | Perbaikan | ✅ Diperbaiki |

## P5 — Ditunda: refactor besar

| # | Temuan | Jenis | Status |
|---|---|---|---|
| [001 #10](001-gabung-menu-reviewer-dan-copy-editor.md#10-query-count-tambahan-di-setiap-tab-reviewer) / [002 #15](002-review-35-commit-belum-push.md#15-query-count-berlebih-di-komponen-tab) | Query COUNT berlebih di komponen tab | Refactor | ⏸ Ditunda |
| [001 #9](001-gabung-menu-reviewer-dan-copy-editor.md#9-markup-tab-nav-terduplikasi) | Markup tab nav terduplikasi, buat `x-tab-nav` | Refactor | ✅ Selesai: enam komponen tab memakai `x-tab-nav` |
| [002 #13](002-review-35-commit-belum-push.md#13-format-ukuran-file-disalin-13-kali) | Format ukuran file disalin 13 kali, buat satu helper | Refactor | ✅ Selesai: `App\Support\FileSize::format()`; panel template kini juga memakai MB untuk berkas ≥ 1 MB |
