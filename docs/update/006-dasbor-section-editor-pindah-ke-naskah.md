# 006 — Hapus dasbor Section Editor, pindahkan kartu ke halaman Naskah

## Masalah

Section Editor punya menu "Dasbor" sendiri, padahal kartu ringkasan dan antreannya tumpang tindih dengan halaman
Naskah (daftar naskah yang ditugaskan kepadanya) dan filter di sidebar.

## Solusi

### Frontend

- `app/Support/Navigation.php`: menu "Dasbor" dihapus dari peran `section_editor`.
- `resources/views/dashboard/section-editor.blade.php` dihapus, termasuk tabel antrean (halaman Naskah sudah
  menjadi daftarnya, diurutkan menurut tenggat).
- `editorial/assigned-index.blade.php`: kartu ringkasan (`x-stat-grid`) tampil di atas daftar. Semua kartu
  dipertahankan: Naskah, Perlu Reviewer, Perlu Evaluasi, Revisi Menunggu Diperiksa, Terlambat, Copyediting,
  Production.

### Backend

- `DashboardController`: bila peran aktif `section_editor`, redirect ke `journal.editorial.assigned.index`
  pada jurnalnya.
- `App\Support\SectionEditorStats` (baru): menghitung kartu; dipindah dari `DashboardData::sectionEditor()`
  yang dihapus. Definisi tiap kartu tetap sama dengan filter daftar yang ditautnya.
- `AssignedSubmissionController::index` mengirim `stats` ke view.

### Penyesuaian lanjutan

- Menu sidebar **Evaluasi Review** dan **Periksa Revisi** dihapus (hanya halaman Naskah berfilter). Kartu
  "Perlu Evaluasi" dan "Revisi Menunggu Diperiksa" tetap menaut ke halaman Naskah dengan filter aktif, seperti kartu
  "Perlu Reviewer". Saat filter itu dipakai, menu "Naskah" yang menyala.
- Kartu ringkasan disembunyikan di halaman Production (Naskah dengan filter `production`).
- Kolom cari reviewer di panel Undang reviewer memakai `x-search-field` ukuran `compact`, dengan tombol "Cari"
  emas `sm`.

## Pengujian

- Redirect `/dashboard` Section Editor, tidak ada menu Dasbor, kartu di halaman Naskah. Tes lama yang membuka
  `dashboard` sebagai Section Editor diarahkan ke halaman Naskah.
