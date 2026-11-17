Status: done

# Spec: Menu Naskah Admin Jurnal (Penugasan Editor dan Naskah Diterima jadi dua tab)

Perubahan lanjutan atas dua halaman Admin Jurnal yang sudah ada: Naskah Diterima (`.scratch/fase-9-1-penerimaan-naskah-jurnal/` dan penghentian naskah di Fase 8) dan Penugasan Editor (penggantian Section Editor oleh Admin Jurnal).

## Problem Statement

Admin Jurnal punya dua menu sidebar yang bentuknya sama: daftar naskah dengan pencarian dan satu aksi per baris, tanpa akses isi naskah. Penugasan Editor menangani naskah berjalan (ganti Section Editor), Naskah Diterima menangani naskah di copyediting, produksi, atau terjadwal (hentikan naskah). Dua menu terpisah memperpanjang sidebar tanpa alasan.

## Solution

Satu menu sidebar **Naskah** dengan dua tab: **Penugasan Editor** dan **Naskah Diterima**. Isi, filter, dan aksi tiap halaman tidak berubah.

## User Stories

1. Sebagai Admin Jurnal, saya ingin semua daftar naskah yang bisa saya intervensi ada di satu menu, supaya sidebar lebih ringkas.
2. Sebagai Admin Jurnal, saya ingin berpindah antara penggantian Section Editor dan penghentian naskah lewat tab, tanpa kembali ke sidebar.
3. Sebagai Section Editor, saya tidak ingin bingung dengan menu bernama sama; menu "Naskah" milik Admin Jurnal hanya tampil bagi Admin Jurnal.

## Implementation Decisions

- **Rute dan controller tidak berubah:** `journal.manage.editors.*` dan `journal.manage.accepted.*` tetap; tab hanya menautkan keduanya.
- **Komponen baru** `x-manage-submission-tabs` (props `journal`, `active`: `editors` atau `accepted`), bergaya sama dengan tab Atur Jurnal (garis bawah emas) tanpa kartu ringkasan.
- **Navigasi:** dua item sidebar Admin Jurnal diganti satu item "Naskah" (tautan ke `journal.manage.editors.index`, aktif untuk `journal.manage.editors.*` dan `journal.manage.accepted.*`). Item dan ikon Section Editor tidak berubah.
- **Judul halaman:** kedua halaman berjudul "Naskah" (judul tab tetap nama lama).
- **Tumpang tindih data diterima:** naskah di copyediting atau produksi muncul di kedua tab karena aksinya berbeda (ganti editor dan hentikan); ini disengaja.
- Tanpa migrasi, tanpa dependensi baru.

## Testing Decisions

- **Seam tunggal:** tes HTTP Feature (Pest), `tests/Feature/Manage/ManageSubmissionTabsTest.php`: tab tampil di kedua halaman; sidebar Admin Jurnal memuat "Naskah" dan tidak lagi memuat dua nama lama; item "Naskah" aktif di kedua tab. Tes yang sudah ada untuk penghentian dan penggantian Section Editor tetap berlaku tanpa perubahan.

## Out of Scope

- Menyatukan kedua daftar menjadi satu tabel dengan aksi bergantung status.
- Mengubah kolom, filter, atau hak akses kedua halaman.

## Further Notes

Tampilan belum dilihat di browser.
