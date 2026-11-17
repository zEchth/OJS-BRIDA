# 01: Gabungkan empat menu naskah EIC menjadi menu Naskah dengan empat tab

**What to build:** Satu item sidebar "Naskah" untuk EIC dengan tab Screening, Menunggu Keputusan, Copyediting, dan Semua; dua tab pertama memuat jumlah antrean.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/menu-naskah-eic/spec.md`.

- [x] Komponen `x-eic-submission-tabs` dan kelas `EicQueueCounts`
- [x] Keempat halaman memakai tab di bagian atas dan berjudul "Naskah"; kartu ringkasan Screening tetap
- [x] Sidebar EIC: empat item lama diganti satu item "Naskah", aktif di keempat tab; "Edisi" tidak berubah
- [x] Tab tidak tampil bagi Section Editor di halaman Copyediting bersama
- [x] Rute, controller, filter, dan aksi tidak berubah; seluruh tes lama tetap hijau
- [x] Tes Feature baru hijau (10 tes); Pint dijalankan

## Comments

Selesai. Suite penuh hijau (1752 tes). Tampilan belum dilihat di browser.
