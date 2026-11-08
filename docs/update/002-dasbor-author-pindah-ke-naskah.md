# 002 — Hapus dasbor Author, pindahkan ringkasan ke halaman Naskah, tambah pencarian

## Masalah

- Author punya menu "Dasbor" sendiri, padahal halamannya lintas jurnal dan isinya (kartu ringkasan + naskah
  terbaru) tumpang tindih dengan halaman Naskah.
- Halaman Naskah belum punya pencarian, hanya filter status.

## Solusi

### Frontend

- `app/Support/Navigation.php`: menu "Dasbor" dihapus dari peran `author`.
- `resources/views/dashboard/author.blade.php` dihapus. Kartu ringkasan (Total Naskah, Dalam Review, Perlu Revisi,
  Copyediting dan Produksi, Terbit) kini tampil di atas daftar di `author/submissions-index.blade.php`.
  Tabel "Naskah terbaru" ikut dihapus karena daftar Naskah sudah mengurutkan dari yang terbaru diperbarui.
- Daftar Naskah mendapat kolom cari (`x-search-field`, judul atau ID seperti `BR-12`), digabung dengan filter
  status, plus `x-filter-chips` untuk menghapus tiap kriteria. Tombol "Hapus filter" lama diganti chip.
- Tombol "Batal" di `wizard-start` kini kembali ke Naskah.

### Backend

- `DashboardController`: bila peran aktif `author`, redirect ke `submissions.index` (login tetap ke `dashboard`,
  jadi tidak perlu mengubah alur auth).
- `App\Support\AuthorSubmissionStats` (baru): menghitung kartu ringkasan; dipindah dari `DashboardData::author()`
  yang dihapus.
- `MySubmissionController::index`: menerima `q` (memakai `Submission::matchingSearch`) dan mengirim `stats` ke view.

## Pengujian

- Redirect dasbor author, tidak ada tautan Dasbor di sidebar, kartu di halaman Naskah, pencarian (judul, ID,
  gabungan dengan status, hasil kosong). Tes lama yang membuka `dashboard` sebagai author diarahkan ke Naskah.
