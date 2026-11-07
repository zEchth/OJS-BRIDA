# 00: Pemilih peran: Author lintas jurnal jadi satu pilihan

**What to build:** Di sidebar, popover profil menampilkan satu pilihan per penugasan peran. Pengguna yang berperan Author di dua jurnal melihat dua entri "Author", padahal halaman Author (Dasbor, Naskah Saya, Kirim Naskah) lintas jurnal dan memuat naskah dari semua jurnal. Peran Author di banyak jurnal digabung menjadi satu pilihan ("Author · Semua jurnal"). Peran yang halamannya terikat jurnal (Admin Jurnal, EIC, Section Editor, Copy Editor, Reviewer) tetap satu pilihan per jurnal.

**Blocked by:** None (can start immediately).

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`. Perbaikan UI di luar lingkup spec, dikerjakan sebelum 8A-02.

- [x] Author di dua jurnal atau lebih hanya melihat satu entri Author, berlabel "Semua jurnal".
- [x] Pengguna yang hanya Author (di berapa pun jurnal) tidak melihat blok "Ganti peran".
- [x] Peran terikat jurnal tetap satu entri per jurnal.
- [x] Centang peran aktif muncul di entri Author bila peran aktif apa pun adalah Author.
- [x] Tes dan Pint lulus.

## Comments

- `ActiveContext::switchable()` menyaring daftar untuk pemilih; `ActiveContext::resolve()` dan `forJournal()` tidak berubah, jadi konteks tetap otomatis mengikuti jurnal di URL `/j/{slug}`.
- Entri Author mewakili penugasan Author dengan id terkecil. Memilihnya tidak mengubah isi halaman Author karena tidak ada filter per jurnal.
- Tes: `tests/Feature/Dashboard/RoleSwitcherTest.php`.
