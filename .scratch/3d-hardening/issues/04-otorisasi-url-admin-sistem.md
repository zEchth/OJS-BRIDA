# 04: Otorisasi berbasis URL + Admin Sistem di area Kelola

**What to build:** Hak akses ditentukan oleh jurnal di URL dan semua peran aktif pengguna di jurnal itu, tidak pernah oleh peran aktif di sesi. Contohnya, pengguna yang menjadi EIC sekaligus Reviewer di satu jurnal bisa membuka kedua area tanpa perlu mengganti peran. Admin Sistem bisa mengelola jurnal mana pun lewat area Kelola, termasuk jurnal yang belum aktif. Area editorial, reviewer, dan copy editor tetap tertutup bagi Admin Sistem.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Isolasi tenant dan otorisasi).

**Blocked by:** 01 (Fondasi tes)

**Status:** resolved

- [x] Cek peran di middleware dan Policy hanya memakai jurnal dari URL, penugasan aktif pengguna, dan peran system. Peran aktif di sesi tidak dibaca.
- [x] Peran aktif di sesi tetap menentukan sidebar dan isi dasbor.
- [x] Grup Kelola menerima `journal_admin` dan `system_admin`. Grup editorial, reviewer, dan copy editor tidak menerima `system_admin`.
- [x] Policy pertama untuk penugasan peran menggantikan cek di MemberController (milik jurnal ini dan termasuk peran yang boleh dikelola). Admin Sistem diperlakukan sama seperti Admin Jurnal di halaman Anggota.
- [x] Tes: pengguna dengan peran EIC dan Reviewer di jurnal yang sama bisa mengakses area editorial dan area reviewer, apa pun peran aktif di sesinya.
- [x] Tes: pengguna yang hanya berperan di jurnal A mendapat 403 di area staf jurnal B, meski sesinya sedang aktif di jurnal A.
- [x] Tes: penugasan `pending` dan `inactive` tidak memberi akses.
- [x] Tes: Admin Sistem mendapat 200 di semua halaman Kelola jurnal aktif dan jurnal `pending_config`, serta 403 di area editorial, reviewer, dan copy editor.
- [x] Tes: Admin Jurnal tidak bisa mengelola penugasan Admin Jurnal atau Admin Sistem lewat halaman Anggota.

## Comments

**2026-11-07 — selesai.**
- Middleware `role` sejak awal sudah memakai jurnal dari URL dan semua penugasan aktif; sesi tidak dibaca. Sekarang perilaku itu dikunci oleh tes dan didokumentasikan di docblock EnsureRole.
- Grup Kelola: `role:journal_admin,system_admin`. Grup editorial, review, dan copyediting tidak diubah, jadi Admin Sistem tetap mendapat 403 di sana.
- Policy pertama: `UserJournalRolePolicy::manage`. Policy ini mengecek bahwa peran termasuk MANAGEABLE (dipindah dari MemberController ke Policy) dan bahwa pengguna adalah Admin Jurnal di jurnal penugasan atau Admin Sistem. MemberController memanggil `Gate::authorize('manage', …)`.
- Tes: `Authorization/RoleAccessTest` (24 tes).
- Catatan UI (belum dikerjakan): Direktori Jurnal Admin Sistem belum punya tautan ke `/j/{slug}/manage`, dan sidebar di halaman Kelola masih mengikuti peran aktif Admin Sistem. Kandidat backlog.
