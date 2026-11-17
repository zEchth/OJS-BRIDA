Status: done

# Spec: Menu Naskah Section Editor (Naskah, Copyediting, Production jadi tiga tab)

Perubahan lanjutan setelah `.scratch/menu-naskah-admin-jurnal/spec.md` dan `.scratch/menu-naskah-eic/spec.md`, dengan pola yang sama.

## Problem Statement

Sidebar Section Editor memuat tiga item naskah: Naskah, Copyediting, dan Production. "Production" hanyalah filter `?filter=production` pada halaman Naskah, dan Copyediting adalah daftar naskah Section Editor yang sama pada satu tahap. Tiga menu untuk satu domain membuat sidebar panjang dan membingungkan.

## Solution

Satu menu sidebar **Naskah** dengan tiga tab: **Semua** (naskah yang ditugaskan, termasuk kartu ringkasan dan filter), **Copyediting**, dan **Production**. Dua tab tahap memuat jumlah naskahnya.

## User Stories

1. Sebagai Section Editor, saya ingin semua daftar naskah saya ada di satu menu, supaya sidebar ringkas dan saya berpindah tahap lewat tab.
2. Sebagai Section Editor, saya ingin jumlah naskah pada tab Copyediting dan Production, supaya tahu ada pekerjaan di tahap itu.
3. Sebagai EIC, saya tidak ingin dua deretan tab pada halaman Copyediting yang saya pakai bersama Section Editor.

## Implementation Decisions

- **Komponen** `x-section-editor-submission-tabs` (props `journal`, `active`: `all`, `copyediting`, `production`). Hanya tampil bagi Section Editor jurnal itu yang bukan EIC jurnal itu; EIC memakai `x-eic-submission-tabs`, sehingga halaman Copyediting bersama tidak menampilkan dua tab.
- **Jumlah tab:** kelas `App\Support\SectionEditorQueueCounts` memakai himpunan yang sama dengan daftarnya (`assignedToEditor` dan status `in_copyediting` atau `in_production`); angka nol disembunyikan.
- **Tab Production** menaut ke halaman Naskah dengan `?filter=production`; aktif saat filter itu dipilih. Opsi filter "Production" di dropdown tidak dihapus.
- **Navigasi:** tiga item Section Editor diganti satu item "Naskah" (aktif untuk `assigned.*` dan `copyediting.*`); item berparameter `production` dihilangkan.
- **Judul halaman:** halaman Naskah dan Copyediting berjudul "Naskah" (judul tab dokumen tetap).
- Rute, controller, filter, dan aksi tidak berubah. Tanpa migrasi, tanpa dependensi baru.

## Testing Decisions

- **Seam tunggal:** tes HTTP Feature (Pest), `tests/Feature/Editorial/SectionEditorSubmissionTabsTest.php`: tab tampil di halaman Naskah dan Copyediting; sidebar memuat "Naskah" tanpa "Copyediting" dan "Production", dan menyala di semua tab; jumlah tab hanya naskah milik Section Editor itu; tab Production aktif saat filternya dipilih; EIC tidak melihat deretan tab ganda. Tes EIC diperbarui: Section Editor tidak melihat tab EIC (Menunggu Keputusan, Screening).

## Out of Scope

- Menghapus opsi "Production" dari dropdown filter.
- Mengubah kriteria, urutan, atau kartu ringkasan Naskah.
- Pengguna yang memegang peran EIC dan Section Editor sekaligus melihat tab EIC saja.

## Further Notes

Tampilan belum dilihat di browser.
