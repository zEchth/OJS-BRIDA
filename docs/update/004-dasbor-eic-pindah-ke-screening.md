# 004 — Hapus dasbor EIC, pindahkan kartu ke halaman Screening

## Masalah

EIC punya menu "Dasbor" sendiri, padahal kartu ringkasan dan antreannya tumpang tindih dengan halaman Screening
dan menu lain di sidebar (Menunggu Keputusan, Semua Naskah, Copyediting, Edisi).

## Solusi

### Frontend

- `app/Support/Navigation.php`: menu "Dasbor" dihapus dari peran `eic`.
- `resources/views/dashboard/eic.blade.php` dihapus, termasuk tabel "Antrean naskah" (Screening sudah menjadi
  antreannya).
- `editorial/screening.blade.php`: kartu ringkasan (`x-stat-grid`) tampil di atas daftar.
- Kartu yang tersisa: **Screening Terlambat, Dalam Review, Copyediting, Production, Edisi Terjadwal**.
- Kartu **Menunggu Screening**, **Menunggu Keputusan**, dan **Artikel Terbit** dihapus. Menu sidebar
  "Menunggu Keputusan" tetap ada.

### Backend

- `DashboardController`: bila peran aktif `eic`, redirect ke `journal.editorial.screening` pada jurnalnya
  (login tetap ke `dashboard`).
- `App\Support\EicScreeningStats` (baru): menghitung kartu; dipindah dari `DashboardData::eic()` yang dihapus.
- `ScreeningController::index` mengirim `stats` ke view.

### Keputusan screening (detail naskah EIC)

- Panel besar dengan dua form berdampingan diganti bilah ringkas berisi dua tombol: **Teruskan ke review** (emas)
  dan **Tolak naskah** (merah). Masing-masing membuka modal berisi form-nya (kolom `compact`, tombol `sm`).
- Keduanya memakai dialog konfirmasi (`data-confirm`). Konfirmasi penerusan ke review baru; konfirmasi desk
  reject tetap.
- Bila validasi gagal, modal yang bersangkutan terbuka lagi dengan isian dan pesan error.

## Pengujian

- Redirect `/dashboard` EIC, tidak ada menu Dasbor, kartu di Screening (Screening Terlambat sama dengan antrean),
  kartu yang dihapus tidak ada lagi. Tes lama yang membuka `dashboard` sebagai EIC diarahkan ke Screening.
