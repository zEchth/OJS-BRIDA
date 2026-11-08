# 001 — Label menu "Naskah" dan hapus nama jurnal di header halaman Author

## Masalah

1. Menu sidebar Author berlabel **"Naskah Saya"**. Diminta cukup **"Naskah"**.
2. Role Author tidak punya halaman khusus per jurnal. Satu Author yang terdaftar di beberapa jurnal
   digabung menjadi satu pilihan peran (`ActiveContext::switchable()`), dan halamannya lintas jurnal
   (pemilih peran sudah menulis "Semua jurnal"). Namun header halaman (di bawah judul konten, mis. di
   halaman "Kirim Naskah") tetap menampilkan titik emas + nama satu jurnal ("Jurnal ..."), diambil dari
   `$activeAssignment->journal`. Ini menyesatkan karena hanya mewakili satu jurnal acak dari penugasan Author.

## Solusi

### Frontend

- `app/Support/Navigation.php` (blok `'author'`, ~baris 68): ubah label `'Naskah Saya'` menjadi `'Naskah'`.
  Route dan pola aktif (`submissions.index`, `submissions.*`) tidak berubah.
- `resources/views/components/layouts/app.blade.php` (~baris 157): sembunyikan baris nama jurnal bila peran
  aktif adalah Author, mis.:

  ```blade
  @if ($activeAssignment?->journal && $activeAssignment->role->slug !== 'author')
  ```

  Peran lain (Editor, Section Editor, Reviewer, Copy Editor) tetap menampilkan nama jurnal karena
  halamannya terikat pada satu jurnal.

### Penyeragaman judul (sudah diterapkan)

- Author: judul/heading di `author/submissions-index` dan `author/submission-show`, tautan kembali, tombol
  "Ke Naskah" di `wizard-done`, dan teks petunjuk di layar yang sama.
- Section Editor: menu sidebar, judul `editorial/assigned-index`, `heading`/`backLabel` di
  `AssignedSubmissionController`, dan label kartu dasbor ("Naskah") di `DashboardData`.
- Kolom "Jurnal" di tabel daftar naskah dan panel "Jurnal" di detail naskah tetap ada (informasi per naskah).

### Backend

Tidak ada perubahan.

## Pengujian

- Perbarui `tests/Feature/Submissions/MySubmissionsTest.php` (~baris 78) dan assertion `Ke Naskah Saya`
  bila teks tombol ikut diubah.
- Tambah tes: halaman Author tidak menampilkan nama jurnal di header; halaman Editor tetap menampilkannya.
