# 07: Kartu dasbor "Terlambat" untuk semua tahap

**What to build:** Kartu "Terlambat" dasbor EIC dan daftarnya mencakup semua tahap berbatas waktu (screening, review, evaluasi, keputusan, revisi, pemeriksaan revisi, copyediting, production) dengan aturan terlambat `due_at < sekarang`. SE mendapat kartu serupa untuk naskah yang ia tangani. Angka kartu sama persis dengan daftar yang dituju tautannya.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Kartu EIC menghitung naskah terlambat di semua tahap berbatas waktu, dan daftar yang dituju berisi himpunan yang sama persis
- [x] SE melihat kartu dan daftar hanya untuk naskahnya
- [x] Naskah berstatus akhir dan jurnal lain tidak dihitung
- [x] Tampilan mengikuti `docs/UI.md`
- [x] Tes Feature Pest hijau; Pint dijalankan

## Comments

- Kartu EIC di halaman Screening kini bernama "Terlambat" (dulu "Screening Terlambat") dan menghitung semua naskah berjalan dengan `due_at < sekarang` (`Submission::overdue()`), lintas tahap. Tautannya ke **Semua Naskah** dengan filter baru `terlambat` (toggle + chip, diurutkan tenggat terdekat) yang memakai scope yang sama sehingga angka kartu = isi daftar. Filter `terlambat` di halaman Screening dan Menunggu Keputusan tetap ada.
- Kartu "Terlambat" Section Editor sudah memakai `overdue()` lintas tahap atas naskahnya (dari Fase 7/8); tiket ini menambah tes yang mengunci cakupannya.
- Perpanjangan tenggat review (tiket 04) kini menggeser tenggat tahap naskah ke tenggat reviewer terdekat yang masih berjalan, supaya naskah tidak tetap "Terlambat" setelah diperpanjang.
