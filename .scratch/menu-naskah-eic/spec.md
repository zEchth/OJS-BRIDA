Status: done

# Spec: Menu Naskah EIC (Screening, Menunggu Keputusan, Copyediting, Semua jadi empat tab)

Perubahan lanjutan atas navigasi EIC dari Fase 5 (screening), Fase 7 (keputusan), dan Fase 8 (copyediting). Pola yang sama dengan `.scratch/menu-naskah-admin-jurnal/spec.md`.

## Problem Statement

Sidebar EIC memuat empat item naskah terpisah: Screening, Menunggu Keputusan, Semua Naskah, dan Copyediting. Secara data, Screening dan Menunggu Keputusan hanyalah Semua Naskah yang difilter status, dengan filter dan bentuk tabel yang sama. Empat menu untuk satu domain membuat sidebar panjang dan membingungkan.

## Solution

Satu menu sidebar **Naskah** dengan empat tab: **Screening**, **Menunggu Keputusan**, **Copyediting**, dan **Semua**. Dua antrean pertama menampilkan jumlah naskahnya supaya fungsi "kotak masuk" tetap terasa. **Edisi** tetap menu sendiri karena objeknya berbeda.

## User Stories

1. Sebagai EIC, saya ingin semua daftar naskah ada di satu menu, supaya sidebar ringkas dan saya berpindah antrean lewat tab.
2. Sebagai EIC, saya ingin jumlah naskah pada tab Screening dan Menunggu Keputusan, supaya tahu ada pekerjaan tanpa membuka halamannya.
3. Sebagai EIC, saya ingin menu Naskah membuka Screening lebih dulu dan menyala di keempat tab.
4. Sebagai Section Editor, saya tidak ingin halaman Copyediting yang saya pakai bersama menampilkan tab milik EIC.

## Implementation Decisions

- **Komponen** `x-eic-submission-tabs` (props `journal`, `active`: `screening`, `decisions`, `copyediting`, `all`). Komponen hanya merender bagi EIC jurnal itu (`hasRole(Eic, $journal)`); selain itu tidak menampilkan apa pun.
- **Jumlah tab:** kelas `App\Support\EicQueueCounts` memakai himpunan yang sama dengan daftarnya (`status = submitted` dan `awaitingDecision()`); angka nol disembunyikan.
- **Navigasi:** empat item EIC diganti satu item "Naskah" (tautan ke Screening; aktif untuk `screening*`, `decisions*`, `submissions.index`, `copyediting.*`). "Edisi" tidak berubah.
- **Tampilan:** tab di paling atas semua halaman; kartu ringkasan Screening tetap, tepat di bawah tab. Judul keempat halaman "Naskah"; halaman Copyediting berjudul "Copyediting" bagi non-EIC.
- Rute, controller, filter, dan aksi tidak berubah. Tanpa migrasi, tanpa dependensi baru.

## Testing Decisions

- **Seam tunggal:** tes HTTP Feature (Pest), `tests/Feature/Editorial/EicSubmissionTabsTest.php`: tab tampil di keempat halaman; sidebar EIC memuat "Naskah" dan "Edisi" tanpa empat nama lama, dan "Naskah" aktif di keempat tab; jumlah tab sesuai isi antrean; Section Editor tidak melihat tab EIC di halaman Copyediting.

## Penyesuaian kartu ringkasan

Dikerjakan menyusul setelah menu jadi tab, karena kartu dan tab saling tumpang tindih.

- **Isi:** kartu "Copyediting" dihapus (sudah menjadi tab). Sisa 4 kartu: Terlambat, Dalam Review, Production, Edisi Terjadwal.
- **Letak:** kartu tampil di atas tab pada keempat tab (bukan hanya Screening), sama dengan tab Atur Jurnal Admin Jurnal. Komponen `x-eic-submission-tabs` merender kartu lalu tab; prop `stats` opsional dipakai halaman yang sudah menghitung kartunya (Screening) agar tidak ada query ganda, halaman lain menghitung sendiri lewat `EicScreeningStats`.
- Tes lama yang memeriksa kartu Copyediting dipindahkan ke pemeriksaan daftar di halaman Copyediting.

## Out of Scope

- Menyamakan menu Section Editor (Naskah, Copyediting, Production) dengan pola ini.
- Menggabungkan daftar menjadi satu tabel dengan filter status.
- Mengubah kriteria atau urutan tiap antrean.

## Further Notes

Tampilan belum dilihat di browser.
