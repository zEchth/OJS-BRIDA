# PROGRESS: OJS BRIDA (Multi-Jurnal)

Terakhir diperbarui: 5 November 2026 · Skema database: v2.1 (`docs/schema.sql`)

Aturan kerja:
- Setiap perubahan migration wajib diikuti pembaruan `docs/schema.sql`.
- Setiap fase selesai wajib memperbarui file ini.
- Tampilan mengikuti `docs/UI.md`.

---

## 1. Ringkasan proyek

Sistem manajemen jurnal ilmiah (gaya OJS) untuk beberapa jurnal dalam satu aplikasi.

| Hal | Keputusan |
|---|---|
| Framework | Laravel 13, PHP 8.4, Blade, Tailwind CSS 4, Alpine.js |
| Database | MySQL 8.4 (satu database, data dipisah `journal_id`) |
| Cache / sesi / antrean | Redis (phpredis) |
| Storage berkas | Disk `s3`. Lokal: RustFS (pengganti MinIO). Produksi: AWS S3 |
| Email | Lokal: Mailpit. Produksi: AWS SES |
| Container | Docker Compose |
| URL | Publik/global: `/`, `/cari`, `/login`, `/dashboard`. Per jurnal: `/j/{slug}/...` |
| Peran (7) | Admin Sistem, Admin Jurnal, EIC, Section Editor, Copy Editor, Reviewer, Author |

Catatan lingkungan: MinIO dihapus dari Docker Hub (Sep 2026), jadi dipakai RustFS. Di Windows (Git Bash) awali perintah path absolut dengan `MSYS_NO_PATHCONV=1`.

---

## 2. Alur editorial (disepakati dari diagram)

```
Author kirim naskah
  → EIC screening ── tidak lolos → Desk Reject
  → lolos → EIC tugaskan Section Editor
  → Section Editor undang reviewer ── tolak → pilih reviewer lain
  → reviewer menelaah → kirim komentar + rekomendasi (+ komentar rahasia ke editor)
  → Section Editor evaluasi → kirim rekomendasi ke EIC
  → Keputusan EIC:
       Reject            → Author terima penolakan
       Revision Required → Author lihat keputusan, unggah revisi (Submission ID sama)
                           → Section Editor periksa revisi
                                perlu review ulang → ronde baru
                                tidak              → rekomendasi terbaru ke EIC
       Accept            → Copyediting → Production → Scheduled → Published
```

Tambahan yang belum ada di diagram dan akan diimplementasikan: author menarik naskah (`withdrawn`), Admin Jurnal memperpanjang tenggat atau mengganti editor, gerbang "semua reviewer selesai atau lewat tenggat", EIC dapat menolak setelah revisi.

---

## 3. Status fase

| Fase | Isi | Status |
|---|---|---|
| 1 | Fondasi: Docker, Laravel 13, migration awal, peran, middleware `journal` dan `role`, route kerangka | ✅ Selesai |
| 2A | Migration lengkap, tema Tailwind, komponen Blade, login/register/logout, halaman pencarian publik | ✅ Kode dikirim, menunggu uji pengguna |
| 2A+ | Beranda publik, layout auth (tanpa header/footer + tombol X), navbar sticky, font diperkecil, logo dari file | 🔄 Sedang dikirim |
| 2B-1 | Layout dasbor (sidebar), pemilih jurnal/peran aktif, dasbor 7 peran, data demo (`DemoDataSeeder`), enum `SubmissionStatus` | ✅ Selesai |
| 2B-2 | Halaman Pengaturan (profil, kata sandi, daftar peran + pendaftaran peran), halaman Notifikasi, lupa/reset password, terjemahan validasi Indonesia | ✅ Selesai |
| 3A | Admin Sistem: Direktori Jurnal (cari, filter, massal, ekspor CSV, tambah/ubah, staf), Pengguna (tambah/ubah, aktif/nonaktif, peran, persetujuan), ringkasan Peran | ✅ Selesai |
| 3B | Admin Jurnal: pengaturan jurnal, seksi dan jenis naskah (+ section editor), tenggat tahap, pengguna dan persetujuan peran di jurnalnya | 🔄 Kode dikirim, menunggu uji |
| 3C | Halaman jurnal (Quick Menu), checklist persyaratan, template manuskrip, sampul jurnal (unggah berkas S3) | ⏳ |
| 4 | Author: wizard Kirim Naskah 6 langkah, unggah berkas ke S3, co-author, Naskah Saya | ⏳ |
| 5 | EIC: screening, desk reject, penugasan Section Editor | ⏳ |
| 6 | Section Editor mengundang reviewer. Reviewer menerima/menolak dan mengirim review | ⏳ |
| 7 | Rekomendasi editor, keputusan EIC, revisi, pemeriksaan revisi, ronde ulang | ⏳ |
| 8 | Copyediting, production (galley), edisi, halaman jurnal publik, pencarian artikel dan penulis, tombol Unduh PDF dan Kutip | ⏳ |
| 9 | Scheduler tenggat, pengingat, perpanjangan, notifikasi in-app dan email | ⏳ |
| 10 | Deploy AWS: S3, EC2/ECS, RDS, ElastiCache, SES, HTTPS, backup | ⏳ |

---

## 4. Sudah dikerjakan

### Fase 1
- Docker Compose: `app` (PHP-FPM 8.4), `nginx`, `mysql`, `redis`, `queue`, `scheduler`, `node` (Vite), `mailpit`, `rustfs`, `createbucket`.
- Laravel 13 dibuat lewat container Composer.
- Migration: `users`, `roles`, `journals`, `user_journal_roles`.
- `RoleSlug` enum, model `Role`, `Journal`, `UserJournalRole`, `User` (method `hasRole`, `hasAnyRole`, `activeAssignments`).
- Middleware `SetCurrentJournal` (alias `journal`) dan `EnsureRole` (alias `role`).
- Seeder peran dan akun uji.

### Fase 2A
- Seluruh migration sisa (sections, submissions, review, files, copyediting, tenggat, notifikasi, produksi, edisi).
- Tabel baru dari UI: `journal_pages`, `journal_templates`, `journal_submission_requirements`.
- Tema warna dan font Inter (dibundel npm), komponen: `logo`, `icon`, `button`, `input`, `alert`, `badge`, `empty-state`.
- Auth: login (rate limit 5 percobaan/menit), register, logout.
- Halaman pencarian jurnal (artikel dan penulis menunggu Fase 8).
- Seeder: 4 jurnal, tenggat default, checklist persyaratan, pengguna uji tiap peran.

### Fase 2A+ (pesan ini)
- Beranda `/` mengikuti desain: hero, Jurnal Unggulan, Semua Jurnal, Artikel Terbaru.
- Pencarian dipindah ke `/cari`.
- Layout auth tanpa header/footer, tombol X ke beranda.
- Navbar sticky, skala font diperkecil.
- Logo dibaca dari `public/images/logo.svg` atau `.png`, fallback placeholder.
- Kolom baru `journals.is_featured`. Skema menjadi v2.1.
- Seeder contoh artikel terbit untuk menguji tampilan beranda.

### Fase 2B-1
- Layout dasbor `layouts.app`: sidebar navy, menu per peran (`App\Support\Navigation`), menu belum jadi tampil "segera" dan menyala otomatis saat route-nya ada.
- Peran dan jurnal aktif disimpan di sesi (`App\Support\ActiveContext`), diganti lewat kartu pengguna di sidebar (`ContextController`). Middleware `context` membagikan data ke view.
- Dasbor 7 peran + angka dan tabel dari `App\Services\DashboardData`. Reviewer tidak melihat nama penulis (double-blind).
- Komponen: `panel`, `stat-card`, `stat-grid`, `status-badge`, `due-badge`. Enum `SubmissionStatus` (label, warna, transisi).
- `DemoDataSeeder`: 12 naskah contoh, review, copyediting, permintaan peran pending, notifikasi. Jalankan: `php artisan db:seed --class=DemoDataSeeder`.
- Tombol keluar ikon di sebelah kartu pengguna.
- Favicon lewat `<x-favicon />`.

### Fase 2B-2
- Pengaturan: Profil (nama, afiliasi, negara, ORCID, minat riset, bio), Kata sandi, Peran dan jurnal (daftar peran sendiri).
- Aturan pendaftaran peran sendiri: hanya Author dan Reviewer. Author langsung aktif bila `journals.allow_author_self_register` = true, selain itu pending. Reviewer selalu pending. Peran lain hanya ditetapkan admin.
- Halaman Notifikasi (daftar, tandai dibaca satu/semua, badge jumlah belum dibaca di sidebar).
- Lupa dan reset password lewat email (Mailpit di lokal), email berbahasa Indonesia.
- Terjemahan Indonesia: validasi, auth, passwords, pagination.
- Belum ada: unggah foto profil (menunggu pola unggah S3 di Fase 4), ubah email, persetujuan peran oleh Admin Jurnal (Fase 3).

### Fase 3A (Admin Sistem)
- Direktori Jurnal Global `/admin/journals`: kartu ringkasan, pencarian (nama, singkatan, ISSN, penerbit, nama EIC/Journal Manager), filter (status, akreditasi, unggulan, tanpa EIC, tanpa Journal Manager), tindakan massal (aktifkan/arsipkan), ekspor CSV (aman dari formula injection), paginasi.
- Tambah dan ubah jurnal (`JournalRequest`), ubah status. Jurnal baru otomatis diberi bawaan lewat `JournalProvisioner`: 10 tenggat tahap, 5 butir persyaratan, 3 jenis naskah, 1 seksi, 7 halaman Quick Menu (nonaktif sampai diisi di 3C).
- Panel Staf pada halaman ubah jurnal: tambah/hapus/aktifkan peran berdasarkan email pengguna.
- Pengguna `/admin/users`: cari, filter (peran, jurnal, status, permintaan pending), tambah (email berisi tautan membuat password, bukan password dikirim), ubah, aktif/nonaktif, kirim ulang tautan password.
- Peran per pengguna: tambah, setujui/tolak permintaan pending, aktif/nonaktif, hapus. Semua lewat `RoleAssignmentService` dengan penjaga: minimal satu Admin Sistem aktif, tidak boleh menonaktifkan akun sendiri atau mencabut peran Admin Sistem sendiri.
- Notifikasi otomatis ke pengguna: `role_assigned`, `role_approved`, `role_rejected`.
- Halaman Peran `/admin/roles`: ringkasan 7 peran dan jumlah penugasan.
- Catatan teknis: logika bawaan jurnal baru ada di `JournalProvisioner` dan masih duplikat dengan `DatabaseSeeder` (seeder belum direfaktor).

### Fase 3B (Admin Jurnal)
- Semua halaman di `/j/{slug}/manage/...`, hanya untuk peran Admin Jurnal pada jurnal itu. Middleware `journal:any` mengizinkan jurnal yang belum aktif (pending config) agar bisa dikonfigurasi sebelum diaktifkan Admin Sistem. Halaman publik tetap hanya untuk jurnal aktif (`journal`).
- Pengaturan Jurnal: identitas, konten, kontak, kebijakan akses, jenis review, pendaftaran Author mandiri. Alamat (slug), status, dan jurnal unggulan tetap hanya di Admin Sistem (`JournalSettingsRequest` mewarisi `JournalRequest`).
- Seksi dan Jenis Naskah: tambah, ubah, aktif/nonaktif, hapus (ditolak bila sudah dipakai naskah). Section Editor per seksi (tabel `section_editors`), kandidat hanya pengguna ber-peran Section Editor aktif di jurnal itu.
- Tenggat Tahap: 10 tahap, durasi, pengingat sebelum tenggat, ulang pengingat terlambat, batas perpanjangan, aktif/nonaktif. Perubahan berlaku untuk tahap yang dimulai sesudah disimpan.
- Pengguna dan Peran jurnal: daftar anggota (pending paling atas), setujui/tolak, tambah lewat email, aktif/nonaktif, hapus. Admin Jurnal hanya boleh mengelola EIC, Section Editor, Copy Editor, Reviewer, Author. Peran Admin Jurnal dan Admin Sistem hanya ditetapkan Admin Sistem. Memakai `RoleAssignmentService` yang sama dengan 3A.
- Konteks peran mengikuti jurnal di URL (`ActiveContext::forJournal`), sehingga sidebar dan header tidak salah jurnal bila pengguna membuka URL jurnal lain.
- Navigasi mendukung route berparameter jurnal dan beberapa pola penanda aktif.
- Model baru: `Section`, `ManuscriptType`.

### Perbaikan setelah uji pengguna
- Tombol X dipindah ke dalam kartu login/register (komponen baru `auth-card`).
- Bug ukuran ikon: kelas `h-4 w-4` yang dikirim ke `<x-icon>` kalah oleh bawaan `h-5 w-5`. Diperbaiki, kelas dari pemanggil sekarang menggantikan bawaan.
- Tata letak beranda: penyebab ditemukan (CSS Tailwind tidak dibuat untuk file Blade baru di Docker Windows). Selesai dengan `docker compose restart node`.

---

## 5. Keputusan desain yang perlu diingat

1. Author dan Admin Sistem memakai URL global. Peran editorial memakai `/j/{slug}/...`.
2. `status` = tahap besar naskah, `current_stage` = tahap kecil untuk tenggat.
3. Tenggat per jurnal di `journal_stage_deadlines` (10 tahap). Seeder mengisi nilai bawaan.
4. Berkas review tidak punya URL publik. Unduh lewat controller setelah dicek policy. Penanda double-blind: `submission_files.visible_to_reviewer`.
5. `reviews.comments_to_editor` tidak boleh pernah dikirim ke tampilan author.
6. Submission ID tampil sebagai `BR-{id}` (accessor model, tanpa kolom).
7. Menu Kategori (Admin Sistem) ditunda. Tabel kategori dibuat bila Anda menginginkannya.
8. Jangan buat folder `Controllers/Public` (nama bermasalah di PHP). Pakai `Controllers/Site`.

---

## 6. Akun uji (password: `password`)

| Email | Peran | Lingkup |
|---|---|---|
| `admin@ojs.test` | Admin Sistem | Global |
| `jurnaladmin@ojs.test` | Admin Jurnal | Jurnal Riset Teknologi Daerah |
| `eic@ojs.test` | EIC | idem |
| `editor@ojs.test` | Section Editor | idem |
| `copyeditor@ojs.test` | Copy Editor | idem |
| `reviewer@ojs.test` | Reviewer | idem |
| `author@ojs.test` | Author (Rina Maharani) | idem |
| `calon.reviewer@ojs.test` | Belum punya peran aktif (Reviewer pending) | dibuat oleh `DemoDataSeeder` |

---

## 7. Perintah harian

```bash
export MSYS_NO_PATHCONV=1                      # Git Bash (Windows)
docker compose up -d                           # nyalakan semua layanan
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan optimize:clear
docker compose exec app composer dump-autoload
docker compose logs --tail 30 node             # cek Vite
docker compose exec app php artisan tinker
```

URL lokal: aplikasi `localhost:8000`, Mailpit `localhost:8025`, RustFS console `localhost:9001`.

---

## 8. Masalah yang pernah muncul

| Gejala | Penyebab | Solusi |
|---|---|---|
| `pull access denied for minio/minio` | MinIO dihapus dari Docker Hub | Pakai RustFS |
| Path jadi `C:/Program Files/Git/...` | Git Bash mengubah path | `MSYS_NO_PATHCONV=1` |
| `composer.json is not writable`, `tempnam()` | File dimiliki root | `chown -R app:app` atau jalankan PHP sebagai root saat dev |
| Tampilan berantakan: tanpa padding/gap, sampul melebar, grid 1 kolom, `line-clamp` tidak jalan | Vite di Docker (drive Windows) tidak mendeteksi file Blade baru, sehingga Tailwind tidak membuat CSS untuk kelas baru | `docker compose restart node` lalu hard refresh. Lakukan setiap selesai menambah file Blade baru |
|“Halaman lambat ±5 detik per request | Proyek di drive Windows (bind mount Docker lambat) | Pindahkan proyek ke filesystem WSL2”. Itu juga mencatat bahwa proyek sekarang berada di ~/ojs-multi. |

---

## 9. Backlog / pertanyaan terbuka

- Desain: halaman beranda jurnal (`/j/{slug}`) sudah ada referensinya, belum dibangun (Fase 8).
- Desain dasbor 7 peran dirancang oleh asisten mengikuti pola UI (lihat `docs/UI.md`). Perlu ditinjau pengguna di Fase 2B.
- Menu Kategori: perlu atau tidak?
- Halaman statis (Tentang, Legalitas, Akreditasi): konten dari mana? Sementara tautan `#`.
- Logo asli: letakkan di `public/images/logo.svg`.
- Pembayaran/APC: tidak ada di lingkup saat ini.
- Kirim notifikasi ke Admin Jurnal saat ada permintaan peran baru (saat ini hanya muncul sebagai angka di dasbor).
- Refaktor `DatabaseSeeder` agar memakai `JournalProvisioner` (logika bawaan jurnal masih duplikat).