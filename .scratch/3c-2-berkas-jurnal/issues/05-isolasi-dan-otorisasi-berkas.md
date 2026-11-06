# 05: Isolasi jurnal dan otorisasi untuk template dan sampul

**What to build:** Pola 3D dipertahankan: ID template milik jurnal lain menghasilkan 404 dan tidak mengubah data; hanya Admin Jurnal (dan Admin Sistem) jurnal itu yang bisa mengelola template dan sampul.

**Blocked by:** 01, 03

**Status:** resolved

- [x] Route Kelola template berada di grup `scopeBindings()` dan middleware `role:journal_admin,system_admin`.
- [x] `JournalIsolationTest` menambah kasus ubah (form), ubah, dan hapus template; setiap kasus diuji 404 untuk jurnal lain dan sukses untuk jurnal sendiri.
- [x] Tes: Author dan Admin Jurnal dari jurnal lain mendapat 403 di template dan sampul; tidak ada data berubah.

## Comments

- Tiket ditulis setelah pekerjaan selesai.
