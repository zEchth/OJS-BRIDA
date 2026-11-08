# 005 — Seragamkan bilah pencarian dan filter di semua halaman daftar

## Masalah

Bilah cari/filter di halaman daftar memakai ukuran berbeda-beda (kolom cari dan dropdown tinggi, ada yang `sm`
bertulisan kecil), judul kecil "Seksi"/"Status" di atas dropdown, tombol "Terapkan" bergaris tepi, dan kotak
centang "Hanya yang terlambat" tidak sejajar dengan kolom lain.

## Solusi (frontend saja)

Format yang dipakai di halaman Naskah Author kini berlaku di semua halaman daftar:

- `x-search-field` dan `x-select` berukuran `compact` (`py-2`, `text-sm`).
- Judul di atas dropdown dihapus, diganti `aria-label` agar tetap terbaca pembaca layar. Placeholder
  ("Semua seksi", "Semua status", ...) menjelaskan isinya.
- Tombol "Terapkan" (dan "Cari" di Copyediting EIC): `variant="gold" size="sm"`.
- Komponen baru `x-filter-toggle` untuk "Hanya yang terlambat" (Screening, Menunggu Keputusan): kotak bertepi
  setinggi kolom lain, berubah emas saat dicentang.

Halaman: Semua Naskah, Screening, Menunggu Keputusan, Naskah (Section Editor), Edisi, Copyediting (EIC dan
Copy Editor). Halaman admin/kelola (Pengguna, Jurnal, Anggota) memakai ukuran dan tombol yang sama, tetapi judul
dropdown dipertahankan karena beberapa dropdown berjejer dengan placeholder yang sama ("Semua").
