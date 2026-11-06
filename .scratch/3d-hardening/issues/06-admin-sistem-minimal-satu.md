# 06: Aturan minimal satu Admin Sistem yang aman dari race condition

**What to build:** Sistem selalu menyisakan minimal satu Admin Sistem aktif, termasuk saat dua admin mencabut peran secara bersamaan. Admin Sistem juga tidak bisa mencabut atau menonaktifkan peran Admin Sistem miliknya sendiri. Persetujuan dan penolakan permintaan peran tetap berfungsi dan menghasilkan notifikasi in-app.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Admin Sistem minimal satu).

**Blocked by:** 01 (Fondasi tes)

**Status:** resolved

- [x] Operasi yang bisa mengurangi jumlah Admin Sistem aktif (nonaktifkan penugasan, hapus penugasan, nonaktifkan akun) berjalan di dalam transaksi database, dan baris penugasan Admin Sistem aktif dikunci sebelum dihitung.
- [x] Pesan error tetap disampaikan lewat DomainException dan tampil di UI seperti sekarang.
- [x] Tes: menonaktifkan peran, menghapus peran, atau menonaktifkan akun Admin Sistem terakhir yang aktif ditolak, dan database tidak berubah.
- [x] Tes: jika ada dua Admin Sistem aktif, admin A bisa mencabut admin B. Setelah itu, admin A tidak bisa dicabut.
- [x] Tes: Admin Sistem tidak bisa mencabut atau menonaktifkan peran Admin Sistem miliknya sendiri.
- [x] Tes: Admin Jurnal menyetujui permintaan Reviewer `pending` sehingga statusnya menjadi `active` dan notifikasi `role_approved` tercipta. Menolak permintaan akan menghapus baris tersebut dan membuat notifikasi `role_rejected`.
- [x] Tes: pendaftaran mandiri Author langsung aktif jika jurnal mengizinkan, dan `pending` jika tidak. Pendaftaran Reviewer selalu `pending`.

## Comments

- `RoleAssignmentService`: `setActive(false)`, `remove`, dan method baru `updateAccount` (pengganti `deactivationBlocker`, dipanggil dari `Admin\UserController::update`) berjalan di dalam `DB::transaction`. Penugasan Admin Sistem aktif milik akun aktif dikunci `lockForUpdate` (urut `id`) sebelum dihitung. Target penugasan sengaja tidak dikunci terpisah supaya urutan kunci selalu sama dan tidak terjadi deadlock.
- Temuan: secara berurutan lewat HTTP, aturan "Admin Sistem terakhir" tidak bisa tercapai, karena aktornya sendiri selalu Admin Sistem aktif (minimal ada dua). Aturan ini hanya terpicu saat race, yaitu ketika request B yang sudah lolos middleware tiba setelah peran B dicabut. Tesnya mensimulasikan kondisi itu langsung di service. Perilaku kunci di bawah concurrency sungguhan tidak diuji otomatis.
- Tes: `tests/Feature/Admin/SystemAdminMinimumTest.php` (11) dan `tests/Feature/Roles/RoleRequestTest.php` (6). Suite penuh: 101 passed.
