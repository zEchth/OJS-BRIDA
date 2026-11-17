# 01: Gabungkan Penugasan Editor dan Naskah Diterima menjadi menu Naskah

**What to build:** Satu menu sidebar "Naskah" untuk Admin Jurnal dengan dua tab (Penugasan Editor, Naskah Diterima), memakai halaman dan rute yang sudah ada.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/menu-naskah-admin-jurnal/spec.md`.

- [x] Komponen `x-manage-submission-tabs` dengan tab `editors` dan `accepted`
- [x] Kedua halaman memakai tab dan berjudul "Naskah"
- [x] Sidebar Admin Jurnal: dua item lama diganti satu item "Naskah", aktif di kedua tab
- [x] Rute, controller, filter, dan aksi tidak berubah; tes penghentian dan penggantian Section Editor tetap hijau
- [x] Tes Feature baru hijau; Pint dijalankan

## Comments

Selesai. Nama menu "Naskah" sengaja dipilih sama dengan menu Section Editor karena hanya tampil bagi Admin Jurnal. Perubahan kecil lain di commit yang sama: subtitle panel di halaman Seksi & Jenis Naskah dihapus dan contoh jenis naskah dipindah menjadi placeholder.
