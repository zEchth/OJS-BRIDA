# 03: Alur publikasi dinamis, data demo, dan penutupan Fase 8.5

**What to build:** Admin Jurnal mengatur **alur publikasi** jurnalnya dan pembaca melihat timeline yang menarik di beranda jurnal. Admin menambah, mengubah, menghapus, dan mengurutkan 1–8 langkah (judul, deskripsi singkat, ikon dari set ikon proyek, warna dari token palet) dengan pratinjau langsung, tombol "Kembalikan ke bawaan" (empat langkah awal: Pengajuan, Review, Revisi, Publikasi), dan saklar sembunyikan seluruh bagian. Jurnal tanpa data memakai empat langkah bawaan saat render. Tampilan publik: timeline bernomor dengan ikon dan garis penghubung, horizontal di desktop dan vertikal di HP, animasi masuk halus yang dimatikan bila `prefers-reduced-motion`. Setelah itu, data demo diisi (anggota tim, pengumuman tersemat/draf/kedaluwarsa, halaman About, alur publikasi) dan fase ditutup: `docs/Progress.md` dan `docs/schema.sql` (naik versi) diperbarui, perubahan Markdown ke HTML dicatat di daftar keputusan.

**Blocked by:** 01 (editor teks dan halaman About untuk data demo), 02 (tim editorial dan pengumuman untuk data demo)

**Status:** done

- [x] Admin Jurnal mengelola langkah alur (tambah, ubah, hapus, urut, ikon, warna) dengan batas 1–8 ditegakkan di server
- [x] Pratinjau langsung tampil saat mengedit; "Kembalikan ke bawaan" memulihkan empat langkah awal
- [x] Saklar sembunyikan menghilangkan bagian alur dari beranda jurnal
- [x] Jurnal tanpa data langkah menampilkan empat langkah bawaan
- [x] Timeline publik horizontal di desktop, vertikal di HP, animasi hormat pada `prefers-reduced-motion`
- [x] Hanya Admin Jurnal jurnal itu yang bisa mengubah; peran lain dan jurnal lain ditolak
- [x] Data demo mengisi tim editorial, pengumuman (tersemat, draf, kedaluwarsa), About, dan alur publikasi untuk jurnal demo
- [x] `docs/Progress.md` dan `docs/schema.sql` diperbarui (versi naik) dan keputusan Markdown ke HTML dicatat
- [x] Tes fitur Pest (batas langkah, urutan, pulihkan, saklar, fallback, otorisasi) hijau; seluruh rangkaian tes hijau; Pint dijalankan

## Comments

Selesai. Tes otomatis hijau (1462). Seeder diuji idempoten di database tes; database dev belum memiliki jurnal demo sehingga seeder belum dijalankan di sana. Tampilan (pratinjau langsung, timeline, animasi) belum dicoba di browser.
