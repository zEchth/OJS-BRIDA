# 01: Fondasi tes — Pest + MySQL `ojs_testing` + factory

**What to build:** Pengembang bisa menjalankan seluruh tes dengan satu perintah di dalam container. Tes berjalan di database MySQL terpisah (`ojs_testing`), sehingga data pengembangan tidak tersentuh. Tersedia factory dan setup peran agar tes berikutnya ringkas. Satu tes awal membuktikan alurnya jalan: pengguna dengan peran aktif bisa login lalu membuka dasbor.

Lihat spec: `.scratch/3d-hardening/spec.md` (Testing Decisions).

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Pest terpasang sebagai dev dependency di atas PHPUnit yang sudah ada. ExampleTest bawaan diganti atau dihapus.
- [x] Konfigurasi tes memakai MySQL `ojs_testing`, bukan SQLite `:memory:`.
- [x] Database `ojs_testing` dibuat otomatis lewat skrip inisialisasi container MySQL, atau langkah pembuatannya terdokumentasi.
- [x] Tes memakai RefreshDatabase dan peran (7 RoleSlug) tersedia di setiap tes.
- [x] Factory tersedia untuk Journal, User, UserJournalRole, Section, dan ManuscriptType, termasuk state yang berguna: jurnal aktif/pending/archived, penugasan active/pending/inactive, user nonaktif.
- [x] Ada helper tes yang ringkas untuk membuat pengguna dengan peran tertentu di jurnal tertentu.
- [x] Tes awal: pengguna Author aktif login, membuka `/dashboard`, dan mendapat 200. Pengguna yang belum login diarahkan ke login.
- [x] Seluruh tes lulus di container `app`.

## Comments

**2026-11-07 — selesai.**
- Pest 4.7 dan pest-plugin-laravel 4.1 (dev) dipasang di atas PHPUnit 12.
- `phpunit.xml` diarahkan ke MySQL `ojs_testing`.
- Skrip init MySQL di-mount ke `docker-entrypoint-initdb.d`. Skrip ini hanya berjalan pada volume baru, jadi untuk volume lama database dibuat manual satu kali.
- `Tests\TestCase` men-seed RoleSeeder. `tests/Pest.php` memasang RefreshDatabase untuk Feature, serta helper `userWithRole()` dan `grantRole()`.
- Factory baru: Journal (pending/archived/closedAuthorRegistration), UserJournalRole (role/pending/inactive), Section, ManuscriptType. UserFactory mendapat state `inactive()`. Trait HasFactory ditambahkan ke empat model.
- 5 tes lulus. Database `ojs` (dev) tidak tersentuh.
