# OJS BRIDA (Multi-Jurnal)

Sistem manajemen jurnal ilmiah bergaya OJS untuk beberapa jurnal dalam satu aplikasi, dibuat untuk BRIDA Kota Makassar. Satu database dipakai bersama dan data tiap jurnal dipisah lewat `journal_id`.

## Fitur

- Beranda publik, pencarian jurnal, dan halaman per jurnal di `/j/{slug}`.
- Tujuh peran: Admin Sistem, Admin Jurnal, EIC, Section Editor, Copy Editor, Reviewer, Author. Pengguna dapat memiliki beberapa peran di beberapa jurnal dan berpindah lewat pemilih peran di sidebar.
- **Admin Sistem:** direktori jurnal global (cari, filter, tindakan massal, ekspor CSV), pengelolaan pengguna dan peran.
- **Admin Jurnal:** pengaturan jurnal, seksi dan jenis naskah (termasuk penugasan Section Editor), tenggat tahap, persetujuan dan pengelolaan peran di jurnalnya.
- Dasbor per peran, notifikasi dalam aplikasi, pengaturan akun, lupa dan reset kata sandi.
- Alur editorial (kirim naskah, screening, review, keputusan, revisi, copyediting, produksi) sedang dibangun bertahap. Lihat [`docs/Progress.md`](docs/Progress.md).

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Frontend | Blade, Tailwind CSS 4, Alpine.js, Vite |
| Database | MySQL 8.4 |
| Cache, sesi, antrean | Redis |
| Penyimpanan berkas | Disk `s3` (lokal: RustFS, produksi: AWS S3) |
| Email | Lokal: Mailpit. Produksi: AWS SES |
| Lingkungan | Docker Compose |

## Menjalankan secara lokal

Prasyarat: Docker dan Docker Compose. Di Windows, jalankan proyek dari dalam filesystem WSL2 (mis. `~/ojs-multi`), bukan dari drive `C:` atau `D:`. Bind mount Windows membuat tiap halaman lambat.

```bash
git clone https://github.com/zEchth/OJS-BRIDA.git ojs-multi
cd ojs-multi

cp .env.example .env
docker compose up -d

docker compose exec app composer install
docker compose exec node npm install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan db:seed --class=DemoDataSeeder   # opsional: data demo
```

Bila `.env` baru disalin setelah container berjalan, jalankan `docker compose restart` agar nilainya terbaca.

| Layanan | Alamat |
|---|---|
| Aplikasi | http://localhost:8000 |
| Vite (dev server) | http://localhost:5173 |
| Mailpit (email lokal) | http://localhost:8025 |
| RustFS console | http://localhost:9001 |
| MySQL dari host | `localhost:3307` |

### Akun uji (hanya untuk pengembangan lokal)

Semua memakai kata sandi `password`.

| Email | Peran |
|---|---|
| `admin@ojs.test` | Admin Sistem |
| `jurnaladmin@ojs.test` | Admin Jurnal |
| `eic@ojs.test` | EIC |
| `editor@ojs.test` | Section Editor |
| `copyeditor@ojs.test` | Copy Editor |
| `reviewer@ojs.test` | Reviewer |
| `author@ojs.test` | Author |

Ganti atau hapus akun ini sebelum aplikasi dipasang di server publik.

## Perintah yang sering dipakai

```bash
docker compose up -d                                   # nyalakan semua layanan
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan optimize:clear
docker compose exec app composer dump-autoload
docker compose exec app php artisan test
docker compose logs --tail 30 node                     # cek Vite
```

## Struktur singkat

```
app/Http/Controllers/Admin/    Admin Sistem (jurnal, pengguna, peran)
app/Http/Controllers/Manage/   Admin Jurnal (pengaturan, seksi, tenggat, pengguna)
app/Services/                  RoleAssignmentService, JournalProvisioner, DashboardData
app/Support/                   ActiveContext, Navigation
resources/views/               Blade: layout, komponen, halaman
docker/                        Konfigurasi nginx dan PHP
docs/                          Progress.md, schema.sql, UI.md
```

## Dokumentasi

- [`docs/Progress.md`](docs/Progress.md): status fase, keputusan desain, masalah yang pernah muncul.
- [`docs/schema.sql`](docs/schema.sql): skema database (acuan; sumber kebenaran tetap `database/migrations`).
- [`docs/UI.md`](docs/UI.md): panduan tampilan dan komponen.

## Pemecahan masalah

- **Tampilan berantakan setelah menambah file Blade:** jalankan `docker compose restart node`, lalu hard refresh browser.
- **Console penuh error CORS dari `localhost:5173`:** pastikan `server.cors.origin` di `vite.config.js` berisi `http://localhost:8000`, lalu restart Vite.
- **Halaman lambat di Windows:** pindahkan proyek ke filesystem WSL2.