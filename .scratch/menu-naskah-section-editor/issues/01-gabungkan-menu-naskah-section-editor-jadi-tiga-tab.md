# 01: Gabungkan tiga menu naskah Section Editor menjadi menu Naskah dengan tiga tab

**What to build:** Satu item sidebar "Naskah" untuk Section Editor dengan tab Semua, Copyediting, dan Production; dua tab tahap memuat jumlah.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/menu-naskah-section-editor/spec.md`.

- [x] Komponen `x-section-editor-submission-tabs` dan kelas `SectionEditorQueueCounts`
- [x] Halaman Naskah dan Copyediting memakai tab dan berjudul "Naskah"; halaman Copyediting tidak menampilkan dua deretan tab bagi EIC
- [x] Sidebar Section Editor: tiga item lama diganti satu item "Naskah", aktif di semua tab termasuk filter production
- [x] Rute, controller, filter, dan aksi tidak berubah
- [x] Tes Feature baru hijau; tes EIC diperbarui; Pint dijalankan
- [x] Kartu ringkasan: Copyediting dan Production dihapus, "Naskah" menjadi "Naskah Aktif", kartu tampil di atas tab pada semua tab (lihat spec, bagian Penyesuaian kartu ringkasan)

## Comments

Selesai. Satu kendala saat verifikasi: menjalankan tes terarah sementara suite penuh masih berjalan di database `ojs_testing` yang sama menimbulkan galat migrasi palsu; suite penuh dijalankan ulang sendirian. Tampilan belum dilihat di browser.

Susulan: kartu ringkasan disesuaikan (5 kartu, di atas tab pada semua tab) dan kasus pengguna berperan ganda diperbaiki. Suite penuh hijau (1768 tes).
