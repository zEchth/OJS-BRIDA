# 05: Logout otomatis untuk akun nonaktif

**What to build:** Saat Admin Sistem menonaktifkan akun yang sedang login, pemilik akun langsung keluar pada request berikutnya di halaman mana pun yang memerlukan login (dasbor, pengaturan, notifikasi, ganti peran, area jurnal). Ia lalu diarahkan ke halaman login dengan pesan bahwa akunnya dinonaktifkan. Pengguna aktif tidak merasakan perubahan apa pun.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Akun nonaktif).

**Blocked by:** 01 (Fondasi tes)

**Status:** resolved

- [x] Middleware baru (alias `active`) dipasang di semua grup route yang memakai `auth`.
- [x] Akun nonaktif di-logout, sesinya dihapus, token CSRF dibuat ulang, lalu diarahkan ke login dengan pesan yang jelas.
- [x] Login lewat cookie "ingat saya" untuk akun nonaktif juga berakhir dengan logout.
- [x] Cek `is_active` di middleware `role` diputuskan: dibiarkan sebagai pertahanan berlapis atau dihapus. Pilih salah satu, lalu tulis alasannya di komentar.
- [x] Tes: pengguna login, akunnya dinonaktifkan, lalu request berikutnya ke `/dashboard`, `/settings/profile`, `/notifications`, dan satu route area jurnal diarahkan ke login dengan status tamu.
- [x] Tes: pengguna aktif tetap mendapat 200 di route yang sama.

## Comments

- Middleware `EnsureUserIsActive` (alias `active`) dipasang tepat setelah `auth` di 6 grup: area login global, Admin Sistem, Kelola, Editorial, Reviewer, Copy Editor. Route `POST /logout` sengaja hanya memakai `auth` (akun nonaktif boleh logout sendiri).
- Pesan muncul sebagai error di kolom email halaman login: "Akun Anda telah dinonaktifkan. Hubungi Admin Sistem bila ini keliru."
- Cek `is_active` di `EnsureRole` dibiarkan sebagai pertahanan berlapis (alasan di docblock).
- Tes: `tests/Feature/Auth/InactiveAccountLogoutTest.php` (9 tes, termasuk cookie "ingat saya"). Suite penuh: 84 passed.
