# PROGRESS: OJS BRIDA (Multi-Jurnal)

Terakhir diperbarui: 17 November 2026 · Skema database: v3.12 (`docs/schema.sql`)

Aturan kerja:
- Setiap perubahan migration wajib diikuti pembaruan `docs/schema.sql`.
- Setiap fase selesai wajib memperbarui file ini.
- Setiap perubahan perilaku disertai tes Pest (`php artisan test --compact`).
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
| 2A+ | Beranda publik, layout auth (tanpa header/footer + tombol X), navbar sticky, font diperkecil, logo dari file | ✅ Selesai |
| 2B-1 | Layout dasbor (sidebar), pemilih jurnal/peran aktif, dasbor 7 peran, data demo (`DemoDataSeeder`), enum `SubmissionStatus` | ✅ Selesai |
| 2B-2 | Halaman Pengaturan (profil, kata sandi, daftar peran + pendaftaran peran), halaman Notifikasi, lupa/reset password, terjemahan validasi Indonesia | ✅ Selesai |
| 3A | Admin Sistem: Direktori Jurnal (cari, filter, massal, ekspor CSV, tambah/ubah, staf), Pengguna (tambah/ubah, aktif/nonaktif, peran, persetujuan), ringkasan Peran | ✅ Selesai |
| 3B | Admin Jurnal: pengaturan jurnal, seksi dan jenis naskah (+ section editor), tenggat tahap, pengguna dan persetujuan peran di jurnalnya | ✅ Selesai |
| 3C-1 | Migrasi timestamp (skema v2.3), Halaman Jurnal (Quick Menu, konten Markdown), checklist persyaratan pengiriman, tampilan publik halaman jurnal | ✅ Selesai |
| 3D | Hardening sebelum 3C-2: fondasi tes Pest, skema v3.0, isolasi data antarjurnal (scoped bindings), otorisasi dari URL dan Policy, logout akun nonaktif, aturan Admin Sistem terakhir yang aman dari race condition, tolak arsip jurnal dengan naskah berjalan, aturan withdraw | ✅ Selesai |
| 3C-2 | Template manuskrip dan sampul jurnal (unggah berkas ke S3/RustFS, unduh lewat controller) | ✅ Selesai |
| 4 | Author: wizard Kirim Naskah 6 langkah, unggah berkas ke S3, co-author, Naskah Saya, hapus draft, tarik naskah | ✅ Selesai |
| 5 | EIC: screening, desk reject, penugasan Section Editor | ✅ Selesai |
| 6 | Section Editor mengundang reviewer. Reviewer menerima/menolak, mengirim dan mengedit review (riwayat versi, lampiran). EIC dan SE membaca review | ✅ Selesai |
| 7 | SE mengirim rekomendasi. EIC memutuskan (terima, tolak, revisi minor/major) dan meneruskan komentar reviewer ke author. Author mengunggah dan mengirim revisi. SE memeriksa revisi: review ulang (ronde baru, reviewer lama diundang otomatis) atau rekomendasi baru ke EIC | ✅ Selesai |
| 8 | Copyediting, production (galley), edisi, Crossref/DOI, halaman jurnal publik (beranda, arsip, artikel), Unduh PDF, Kutip, pencarian artikel dan penulis, metadata mesin pencari ilmiah, penghentian naskah | ✅ Selesai |
| 8.5 | Halaman jurnal dinamis: editor teks kaya (Tiptap) dengan sanitasi HTML, halaman About, Editorial Team terstruktur, Announcements, alur publikasi yang bisa diatur admin | ✅ Selesai (belum dilihat di browser) |
| 8.6 | Halaman portal: Tentang, Legalitas, Akreditasi (diisi Admin Sistem dengan editor teks kaya; Akreditasi memuat daftar jurnal berakreditasi otomatis) | ✅ Selesai (belum dilihat di browser) |
| 9 | Scheduler tenggat, pengingat, perpanjangan, pergantian Section Editor, penerbitan otomatis edisi, notifikasi in-app dan email | ✅ Selesai (belum dilihat di browser) |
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
- Panel samping Staf jurnal di daftar jurnal (ikon staf di kolom Aksi): tambah/hapus/aktifkan peran berdasarkan email pengguna. Sebelumnya di halaman ubah jurnal; lihat bagian "Penyesuaian UI Admin Sistem dan Pengaturan".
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
- Konteks peran mengikuti halaman yang dibuka (`ActiveContext::forPage`): jurnal di URL dan peran yang diminta route (`role:`), serta Author untuk halaman `submissions.*` dan `wizard.*`. Peran aktif dipertahankan bila boleh membuka halaman itu, sehingga sidebar dan header tidak salah peran atau jurnal saat membuka notifikasi atau URL lain.
- Navigasi mendukung route berparameter jurnal dan beberapa pola penanda aktif.
- Model baru: `Section`, `ManuscriptType`.

### Penyesuaian skema v2.3 (timestamp)
- (Sejak 3D, kolom ini ditulis langsung di migration aslinya; file `2026_11_06_000010_add_timestamps_to_tables` sudah dihapus.)
- `created_at` dan `updated_at` ditambahkan ke 13 tabel yang belum punya keduanya (roles, user_journal_roles, sections, manuscript_types, section_editors, submission_authors, review_rounds, reviews, editorial_decisions, submission_files, copyediting, article_metadata, issue_articles), dan `updated_at` ke 5 tabel yang baru punya `created_at` (editor_recommendations, submission_revisions, production_files, issues, notifications).
- Kolom diisi oleh database (`DEFAULT CURRENT_TIMESTAMP`, `updated_at` juga `ON UPDATE CURRENT_TIMESTAMP`), sehingga insert/update lewat Eloquent maupun `DB::table()` sama-sama terisi tanpa mengubah kode. Data lama diisi dari kolom waktu yang sudah ada (mis. `assigned_at`, `invited_at`).
- Sengaja tanpa `updated_at`: `submission_logs`, `deadline_extensions`, `reminder_logs` (catatan tambah-saja yang tidak pernah diubah).

### Fase 3C-1 (Halaman Jurnal dan persyaratan)
- Menu Admin Jurnal "Halaman Jurnal" aktif, berisi tab Halaman, Persyaratan Pengiriman, Template Manuskrip, Sampul (dua tab terakhir "segera" sampai 3C-2).
- Halaman jurnal (Author Guidelines, Focus & Scope, Editorial Board, dst.): konten Markdown, urutan, aktif/nonaktif. Halaman tidak boleh diaktifkan bila kosong. Tombol "Buat halaman standar" melengkapi 7 halaman Quick Menu yang belum ada (jurnal dari seeder belum punya). Halaman kustom bisa ditambah.
- Markdown dirender aman (`html_input: strip`, `allow_unsafe_links: false`), tampil di `/j/{slug}/p/{halaman}` hanya bila jurnal dan halamannya aktif.
- Halaman publik jurnal `/j/{slug}` kini menampilkan deskripsi, fokus dan ruang lingkup, dan Quick Menu dari halaman aktif (tampilan penuh di Fase 8).
- Checklist Persyaratan Pengiriman: tambah, ubah, urutkan (naik/turun), wajib/opsional, aktif/nonaktif, hapus. Dipakai wizard Kirim Naskah di Fase 4.
- Model baru: `JournalPage`, `SubmissionRequirement`. `JournalProvisioner` kini punya `ensurePages()` yang hanya menambah halaman yang belum ada.

### Fase 3D (Hardening)
- **Tes:** Pest 4 di MySQL `ojs_testing` (dibuat otomatis oleh `docker/mysql/init`). `RefreshDatabase` dan `RoleSeeder` jalan di setiap Feature test. Helper `userWithRole()`, `grantRole()`, `insertSubmission()` di `tests/Pest.php`. Factory: `Journal`, `UserJournalRole`, `Section`, `ManuscriptType`, `User` (state `inactive`). 124 tes.
- **Laravel Boost** terpasang (pedoman di `CLAUDE.md`, skill agent). `pint.json` mempertahankan perataan `=>` dan `=`.
- **Skema v3.0** (migration asli diubah, tanpa migration tambalan):
  - timestamp v2.3 dilebur ke migration aslinya;
  - tabel `notifications` menjadi `user_notifications` (bebas bentrok dengan notifikasi bawaan Laravel);
  - FK komposit `submissions(section_id, journal_id)` dan `(manuscript_type_id, journal_id)`, sehingga seksi/jenis naskah jurnal lain ditolak database;
  - `submissions.requirements_snapshot` (JSON) untuk checklist yang disetujui author;
  - `submission_logs.meta` (JSON);
  - komentar di `reviews`: undangan ulang reviewer mengaktifkan kembali baris yang ada (Fase 6).
- **Isolasi jurnal:** grup `j/{journal:slug}` memakai `scopeBindings()`. Method `own()` di controller Kelola dihapus. ID milik jurnal lain menghasilkan 404. Route editor seksi menjadi `sections/{section}/editors/{editor}`.
- **Otorisasi:** area Kelola terbuka untuk Admin Sistem (`journal:any` + `role:journal_admin,system_admin`), termasuk jurnal `pending_config`. Policy pertama `UserJournalRolePolicy` menggantikan cek manual di `MemberController`.
- **Akun nonaktif:** middleware `active` (`EnsureUserIsActive`) dipasang setelah `auth` di semua grup. Akun yang dinonaktifkan langsung keluar di request berikutnya, termasuk lewat cookie "ingat saya".
- **Admin Sistem terakhir:** `RoleAssignmentService` membungkus nonaktifkan peran, hapus peran, dan nonaktifkan akun (`updateAccount`, pengganti `deactivationBlocker`) dalam transaksi dengan `lockForUpdate`.
- **Arsip jurnal:** `Journal::archiveBlocker()` menolak pengarsipan bila ada naskah berjalan. Dipakai di ubah status, form edit, dan aksi massal (yang lolos tetap diarsipkan, yang ditolak dilaporkan).
- **`SubmissionStatus`:** `Withdrawn` diizinkan dari `awaiting_decision` dan `revision_submitted`. `active()` dan `pipeline()` diturunkan dari case enum.

### Fase 3C-2 (Template manuskrip dan sampul)
Pola unggah/unduh berkas S3 untuk fase berikutnya. Spec: `.scratch/3c-2-berkas-jurnal/spec.md`.
- **Template** (`JournalTemplate`, `Manage\TemplateController`): banyak per jurnal; label, bahasa (id/en), jenis naskah (opsional, harus milik jurnal yang sama), aktif/nonaktif. Format DOCX/DOC/ODT/RTF/PDF, maks 10 MB, divalidasi lewat `mimes` (isi berkas). Ganti berkas atau hapus template ikut menghapus objek lama di S3.
- **Sampul** (`Manage\CoverController`): satu per jurnal, JPG/PNG/WEBP, maks 2 MB, min 300×400 px, tanpa crop di server (tampilan memakai `object-cover`). Hapus sampul kembali ke gradien bawaan. `<x-journal-cover>` memakai `Journal::coverUrl()`.
- **Penyajian publik** (`Site\FileController`): `/j/{slug}/sampul` (stream dari S3, `Cache-Control: public` + ETag, URL membawa `?v=updated_at`) dan `/j/{slug}/template/{template}` (hanya template aktif, jurnal aktif). Bucket tetap privat. Beranda jurnal menampilkan daftar template aktif. Staf mengunduh semua template lewat `manage/templates/{template}/download`.
- **Path S3:** `journals/{id}/templates/{uuid}.{ext}`, `journals/{id}/cover/{uuid}.{ext}`; nama asli di `file_name`. Fase 4 melanjutkan dengan `journals/{id}/submissions/...`.
- Komponen baru `<x-file-field>`. Factory baru `JournalTemplateFactory`. Tes memakai `Storage::fake('s3')`. 161 tes.
- `.env.example`: komentar dan endpoint dibetulkan ke RustFS.

### Fase 4 (Author: Kirim Naskah dan Naskah Saya)
Spec dan 10 tiket: `.scratch/fase-4-kirim-naskah/`. 400 tes.
- **Skema v3.1:** `submissions.keywords` (JSON, array string). Database dev lama perlu `migrate:fresh --seed`.
- **Model dan Policy:** `Submission` (aksesor `display_id` = `BR-{id}`, `display_title`, `resumeRoute()`, `ensureSubmitterContributor()`), `SubmissionAuthor`, `SubmissionFile`, `SubmissionLog` + factory. `SubmissionPolicy` (hanya pemilik): `view`, `downloadFile`, `update` (draft), `delete` (draft), `withdraw` (bukan draft dan `canTransitionTo(Withdrawn)`).
- **Wizard** (URL global `/submissions/...`, nama route `wizard.*`):
  - Langkah 0 Pilih Jurnal: jurnal aktif + peran Author aktif (`Journal::openToAuthor`), seksi dan jenis naskah aktif. Draft dibuat saat Save and Continue pertama, `title` kosong. **Jurnal terkunci** sejak draft dibuat.
  - Langkah 1 Persyaratan: checklist, template yang cocok, `requirements_snapshot` berisi **butir yang dicentang** + `requirements_agreed_at`.
  - Langkah 2 Upload: satu naskah utama (DOCX/DOC/ODT/RTF/PDF, 20 MB, diganti di tempat) + hingga 10 berkas pendukung (daftar putih ekstensi, 50 MB, satu per permintaan). Path S3 `journals/{journal}/submissions/{submission}/{uuid}.{ext}`; unduh lewat controller (`submissions.files.download`) dengan Policy dan scoped binding.
  - Langkah 3 Metadata: judul wajib, abstrak (3000), kata kunci (isian teks → array, maks 8), komentar editor; panel Penulis (pengirim penulis pertama dari profil, co-author tanpa undangan dan tanpa akses, tepat satu korespondensi, email unik per naskah, tautan akun menurut email).
  - Langkah 4 Konfirmasi dan 5 Selanjutnya: `SubmissionSubmitter` memeriksa penghalang di server lalu mengirim dalam satu transaksi (baris terkunci): `Submitted`, tahap `screening`, `due_at`, satu `submission_logs`.
- **Naskah Saya** (`submissions.index/show`): daftar + filter status + paginasi; detail hanya baca; riwayat author lewat daftar putih aksi; tombol Lanjutkan draft.
- **Hapus draft** (baris + objek S3) dan **tarik naskah** (`SubmissionWithdrawer`; alasan opsional; kosongkan `current_stage` dan `due_at`).
- Komponen baru: `<x-wizard-stepper>`, `<x-file-field>` (3C-2). Menu sidebar Author "Kirim Naskah" dan "Naskah Saya" aktif.

### Fase 5 (EIC: Screening, Desk Reject, Penugasan Section Editor)
Spec dan 7 tiket: `.scratch/fase-5-eic-screening/`. 515 tes. Skema v3.2 (hanya komentar tipe notifikasi; tanpa migration baru).
- **Halaman EIC** di `/j/{slug}/editorial/...` (grup `role:eic`, scoped binding):
  - **Screening** (`journal.editorial.screening`): antrean naskah `submitted` jurnal itu, urut tenggat terdekat (NULL terakhir), tanda terlambat, pencarian judul/ID (`BR-12`), filter seksi dan "hanya terlambat", paginasi 10.
  - **Detail naskah** (`journal.editorial.submissions.show`): semua data, penulis dan co-author, snapshot persyaratan, riwayat lengkap dengan pelaku, unduh semua berkas tahap `submission` (termasuk yang tidak terlihat reviewer) lewat controller + Policy.
  - **Semua Naskah** (`journal.editorial.submissions.index`): semua status selain draft, filter status/seksi/pencarian, baca-saja.
- **Keputusan screening** (`App\Services\ScreeningDecider`, satu transaksi + `lockForUpdate`):
  - **Teruskan ke review** = lolos + pilih Section Editor dalam satu aksi: `submitted → in_review`, `current_stage = editor_assignment`, `section_editor_id`/`section_editor_assigned_at`, `due_at` dari tahap `editor_assignment`. Kandidat SE: terdaftar di seksi naskah + akun aktif + peran SE aktif di jurnal (`Section::assignableEditors()`). Seksi tanpa kandidat memblokir aksi ini (desk reject tetap bisa).
  - **Desk reject**: alasan untuk author wajib (10–5000 karakter), catatan internal opsional; `submitted → desk_rejected`, tahap dan tenggat dikosongkan; final, tanpa pembatalan.
  - Setiap keputusan = satu baris `editorial_decisions` (`decision_stage = screening`, `send_to_review` / `desk_reject`, `editor_id`) + satu `submission_logs` (`sent_to_review` / `desk_rejected`).
- **Policy:** `SubmissionPolicy` diperluas dengan `viewAsEditor`, `downloadFileAsEditor`, `screen` (EIC aktif di jurnal naskah; `screen` juga melarang penulis naskah itu). Aturan pemilik tidak berubah.
- **Tampilan author:** blok "Keputusan editor" berisi alasan desk reject di detail Naskah Saya; riwayat memakai label tetap ("Diteruskan ke review", "Ditolak pada tahap screening"). Catatan internal dan identitas EIC tidak pernah dikirim ke view author.
- **Notifikasi in-app** (`App\Services\SubmissionNotifier`, dalam transaksi yang sama dengan perubahannya): `submission_received` ke EIC aktif saat naskah dikirim (kecuali EIC yang penulisnya), `editor_assigned` ke SE, `submission_in_review` dan `desk_rejected` ke author. Email tetap Fase 9.
- **Dasbor EIC:** "Menunggu Screening" dan "Screening Terlambat" memakai definisi yang sama dengan antrean dan menaut ke sana; kartu "Menunggu Penugasan Editor" diganti "Dalam Review".
- **Prefactor:** tenggat tahap dihitung oleh `App\Services\StageDueDate` (juga dipakai `SubmissionSubmitter`); pencarian judul/ID ada di `Submission::scopeMatchingSearch`.
- Model baru: `EditorialDecision` (+ factory). Menu sidebar EIC: Dasbor, Screening, Menunggu Keputusan ("segera"), Semua Naskah ("Penugasan Editor" dihapus).

### Fase 6 (Section Editor mengundang reviewer, reviewer menelaah)
Spec dan 11 tiket: `.scratch/fase-6-review/`. 747 tes. Skema v3.3 (migration baru `2026_11_07_000001`: tabel `review_revisions`, kolom `submission_files.review_id` dan `visible_to_author`; komentar tipe notifikasi dan aksi log). Database dev cukup `php artisan migrate`.
- **Section Editor** (`/j/{slug}/editorial/assigned`, grup `role:section_editor`):
  - **Naskah Saya**: naskah yang ditugaskan kepadanya, urut tenggat, cari judul/ID, filter `aktif`, `perlu_reviewer`, `siap_dievaluasi`, `terlambat` (sama dengan kartu dasbor). Naskah yang ia tulis sendiri (pengirim atau co-author berakun) tidak muncul dan tidak bisa dikelolanya.
  - **Detail naskah**: data lengkap, unduh berkas tahap `submission` (termasuk yang tidak terlihat reviewer), riwayat, dan panel **Reviewer**.
  - **Mengundang** (`App\Services\ReviewInvitationManager`, transaksi + `lockForUpdate`): cari nama/email dari akun aktif berperan Reviewer aktif di jurnal, bukan penulis/co-author, bukan SE naskah itu. Undangan pertama membuat **ronde 1** dan memindahkan tahap `editor_assignment` → `reviewer_response` (`response_due_at` dari tahap itu). Undang ulang reviewer yang menolak/dibatalkan mengaktifkan kembali barisnya (log `reinvited`). SE dapat membatalkan undangan atau review yang belum dikirim.
  - **Membaca review**: rekomendasi, komentar untuk author, komentar rahasia untuk editor, lampiran, riwayat versi. Badge **Siap dievaluasi** bila ronde terbuka punya ≥1 review selesai dan tidak ada undangan berjalan (hanya penanda; status tidak berubah).
- **Reviewer** (`/j/{slug}/review`, grup `role:reviewer`): menu Dasbor, Undangan, Review Berjalan, Riwayat.
  - `App\Services\ReviewResponder`: terima (`deadline` = sekarang + durasi tahap `review`; **penerimaan pertama** memindahkan tahap ke `review`) atau tolak (alasan wajib 5–2000). Jawaban kedua ditolak.
  - **Membaca naskah double-blind**: view hanya menerima kolom terpilih (judul, subjudul, awalan, abstrak, kata kunci, seksi, jenis); tanpa author, co-author, riwayat, atau komentar untuk editor. Unduh hanya berkas `visible_to_reviewer`.
  - `App\Services\ReviewSubmitter`: kirim review (rekomendasi `accept|minor_revision|major_revision|reject`, komentar author 10–5000, komentar editor opsional) = **versi 1**. **Edit** selama ronde terbuka dan naskah `in_review`: tiap perubahan menambah versi; tanpa perubahan tidak ada versi; `submitted_at` tetap; SE diberi notifikasi.
  - **Lampiran** (`App\Services\ReviewAttachmentManager`): satu berkas per permintaan, aturan seperti berkas pendukung, maksimal 5. Sebelum review dikirim lampiran adalah draft (dibuang = dihapus sungguhan). Sesudah dikirim, tiap tambah/hapus menambah versi; berkas yang dihapus tetap di tabel dan S3 untuk riwayat.
- **EIC**: panel review baca-saja (rekomendasi, komentar, lampiran, riwayat versi) di detail naskah editorial, unduh lampiran yang pernah terkirim.
- **Policy**: `SubmissionPolicy` + `viewAsSectionEditor`, `downloadFileAsSectionEditor`, `manageReviews`, `downloadReviewFileAsSectionEditor`, `downloadReviewFileAsEditor`; `ReviewPolicy` baru (`view`, `submit`, `edit`, `manageAttachments`, `downloadAttachment`, `downloadFile`). Review orang lain atau jurnal lain = 404; hak kurang = 403.
- **Notifikasi in-app** (`SubmissionNotifier`): `reviewer_invited` (reviewer), `review_accepted`, `review_declined`, `review_submitted`, `review_updated` (SE). Judul notifikasi kini menaut ke halaman tujuan sesuai jenis dan peran (`App\Support\NotificationLink`), hanya bila penerima masih berhak.
- **Dasbor**: SE (Naskah Saya, Perlu Reviewer, Perlu Evaluasi, Terlambat) dan Reviewer (Undangan Menunggu, Review Berjalan, Selesai, Mendekati Tenggat) memakai scope yang sama dengan daftar yang ditaut (`Submission::assignedToEditor/active/overdue/needsReviewer/readyForEvaluation`, `Review::liveFor`).
- Model baru: `ReviewRound`, `Review`, `ReviewRevision` (+ factory). Log baru: `reviewer_invited`, `reviewer_accepted`, `reviewer_declined`, `reviewer_cancelled`, `review_submitted`, `review_updated` (tidak masuk daftar putih author; `SubmissionLog::EDITORIAL_LABELS` untuk riwayat editorial).

### Fase 7 (Rekomendasi, keputusan EIC, revisi, ronde ulang)
Spec dan 11 tiket: `.scratch/fase-7-keputusan/` (10: tracked changes, 11: perbaikan frontend). 988 tes. Skema v3.4 (migration baru `add_forward_to_author_to_reviews_table`: kolom `reviews.forward_to_author`; `request_revision` diganti `minor_revision` dan `major_revision` di `editor_recommendations` dan `editorial_decisions` hanya sebagai komentar, kolom VARCHAR). Database dev: `php artisan migrate`, lalu `php artisan db:seed --class=DemoDataSeeder` (idempoten) untuk data demo Fase 5-7.
- **Rekomendasi SE** (`App\Services\RecommendationSender`): form di detail naskah SE bila ronde terbuka punya >=1 review selesai; undangan aktif memicu peringatan + konfirmasi. Final: ronde ditutup, naskah `awaiting_decision` tahap `eic_decision`, EIC diberi tahu.
- **Keputusan EIC** (`App\Services\EditorialDecider`, halaman `/j/{slug}/editorial/decisions` "Menunggu Keputusan", form di detail naskah EIC): `accept` (-> `in_copyediting`), `reject` (-> `rejected`), `minor_revision`/`major_revision` (-> `revision_required`, tahap `revision`, tenggat opsional). Boleh dari `in_review` maupun `awaiting_decision`; tanpa rekomendasi SE perlu konfirmasi. EIC memilih review mana yang komentarnya diteruskan (`reviews.forward_to_author`) dan lampiran mana yang terlihat author (`submission_files.visible_to_author`).
- **Author**: blok "Keputusan" di Naskah Saya (`App\Support\AuthorDecisionLetters`: surat EIC, komentar reviewer yang diteruskan sebagai "Reviewer N", lampiran dengan nama unduhan netral, tenggat revisi + label terlambat). Revisi (`App\Services\RevisionManager`): satu naskah revisi (wajib, bisa diganti), berkas pendukung maks 10, balasan untuk reviewer 10-5000 karakter, kirim final; naskah `revision_submitted` tahap `revision_check`. Kartu dasbor "Perlu Revisi" menaut ke daftar terfilter.
- **Pemeriksaan revisi** (`App\Services\RevisionChecker`): SE memilih perlu/tidak review ulang (saran awal: major = ya). Tidak perlu: revisi `checked`, rekomendasi baru ke EIC, `awaiting_decision`. Perlu: **ronde baru** (`round_number` + 1), naskah `in_review` tahap `reviewer_response`, reviewer ronde sebelumnya yang review-nya selesai diundang otomatis (SE dapat membatalkan dan mengundang yang lain). Reviewer ronde ulang hanya melihat berkas revisi dan balasan author (`ReviewRound::triggeringRevision()`).
- **SE/EIC**: panel revisi (balasan, berkas, hasil pemeriksaan); unduh berkas tahap `revision`. Kartu SE "Revisi Menunggu Diperiksa", menu sidebar "Evaluasi Review" dan "Periksa Revisi" aktif dengan filter. `NotificationLink` untuk `recommendation_sent`, `decision_made`, `revision_requested`, `revision_submitted`.
- Model baru: `EditorRecommendation`, `SubmissionRevision` (+ factory). Log baru: `recommendation_sent`, `decision_made`, `revision_uploaded`, `revision_checked` (hanya `decision_made` dan `revision_uploaded` terlihat author).
- `DemoDataSeeder` kini membuat ronde, review, rekomendasi, keputusan, dan revisi contoh untuk naskah demo yang sudah melewati review.
- **Perbaikan di tengah jalan:** (1) rute unduh berkas author tidak memeriksa tahap berkas sehingga lampiran review bisa diunduh lewat tebakan id; kini hanya tahap `submission` dan `revision`. (2) `reviewRounds()` berurutan naik sehingga `->latest('round_number')` mengembalikan ronde pertama bila ada dua ronde; semua pemakaian diganti `reorder('round_number', 'desc')`.

### Fase 8 (Copyediting, production, edisi, Crossref, halaman publik, penghentian)
Spec dan 23 tiket: `.scratch/fase-8-penerbitan/` (00: pemilih peran Author lintas jurnal; 21: perbaikan frontend). Skema v3.7 (migration baru `add_author_review_columns_to_copyediting_table` dan `add_crossref_and_doi_status_columns`; v3.7 hanya komentar). Database dev: `php artisan migrate`, lalu `php artisan db:seed --class=DemoDataSeeder` (idempoten). **Antrean memakai Redis**: `docker compose` perlu menjalankan `queue:work` (layanan `queue`) agar deposit Crossref jalan.
- **8A Copyediting:** SE yang bertugas atau EIC menugaskan Copy Editor (`CopyeditingAssigner`); Copy Editor mengunggah hasil sunting dan mengirim ke author (`CopyeditManager`); author menyetujui atau meminta perbaikan sekali (`CopyeditAuthorResponder`); bila perbaikan, Copy Editor mengirim sekali ke SE; SE atau EIC menutup (`CopyeditCloser`) dan naskah menjadi `in_production`. Tidak ada halaman detail copyediting terpisah: bagian "Copyediting" ada di detail naskah (sisi editorial dan author); Copy Editor punya halaman tugasnya sendiri. Fase tugas turunan: `Copyediting::phase()`.
- **8B Production dan edisi:** tab Produksi (galley PDF, metadata, kesiapan terbit; `ProductionManager`); kelola edisi (`IssueController`, `IssueComposer`: tambah, keluarkan, urut, halaman); jadwalkan, batalkan jadwal, dan terbitkan (`IssuePublisher`, atomik); pengaturan Crossref dan generator DOI (`DoiGenerator`); deposit lewat job (`CrossrefDepositor`, `CrossrefXml`, `DepositArticleDoi`), coba lagi, dan pratinjau XML (`crossref:xml`). Kartu dan menu dasbor baru untuk EIC, SE, Copy Editor, dan Author.
- **8C Halaman publik:** `PublicCatalog` (satu pintu query publik), beranda jurnal bertab (Tentang Jurnal, Rilisan Terbaru), arsip edisi (grid sampul), halaman edisi, halaman artikel dengan Unduh PDF lewat controller (`ArticleController`), Kutip APA/BibTeX/RIS (`ArticleCitation`), pencarian artikel dan penulis di `/cari` (filter jurnal dan tahun, urutan, paginasi), dan tag Highwire/Dublin Core. Tampilan mengikuti mockup di `d:/1.Kuliah/sem7/Proyek RPL/UI/`.
- **8B+ Pemeriksaan galley oleh author (tiket 23):** SE/EIC mengirim galley final ke author sekali (`ProductionProofManager`, tabel `production_proofs`); author setuju atau minta perbaikan sekali (`Author\ProofController`); galley terkunci selagi diperiksa dan setelah disetujui; SE mengganti galley bila perbaikan diminta. Syarat "siap dijadwalkan" kini mencakup pemeriksaan ini. Log `production_proof_*`, notifikasi `proof_*`.
- **8D Penghentian:** EIC dan Admin Jurnal menghentikan naskah `in_copyediting`, `in_production`, `scheduled` dengan alasan wajib (`SubmissionTerminator`); halaman Admin Jurnal "Naskah Diterima" (tanpa isi naskah).
- Log baru: `copyedit_*`, `production_*`, `issue_article_*`, `scheduled`, `unscheduled`, `published`, `doi_*`, `terminated`. Notifikasi baru: `copyedit_*`, `article_scheduled`, `published`, `submission_terminated`.
- `DemoDataSeeder` diperluas: copyediting menunggu author, production siap dan belum siap, edisi draf, dua edisi terbit (tiga artikel dengan penulis, galley publik, DOI), satu naskah dihentikan; artikel contoh jurnal lain dilengkapi penulis dan galley.
- **Perbaikan di tengah jalan:** `Submission::files()` berurutan naik sehingga berkas sunting terakhir butuh `reorder`; sebelumnya kartu artikel beranda portal memuat artikel dari edisi yang belum terbit, kini lewat `PublicCatalog`; sitasi APA untuk artikel tanpa penulis memindahkan judul ke posisi penulis.

### Fase 8.5 (Halaman jurnal dinamis)
Spec dan 3 tiket: `.scratch/fase-8-5-halaman-jurnal-dinamis/`. Skema v3.8 (migration `convert_journal_pages_markdown_to_html`, `create_editorial_team_and_announcements_tables`, `create_publication_flow_steps_table`). Database dev: `php artisan migrate`, lalu `php artisan db:seed --class=DemoDataSeeder` (idempoten, mengisi About, tim, pengumuman, alur untuk jurnal demo). `docker compose restart node` bila CSS/JS baru tidak terbentuk.
- **Editor teks kaya:** komponen `<x-rich-editor>` (Tiptap, dimuat dinamis lewat `resources/js/rich-editor.js`; instance Tiptap disimpan di luar state Alpine karena Proxy reaktif merusaknya). Dipakai di Ubah Halaman dan Pengumuman. Unggah gambar lewat `PageController::image`, disajikan `journal.media`.
- **Sanitasi:** `App\Support\RichText` (symfony/html-sanitizer, daftar putih tag/atribut) dipakai saat simpan dan saat render. Halaman publik memakai kelas `.rich-content` di `app.css`.
- **About:** halaman standar baru `about`; tetap bisa dibuka (pesan ramah) walau belum diisi atau diaktifkan.
- **Editorial Team:** `editorial_roles` (per jurnal, bisa ditambah, enam bawaan lewat `JournalProvisioner::ensureEditorialRoles`) dan `editorial_members` (foto, ORCID, email tersembunyi bawaan). Pengantar disimpan di `journals.editorial_intro` (diedit langsung di tab Tim Editorial); halaman Quick Menu `editorial-board` tidak lagi dibuat otomatis. Halaman publik `/j/{slug}/tim-editorial`.
- **Announcements:** `journal_announcements` (`Announcement::scopeVisible` = terbit, waktunya tiba, belum kedaluwarsa; tersemat dulu). Publik `/pengumuman` (10 per halaman) dan `/pengumuman/{slug}`; sampul hanya disajikan bila pengumuman terlihat.
- **Alur publikasi:** `publication_flow_steps` (1 sampai 8 langkah; ikon dari `PublicationFlowStep::ICONS`, warna dari token palet) dan `journals.show_publication_flow`. Jurnal tanpa data memakai empat langkah bawaan saat render (`Journal::publicationFlow()`). Komponen `<x-publication-flow>` dengan animasi yang hormat `prefers-reduced-motion`.
- **Navbar jurnal:** Home, Editorial Team, Issue, Announcements, About; semua bertujuan nyata.
- **Pengelolaan:** tab baru di Atur Jurnal (Tim Editorial, Pengumuman, Alur Publikasi), hanya Admin Jurnal jurnal itu.

### Fase 8.6 (Halaman portal)
Spec dan 2 tiket: `.scratch/fase-8-6-halaman-portal/`. Skema v3.11 (migration `create_site_pages_table`). Database dev: `php artisan migrate`, lalu `php artisan db:seed --class=DemoDataSeeder` (idempoten; mengisi ketiga halaman bila masih kosong).
- **Halaman portal:** tabel `site_pages` dengan tiga baris tetap (`tentang`, `legalitas`, `akreditasi`) dari migration, tanpa rute hapus. Publik `/tentang`, `/legalitas`, `/akreditasi` selalu bisa dibuka; yang kosong atau nonaktif menampilkan pesan ramah.
- **Pengelolaan:** menu "Halaman Portal" di sidebar Admin Sistem (`admin.site-pages.*`), editor teks kaya dan unggah gambar 5 MB (disimpan di `site/page-images`, disajikan `site.media`). Hanya `system_admin`.
- **Akreditasi:** pengantar teks kaya ditambah daftar jurnal aktif berakreditasi dari `PublicCatalog::accreditedJournals()` (urut peringkat lalu nama; jurnal belum aktif, arsip, dan tanpa peringkat tidak tampil).
- Navbar portal: Beranda, Tentang, Legalitas, Akreditasi, Kontak (Kontak tetap menuju footer).

### Fase 9 (Scheduler tenggat, pengingat, perpanjangan, pergantian SE, email)
Spec dan 9 tiket: `.scratch/fase-9-scheduler-tenggat-email/`. Skema v3.12 (migration `add_journal_id_to_user_notifications_table`, `add_auto_publish_error_to_issues_table`, `add_draft_warned_at_to_submissions_table`). Database dev: `php artisan migrate`, lalu `php artisan db:seed --class=DemoDataSeeder` (idempoten). Perintah terjadwal dijalankan container `scheduler`; email lewat container `queue` (Mailpit di lokal).
- **Email (tiket 01):** `App\Mail\NotificationMail` diantrekan dari satu titik: event `created` pada `UserNotification` untuk jenis di `UserNotification::EMAIL_TYPES` (undangan reviewer, penugasan SE dan pergantiannya, penugasan Copy Editor, keputusan, permintaan revisi, terbit, permintaan peran, pengingat, perpanjangan, undangan kedaluwarsa, edisi gagal terbit otomatis, draft akan dihapus). Hanya akun aktif; kegagalan antre tidak menggagalkan aksi; isi email = isi notifikasi (judul, pesan, tautan `NotificationLink`). Admin Jurnal diberi tahu saat ada permintaan peran pending. `user_notifications.journal_id` untuk notifikasi tanpa naskah.
- **Pengingat tenggat (tiket 02):** `reminders:send-deadline` tiap jam (`DeadlineReminderSender`). Memantau undangan dan review reviewer, revisi author, copyediting, dan tahap di naskah (screening, penugasan editor, evaluasi, keputusan, pemeriksaan revisi, production). Pemegang tindakan diingatkan `reminder_days_before` hari sebelum tenggat dan tiap `overdue_reminder_every_days` hari setelah terlambat; pengelola (SE, atau EIC bila pemegangnya SE) hanya saat terlambat. Dedup lewat `reminder_logs` berkunci naskah, penerima, tahap, `due_at`.
- **Pembatalan otomatis undangan (tiket 03):** `reviews:cancel-expired-invitations` tiap jam (`ReviewInvitationManager::cancelExpired`): undangan `invited` yang lewat `response_due_at` dibatalkan atas nama Sistem (log `reviewer_invitation_expired`), reviewer dan SE diberi tahu. Tahap naskah tidak berubah.
- **Perpanjangan tenggat (tiket 04):** SE bertugas atau EIC memperpanjang tenggat review (reviewer yang sudah menerima), revisi, copyediting, dan production lewat tombol "Perpanjang" (`DeadlineExtender`). Tanggal baru wajib lebih lambat dan dalam `max_extension_days` tahap, alasan wajib dan hanya terlihat staf; tercatat di `deadline_extensions` dan log `deadline_extended`.
- **Pergantian Section Editor (tiket 05):** EIC (tombol Ganti di Ringkasan detail naskah) dan Admin Jurnal (halaman **Penugasan Editor**, `manage/editors`) mengganti SE naskah yang masih berjalan (`SectionEditorReassigner`). SE lama kehilangan akses; review berjalan utuh dan ditangani SE baru.
- **Penerbitan otomatis edisi (tiket 06):** `issues:publish-due` tiap jam (`IssuePublisher::publishDue`, pelaku Sistem). Edisi yang gagal syarat tetap `scheduled`, EIC diberi tahu sekali per alasan (`issues.auto_publish_error`), dicoba lagi sampai berhasil.
- **Kartu Terlambat (tiket 07):** kartu EIC menghitung semua tahap berbatas waktu dan menaut ke Semua Naskah (filter `terlambat`); kartu SE sudah lintas tahap.
- **Pembersihan draft (tiket 08):** `drafts:cleanup` harian 02.00 (`DraftCleaner`, `config/drafts.php`: 90 hari idle, 14 hari masa peringatan). Peringatan sekali, hapus beserta berkas S3 setelah masa peringatan.
- **Data demo:** undangan kedaluwarsa, review diterima yang terlambat, contoh perpanjangan, edisi terjadwal yang sudah jatuh tempo, dan draft idle 80 hari.

### Fase 9.1 (Penerimaan naskah jurnal)
Spec dan tiket: `.scratch/fase-9-1-penerimaan-naskah-jurnal/`. Skema v3.14 (migration `add_accepting_submissions_to_journals_table`). Database dev: `php artisan migrate`.
- Kotak centang **Jurnal sedang menerima naskah** di Atur Jurnal (tab Umum, panel Kebijakan), diatur Admin Jurnal; bawaan menerima. `Journal::acceptsSubmissions()` = jurnal aktif dan `accepting_submissions`.
- Saat ditutup: jurnal hilang dari pilihan wizard dan pembuatan draft ditolak (`Journal::scopeOpenToAuthor`), draft lama tidak bisa dikirim (penghalang di `SubmissionSubmitter::blockers()`), naskah berjalan tidak terpengaruh. Beranda publik jurnal menampilkan penanda "Sedang menerima naskah" atau "Tidak menerima naskah".
- Kotak centang yang sama tersedia di form jurnal Admin Sistem (panel Kebijakan); jurnal baru bawaan menerima.

### Fase 9.2 (Akreditasi SINTA terstruktur)
Spec dan 2 tiket: `.scratch/fase-9-2-akreditasi-sinta/`. Skema v3.15 (migration `create_journal_accreditations_table`; kolom `journals.accreditation` dihapus). Database dev: `php artisan migrate`.
- Tabel `journal_accreditations`: peringkat 1-6, nomor SK, masa berlaku, tautan profil SINTA; riwayat tersimpan bila peringkat atau SK berubah (`JournalAccreditationRecorder`). Diisi manual oleh Admin Jurnal (Atur Jurnal) atau Admin Sistem (form jurnal) lewat komponen `x-accreditation-fields`; tidak ada integrasi otomatis ke SINTA.
- Hanya akreditasi yang sedang berlaku (`JournalAccreditation::scopeCurrent`) yang tampil di publik; yang berakhir atau belum mulai tersembunyi otomatis. `Journal::accreditation` kini accessor label dari `currentAccreditation`. Form memperingatkan bila berakhir atau berakhir dalam 90 hari.
- Halaman Akreditasi dan sidebar jurnal menampilkan masa berlaku, SK, dan tautan verifikasi SINTA.

### Fase 9.3 (Pengingat akreditasi berakhir)
Spec dan 3 tiket: `.scratch/fase-9-3-pengingat-akreditasi/`. Skema v3.16 (migration `create_accreditation_reminder_logs_table`; `docs/schema.sql` juga melengkapi DDL `journal_accreditations` dari Fase 9.2). Database dev: `php artisan migrate`, lalu `php artisan db:seed --class=DemoDataSeeder` (idempoten).
- **Pengingat (tiket 01):** `accreditation:send-expiry-reminders` harian 03.00 (`AccreditationExpiryReminder`). Sasaran: catatan akreditasi terbaru tiap jurnal aktif yang punya tanggal berakhir. Admin Jurnal aktif menerima notifikasi (`accreditation_expiring`, `accreditation_expired`; in-app + email) pada ambang `config/accreditation.php` (`ACCREDITATION_REMINDER_DAYS`, bawaan 90,30,7), sekali per ambang per masa berlaku, lalu sekali saat berakhir. Pemeriksaan yang terlewat hanya mengirim ambang terdekat. Dedup lewat `accreditation_reminder_logs`; mengubah `valid_until` menghitung ulang. Tautan notifikasi ke isian akreditasi di Atur Jurnal.
- **Status (tiket 02):** `JournalAccreditation::status()` (`valid`, `expiring` <= 90 hari, `expired`, `incomplete`) dipakai bersama. Daftar jurnal Admin Sistem punya penanda dan filter `accreditation_status`; Atur Jurnal dan form Admin Sistem menampilkan `x-accreditation-alert` di atas halaman. Akreditasi hasil migrasi lama tanpa SK dan tanggal berakhir ditandai "Perlu dilengkapi".
- **Data demo (tiket 03):** tiga jurnal contoh berstatus segera berakhir, berakhir, dan perlu dilengkapi; Admin Jurnal demo ditugaskan ke ketiganya agar pengingat punya penerima.

### Lisensi dan hak cipta artikel (18 November 2026)
Spec dan 4 tiket: `.scratch/lisensi-artikel-jurnal/`. Skema v3.18 (migration `add_license_and_copyright_to_journals_and_submissions`). Database dev: `php artisan migrate`.
- Admin Jurnal menetapkan **Lisensi artikel** di Atur Jurnal (panel Kebijakan), Admin Sistem juga di form jurnal (komponen bersama `x-journal-license-fields`); beranda publik jurnal menampilkan "Lisensi: ...".
- Langkah Persyaratan wizard: author wajib mencentang persetujuan lisensi jurnal (dengan tautan ketentuannya); lisensi disimpan di `submissions.license_url`. Pengiriman ditolak bila lisensi jurnal berganti setelah persetujuan.
- Production: lisensi tersetujui tampil sebagai teks dan selalu dipakai `ProductionManager::saveMetadata`; dropdown SE hanya untuk naskah tanpa lisensi tersetujui.
- Pemegang hak cipta (Penulis atau Jurnal, bawaan Penulis) diatur di Atur Jurnal, ikut disetujui author, dan tampil di halaman artikel sebagai "© tahun pemegang" (`Submission::copyrightNotice()`).
- Deposit Crossref memuat `ai:program` AccessIndicators (free_to_read dan license_ref `vor`), divalidasi terhadap `crossref5.3.1.xsd` resmi.

### Kebijakan Privasi dan persetujuan pengguna (18 November 2026)
Spec dan tiket: `.scratch/kebijakan-privasi/`. Skema v3.19 (migration `add_privacy_policy_consent`). Database dev: `php artisan migrate`.
- Halaman portal **Kebijakan Privasi** (`/kebijakan-privasi`) berisi draf nonaktif mengacu UU PDP; teks dalam [kurung siku] harus dilengkapi dan disahkan BRIDA sebelum diaktifkan.
- Saat diaktifkan: registrasi wajib mencentang persetujuan (`users.privacy_accepted_at`), pengguna lama diarahkan sekali ke `/privacy-consent` oleh middleware `privacy`, footer portal menautkan kebijakan.
- Mengubah teks: Admin Sistem → Halaman Portal → Kebijakan Privasi → Edit. Perbaikan kecil langsung tampil; perubahan penting memakai centang "minta semua pengguna menyetujui ulang" (memperbarui `site_pages.effective_at`).

### Tautan sidebar jurnal (18 November 2026)
Spec dan tiket: `.scratch/tautan-sidebar-jurnal/`. Skema v3.20 (migration `create_journal_links_table`). Database dev: `php artisan migrate`, lalu `php artisan db:seed --class=DemoDataSeeder` untuk tautan contoh.
- Atur Jurnal → **Sidebar**: logo bertautan kelompok **Diindeks oleh** dan **Tools** (nama, alamat https, logo JPG/PNG/WEBP maks. 1 MB, tampil/sembunyi, urutan per kelompok, maks. 20 per kelompok).
- Sidebar publik menampilkan logo dalam grid dua kolom (tanpa logo: tombol teks); kelompok kosong disembunyikan, placeholder Tools dihapus.

### Kebijakan akses dan jenis peer review dikunci
- Panel Kebijakan (Atur Jurnal dan form Admin Sistem) tidak lagi berisi pilihan kebijakan akses dan jenis peer review; keduanya tampil sebagai info (`x-journal-policy-info`): **Open access** dan **Double blind**. Sebelumnya pilihan lain hanya mengubah badge beranda, tidak perilaku aplikasi.
- `JournalRequest` tidak lagi menerima `access_policy` dan `review_type`; nilai yang dikirim diabaikan. Kolom tetap ada dengan bawaan `open_access` dan `double_blind`.

### Penyesuaian UI Admin Sistem dan Pengaturan (17 November 2026)
Hanya tampilan dan alur; tidak ada perubahan skema.
- **Filter dan pencarian otomatis:** semua bilah filter (13 halaman) memakai `data-auto-submit` (`resources/js/app.js`): dropdown dan kotak centang langsung diterapkan, kolom cari setelah berhenti mengetik 0,6 detik atau Enter; isian kosong tidak masuk URL dan fokus kolom cari dipulihkan. Tombol Terapkan dihapus. Pencarian reviewer di detail naskah tetap memakai tombol Cari (halamannya memuat form lain). Tombol Reset dihapus di daftar jurnal dan pengguna (sudah ada "Hapus semua" di Filter aktif); tetap ada di Pengguna & Peran, Naskah Diterima, dan Penugasan Editor karena tanpa baris Filter aktif.
- **Kartu statistik (`x-stat-grid`, `x-stat-card`):** satu baris penuh (kolom = jumlah kartu, dua kolom di layar kecil), font dan padding diubah, garis pemisah di bawah baris kartu. Berlaku di semua halaman pemakai komponen itu.
- **Menu Kategori** dihapus dari sidebar Admin Sistem (tidak pernah ada halamannya).
- **Kebijakan jurnal:** kotak centang "Jurnal sedang menerima naskah" juga ada di form Admin Sistem; akses dan peer review dikunci (keputusan 64).
- **Alur detail lalu Edit (Admin Sistem):** klik nama membuka halaman detail hanya baca; perubahan lewat tombol Edit. Jurnal (`admin.journals.show`) dan Halaman Portal (`admin.site-pages.show`) memakai panel samping (`x-side-panel`) dengan tombol Edit di header halaman; Pengguna (`admin.users.show`) memakai modal dengan Edit di header panel "Data pengguna". Halaman `edit` dan `create` pengguna, serta `edit` jurnal dan halaman portal, dihapus (404). Form Tambah Jurnal tetap halaman penuh; isiannya dipakai bersama lewat `admin/journals/_fields`. Setelah simpan kembali ke detail. Tombol dan ikon "halaman publik" di detail dihapus karena sudah ada di kolom Aksi tabel.
- **Daftar jurnal:** kolom Editor in Chief dan Journal Manager tetap tampil; staf dikelola di panel samping (ikon staf di kolom Aksi): daftar semua status, tambah staf, setujui, tolak, aktifkan, nonaktifkan, hapus. Panel terbuka lagi sesudah aksi lewat flash `staff_panel`; jurnal baru langsung membuka panel stafnya. Filter "Hanya jurnal unggulan" sebaris dengan dropdown filter.
- **Modal:** Tambah pengguna (daftar pengguna) dan Tambah peran (detail pengguna) memakai modal `x-form-modal`.
- **Pengaturan akun:** Profil dibuka sebagai detail dengan Edit (panel samping) di kanan judul; Kata sandi menampilkan password tersembunyi dengan tombol Ubah password (panel samping); tab Peran dan jurnal menampilkan "Peran saya" selebar halaman dengan tombol Daftar yang membuka modal pendaftaran (tombol modal tidak lagi dinonaktifkan sebelum jurnal dan peran dipilih; server yang memvalidasi).
- **Komponen baru:** `x-side-panel`, `x-detail-item`, `x-journal-policy-info`, ikon `eye`.
- **Catatan lain:** peringatan GitGuardian pada `JournalFactory` (`crossref_username`, `crossref_password`) adalah nilai tiruan untuk tes, bukan kredensial; riwayat git ditulis ulang untuk menghapus baris Co-Authored-By dan `main` sudah di-force push.
- Tampilan dan animasi panel, modal, dan filter otomatis belum dilihat di browser (hanya tes fitur).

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
7. Tidak ada menu atau tabel Kategori; menu yang dulu ditunda dihapus dari sidebar Admin Sistem (17 November 2026).
8. Jangan buat folder `Controllers/Public` (nama bermasalah di PHP). Pakai `Controllers/Site`.
9. Otorisasi memakai jurnal di URL dan **semua** peran aktif pengguna di jurnal itu (plus Admin Sistem bila relevan). Peran aktif di sesi hanya untuk tampilan (sidebar, dasbor), tidak pernah untuk otorisasi.
10. Model terikat jurnal (seksi, jenis naskah, halaman, persyaratan, penugasan, naskah, dst.) wajib diakses lewat route `j/{journal:slug}` dengan scoped bindings (relasi di model `Journal` harus bernama sesuai parameter route, mis. `{type}` → `types()`) dan dicek dengan Policy (`Gate::authorize`). Jangan menulis cek `journal_id` manual di controller.
11. Admin Sistem boleh masuk area Kelola jurnal mana pun, tetapi **tidak** area editorial, reviewer, dan copy editor kecuali punya peran itu di jurnal tersebut (kerahasiaan review).
12. Aplikasi belum di-deploy: migration boleh diubah langsung sampai Fase 10 (lalu `migrate:fresh --seed`). Setelah deploy, perubahan skema hanya lewat migration baru.
13. Jurnal tidak bisa diarsipkan selama masih punya naskah berjalan (`SubmissionStatus::active()`).
14. Author boleh menarik naskah sampai sebelum diterima (`SubmissionStatus::canBeWithdrawnByAuthor()`). Sejak `in_copyediting` author tidak bisa; EIC dan Admin Jurnal bisa menghentikan naskah `in_copyediting`, `in_production`, dan `scheduled` dengan alasan wajib (`SubmissionStatus::canBeTerminated()`, `SubmissionTerminator`; hasilnya `withdrawn`, log `terminated`, tugas copyediting `cancelled`, artikel keluar dari edisi, author dan petugas diberi notifikasi). Artikel `published` tidak bisa dihentikan (retraksi di luar lingkup).
15. Harus selalu tersisa minimal satu Admin Sistem aktif. Admin Sistem tidak bisa mencabut peran atau menonaktifkan akunnya sendiri.
16. `SubmissionPolicy` hanya mengenal pemilik (`author_id`). Fase 5 menambah aturan EIC dan Section Editor tanpa mengubah aturan pemilik; Admin Jurnal dan Admin Sistem sengaja tanpa akses ke isi naskah. Satu pengecualian sejak Fase 8: ability `terminate` (menghentikan naskah diterima) untuk EIC dan Admin Jurnal jurnal itu, tanpa Admin Sistem; Admin Jurnal memakai daftar Naskah Diterima (`/manage/accepted`) yang hanya memuat identitas dan status.
17. Naskah terkunci setelah dikirim: seluruh langkah wizard menjawab 403, author hanya melihat, mengunduh, atau menarik. Draft bisa diubah dan dihapus.
18. Jurnal pada draft tidak bisa diganti; hanya seksi dan jenis naskah. Pindah jurnal = hapus draft lalu mulai baru (persyaratan, snapshot, template, tenggat, dan path berkas terikat jurnal).
19. `requirements_snapshot` = butir yang dicentang author, bukan semua butir aktif. Butir wajib yang ditambah Admin Jurnal sesudah persetujuan tidak memblokir pengiriman.
20. `due_at` tahap Screening saat kirim: baris tenggat aktif → `now + durasi`; tidak ada → durasi bawaan; ada tapi nonaktif → NULL (tidak pernah terlambat). Konfigurasi tenggat tidak pernah memblokir pengiriman.
21. Otorisasi dijalankan **sebelum** validasi: pada `FormRequest` pakai `authorize()` (Policy), pada controller panggil `Gate::authorize` sebelum `validate`. Pengguna yang tak berhak harus mendapat 403, bukan pesan validasi.
22. Riwayat naskah untuk author memakai daftar putih aksi (`SubmissionLog::AUTHOR_VISIBLE`); aksi baru otomatis tersembunyi. Tampilan hanya label tetap, tanggal, perpindahan status; `description` hanya untuk aksi milik author; pelaku tidak pernah ditampilkan. Berkas untuk author juga daftar putih tahap (`submission`).
23. Pengiriman dan penarikan idempoten: transaksi + `lockForUpdate` + cek ulang transisi; permintaan kedua tidak membuat log kedua.
24. Meloloskan naskah dan memilih Section Editor adalah **satu aksi atomik** (tanpa status "lolos, belum ada editor"). Naskah langsung `in_review` tahap `editor_assignment`. Pergantian SE sesudahnya belum ada (backlog).
25. Konflik kepentingan: EIC yang pengirim atau co-author (akun tertaut) suatu naskah tidak boleh memutuskannya (Policy `screen` dan diulang di service). Tidak ada jalan pintas untuk satu-satunya EIC; naskah menunggu EIC lain.
26. Antrean screening dipakai bersama semua EIC aktif jurnal; pertama yang menyimpan menang. EIC kedua yang terlambat mendapat pesan "sudah diputuskan" (bukan 403): Policy `screen` sengaja tidak mengecek status, penjaga status ada di service di bawah `lockForUpdate`.
27. Akses isi naskah di sisi editorial hanya untuk EIC aktif di jurnal naskah. Admin Jurnal dan Admin Sistem tetap tanpa akses (keputusan 11). Section Editor yang ditugaskan juga punya akses sejak Fase 6 (keputusan 31).
28. Isi keputusan yang dibaca author (alasan desk reject) diambil dari `editorial_decisions.comments_to_author`, bukan dari `submission_logs.description`. `internal_notes` tidak pernah dikirim ke view author.
29. Notifikasi dibuat di dalam transaksi perubahan naskah sehingga hanya ada bila perubahannya berhasil dan tidak ganda pada permintaan ulang.
30. Tenggat tahap dihitung satu tempat (`StageDueDate`): baris aktif → `now + durasi`; tidak ada baris → durasi bawaan; baris nonaktif → NULL.
31. Akses Section Editor ke naskah: ditugaskan (`section_editor_id`), peran SE aktif di jurnal naskah, bukan penulis naskah itu, bukan draft. Mengelola reviewer (undang, batalkan) hanya selama naskah `in_review`.
32. Ronde review 1 dibuat bersama undangan reviewer pertama (bukan saat EIC meneruskan). Tahap kecil: `editor_assignment` → `reviewer_response` (undangan pertama) → `review` (penerimaan pertama). Status naskah tetap `in_review` sepanjang Fase 6; perpindahan ke `awaiting_decision` adalah Fase 7.
33. **Rekomendasi reviewer dan SE hanya masukan.** Revisi atau tidaknya naskah diputuskan EIC (Fase 7). "Siap dievaluasi" hanya penanda turunan dari data review, tidak mengubah status.
34. Double-blind ditegakkan lewat whitelist: view reviewer dibangun dari kolom yang dipilih eksplisit, bukan model naskah mentah. `single_blind` dan `open` sementara diperlakukan seperti `double_blind`.
35. Review yang sudah dikirim boleh diedit sampai ronde ditutup atau naskah keluar dari `in_review`. Setiap perubahan = satu baris `review_revisions` (snapshot rekomendasi, kedua komentar, daftar lampiran); tabel `reviews` menyimpan versi terbaru. Riwayat terlihat oleh reviewer pemilik, SE naskah, dan EIC; tidak pernah oleh author atau reviewer lain.
36. Lampiran yang berlaku = semua draft (sebelum kirim) atau daftar di versi terbaru (sesudah kirim). Lampiran yang dihapus tidak pernah dihapus dari S3 setelah review dikirim. `submission_files.visible_to_author` default 0; diisi EIC saat memutuskan (Fase 7, keputusan 39).
37. Route bersarang `{review}` di grup reviewer memakai `withoutScopedBindings()` (tidak ada naskah di URL); kepemilikan dan jurnal diperiksa manual (404). Di grup SE/EIC, scoped binding memakai `Submission::reviews()` (hasManyThrough) dan `Review::files()`.
38. Definisi kartu dasbor dan filter daftar dipakai bersama lewat scope Eloquent; jangan menulis ulang kueri mentah per halaman.
39. **EIC yang menandai apa yang dibaca author.** Komentar reviewer (`reviews.forward_to_author`) dan lampiran (`submission_files.visible_to_author`) hanya sampai ke author bila EIC mencentangnya saat memutuskan; bukan SE. View author dibangun dari kolom whitelist, reviewer hanya muncul sebagai "Reviewer N", lampiran diunduh dengan nama netral lewat rute khusus.
40. EIC boleh memutuskan tanpa rekomendasi SE (SE tidak responsif) dengan peringatan dan konfirmasi; keputusan dari `in_review` menutup ronde yang masih terbuka. Rekomendasi SE final dan tidak bisa diubah (tidak ada "kembalikan ke SE").
41. Revisi dibedakan `minor_revision` dan `major_revision` pada rekomendasi dan keputusan (sama dengan nilai di `reviews`). Tingkat revisi hanya saran awal untuk "perlu review ulang"; SE yang memutuskan. Tidak ada batas jumlah putaran revisi.
42. Tenggat revisi hanya ditampilkan (label terlambat); author tetap bisa mengirim sesudahnya. Penegakan dan perpanjangan: Fase 9. Revisi yang sudah dikirim final; berkas naskah lama tidak pernah diubah.
43. Tarik naskah saat `revision_required`/`revision_submitted` memakai aturan withdraw yang ada; baris `submission_revisions` tetap sebagai riwayat dan semua aksi revisi terblokir lewat status `withdrawn`.
44. Ronde ulang dimulai oleh pemeriksaan revisi SE. Reviewer ronde sebelumnya yang review-nya selesai dan masih memenuhi syarat diundang otomatis (undangan `invited` + notifikasi langsung); yang menolak/dibatalkan tidak ikut. Ronde pertama tidak punya revisi pemicu; ronde ulang hanya memperlihatkan berkas revisi pemicu dan balasan author (`ReviewRound::triggeringRevision()`).
45. Bila naskah diputuskan EIC sebelum ada ronde lalu direvisi, pemeriksaan revisi membuat ronde penjangkar (tertutup) agar rekomendasi (`review_round_id` NOT NULL) bisa disimpan; untuk review ulang dibuat ronde terbuka bernomor berikutnya.
46. Urutan ronde selalu lewat `reorder('round_number', 'desc')`; `Submission::reviewRounds()` bawaannya naik. Rute unduh berkas naskah author hanya melayani tahap `submission` dan `revision`.
47. Revisi author boleh menyertakan satu berkas `tracked_changes` (opsional, terlihat reviewer) di samping naskah revisi versi bersih. Waktu kejadian ditampilkan dalam WITA lewat `App\Support\Wita`; basis data tetap UTC dan tenggat berbasis tanggal tidak dikonversi. Rincian tampilan: `docs/frontend.md`.
47a. Review baru hanya bisa dikirim bila punya minimal satu lampiran review. Ditegakkan di `ReviewSubmitter::submit` (error `review`) dan di tampilan (tombol Kirim review nonaktif selama lampiran kosong). Setelah terkirim, lampiran terakhir tidak bisa dihapus (`ReviewAttachmentManager::remove`; tombol hapus nonaktif): unggah pengganti dahulu, baru hapus yang lama. Review lama yang sudah terkirim tanpa lampiran tidak dicek ulang. Diberi nomor 47a agar nomor 48 dst. tetap untuk keputusan Fase 8.

48. **Production dipegang Section Editor** (EIC boleh membantu); peran Layout Editor bisa ditambah kelak tanpa mengubah tabel. Copyediting satu putaran persetujuan author: author menjawab sekali (`approved` atau `changes_requested`), perbaikan dikirim sekali ke SE, dan berkas perbaikan terlihat author. Copyediting hanya bisa ditutup setelah author menjawab.
49. **"Siap dijadwalkan" adalah turunan, bukan status:** minimal satu galley PDF, bahasa, dan lisensi terisi (`ProductionPanel::readiness()`, sama dengan `Submission::scopeReadyToSchedule`). DOI tidak wajib.
50. **Edisi:** volume + nomor + tahun unik per jurnal. Hanya `draft` dan `scheduled` yang bisa diubah; `published` dan `archived` terkunci. Menjadwalkan dan menerbitkan edisi mengubah semua artikelnya dalam satu transaksi dengan baris terkunci; edisi kosong, artikel tanpa galley, atau naskah tulisan EIC pelaku menolak seluruh edisi. Jadwal disimpan sebagai 00.00 WITA; penerbitan otomatis menunggu scheduler (Fase 9), sampai itu EIC menerbitkan manual. Satu artikel hanya di satu edisi.
51. **DOI dan Crossref:** pola `{prefix}/{singkatan}.{tahun}.{nomor urut}` dengan sufiks opaque dari `journals.doi_sequence` (dikunci); boleh diubah manual sebelum `registered`, dan isian manual wajib memakai prefix jurnal bila sudah diisi. Kredensial Crossref terenkripsi (cast `encrypted`), tersembunyi dari serialisasi, dan tidak pernah masuk tampilan atau log. Deposit lewat job antrean setelah transaksi terbit (`afterCommit`); kegagalan hanya menyimpan galat dan tidak membatalkan penerbitan; balasan sukses hanya berarti berkas diantrekan Crossref, jadi status tetap `pending` sampai `crossref:check-deposits` (tiap 10 menit) membaca hasil proses lewat `submissionDownload`: `Success` atau `Warning` menjadi `registered` untuk kiriman produksi dan `tested` (tidak terkunci) untuk kiriman uji, `Failure` menjadi `failed`, tanpa hasil selama 3 hari menjadi `failed`. Jurnal tanpa ISSN tidak dikirim (`failed`). EIC dapat mendaftarkan belakangan atau mengirim ulang artikel terbit berstatus `none`, `tested`, atau `failed`, sambil mengisi atau mengganti DOI-nya. Tanggal terbit di XML memakai tanggal terbit edisi dalam WITA. XML memuat abstrak (JATS) dan daftar pustaka (satu rujukan per baris, DOI yang tertulis ikut dikirim); halaman artikel menautkan DOI di daftar pustaka (`App\Support\ReferenceList`). Tanpa prefix atau kredensial, DOI dilewati tanpa galat.
52. **Aturan tampil publik satu pintu: `App\Services\PublicCatalog`.** Artikel tampil bila naskah `published`, edisinya `published`, dan jurnalnya `active`. Semua halaman publik, pencarian, sitasi, dan unduhan memakainya, sehingga draf, terjadwal, ditarik, jurnal arsip, dan jurnal lain tidak pernah lolos (404 untuk halaman dan unduhan). Galley hanya diunduh lewat controller dan hanya yang `is_public`; path S3 tidak pernah terbuka. Kebijakan akses `delayed_open_access` dan `subscription` ditunda (semua diperlakukan terbuka).
53. **Tampilan publik:** sampul edisi memakai sampul jurnal bila ada, kalau tidak digenerate otomatis dari nama jurnal (belum ada unggahan per edisi); diagram alur publikasi di beranda jurnal dinamis sejak Fase 8.5; sitasi APA memakai kata terakhir nama sebagai nama keluarga (sama dengan Crossref).
54. **Penghentian naskah (memperbarui keputusan 14 dan 16):** hanya EIC dan Admin Jurnal jurnal itu (bukan penulis naskah), hanya untuk naskah diterima yang belum terbit, alasan wajib (min 10 karakter). Hasilnya `withdrawn`; `Copyediting` yang belum selesai menjadi `cancelled`; artikel keluar dari edisi; log `terminated`; notifikasi ke author (dengan alasan), SE, dan Copy Editor. `SubmissionStatus::canBeWithdrawnByAuthor()` memisahkan penarikan author dari penghentian editor. Admin Jurnal tetap tanpa akses isi naskah; daftarnya (`/manage/accepted`) hanya memuat ID, judul, seksi, status, dan edisi. Retraksi artikel terbit di luar lingkup.
55. **Konten halaman jurnal berformat HTML (memperbarui 3C-1):** isi halaman, pengantar, dan pengumuman disimpan sebagai HTML yang dibersihkan `RichText` (bukan Markdown); Markdown lama dikonversi satu kali oleh migration (tidak bisa dibalik). Rata teks memakai kelas `ta-*`, bukan atribut `style` (dibuang sanitizer).
55a. **Pemeriksaan galley oleh author (memperbarui keputusan 48–49):** sebelum artikel bisa dijadwalkan, galley final dikirim ke author sekali; author menyetujui atau meminta perbaikan (catatan wajib), jawaban final. Perbaikan dikerjakan SE (author tidak mengunggah), tanpa putaran kedua. Galley terkunci selagi diperiksa dan setelah disetujui. Jawaban author wajib untuk "siap dijadwalkan" (`ProductionPanel::readiness`, `Submission::readyToSchedule`, `IssuePublisher`). Lihat tiket 23 Fase 8.
56. **Tanggal pengumuman dibatasi sebelum 2037-12-31** karena batas kolom TIMESTAMP MySQL (2038); isian `datetime-local` dibaca sebagai WITA dan disimpan UTC.
57. **Email notifikasi:** semua email berasal dari notifikasi in-app (satu titik di model `UserNotification`), hanya jenis yang meminta tindakan; tanpa preferensi pengguna. Isi email tidak pernah lebih banyak daripada notifikasinya (alasan perpanjangan tidak ikut, reviewer tidak melihat identitas author).
58. **Penegakan tenggat hanya satu:** hanya undangan reviewer yang lewat `response_due_at` yang dibatalkan otomatis. Tenggat lain hanya memicu pengingat dan label terlambat; naskah tidak pernah ditolak, dibatalkan, atau dimajukan otomatis, dan author tetap boleh mengirim revisi sesudah tenggat (melengkapi keputusan 42).
59. **Pengingat:** `overdue_reminder_every_days = 0` berarti satu pengingat terlambat saja (tidak diulang); `reminder_days_before = 0` mematikan pengingat sebelum tenggat; tahap nonaktif tidak memicu pengingat. Perpanjangan memulai hitungan baru karena dedup berkunci pada `due_at`.
60. **Perpanjangan tenggat:** SE bertugas atau EIC; `max_extension_days` tahap berlaku sebagai batas sekali perpanjang (kosong = tanpa batas, 0 = tidak boleh); tanggal diakhiri 23.59 menurut zona waktu aplikasi seperti penugasan copyediting. Perpanjangan review menggeser tenggat tahap naskah ke tenggat reviewer terdekat yang masih berjalan.
61. **Pergantian Section Editor:** EIC dan Admin Jurnal (bukan penulis naskah), naskah punya SE dan belum berstatus akhir; kandidat dari `Section::assignableEditors()` minus SE sekarang dan penulis/co-author. Admin Jurnal tidak membuka isi naskah (halaman Penugasan Editor hanya identitas, status, SE).
62. **Penerbitan otomatis (memperbarui keputusan 50):** scheduler menerbitkan edisi `scheduled` yang tanggalnya tiba lewat jalur `IssuePublisher::publish` yang sama dengan tombol manual, tanpa pelaku (Sistem); pemeriksaan "naskah tulisan EIC pelaku" dilewati karena sudah diperiksa saat penjadwalan.
63. **Draft terbengkalai:** idle diukur dari perubahan data atau unggahan berkas terakhir; penghapusan selalu didahului peringatan penuh. Penanda peringatan (`draft_warned_at`) ditulis lewat query builder agar tidak menggeser `updated_at`.
64. **Kebijakan jurnal tetap:** semua jurnal open access (PDF artikel terbit bebas diunduh) dan double blind. Pilihan `single_blind`, `open`, `delayed_open_access`, `subscription` ditutup sampai perilakunya benar-benar diterapkan; data lama dengan nilai itu tetap diperlakukan double blind dan open access.
65. **Edit lewat detail:** halaman pengelolaan Admin Sistem dibuka sebagai detail hanya baca; perubahan lewat tombol Edit yang membuka panel samping (isian panjang atau editor) atau modal (isian pendek). Aksi langsung seperti peran dan tautan reset password tetap di halaman detail. Form Tambah jurnal tetap halaman penuh.

66. **Lisensi dan hak cipta artikel (memperbarui keputusan 49):** lisensi dan pemegang hak cipta ditetapkan jurnal (satu per jurnal) dan disetujui author di langkah Persyaratan; author yang tidak setuju tidak bisa mengirim. Keduanya disalin ke naskah sehingga perubahan pengaturan jurnal tidak mengubah naskah terkirim atau artikel terbit. Lisensi tersetujui tidak bisa diganti SE di production dan dikirim ke Crossref. Pengecualian per naskah (EIC dengan alasan, riwayat, dan notifikasi author) dan formulir bertanda tangan sengaja tidak dibuat.
67. **Persetujuan Kebijakan Privasi:** baru diminta setelah Admin Sistem mengaktifkan halaman Kebijakan Privasi; versi = `site_pages.effective_at`, diperbarui hanya bila Admin Sistem memintanya (bukan setiap kali teks diubah). Tanpa persetujuan, area login tidak dapat dipakai (hanya bisa keluar). Hanya persetujuan terakhir yang disimpan.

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
docker compose exec app php artisan db:seed --class=DemoDataSeeder   # data demo dasbor
docker compose exec app php artisan test --compact                    # semua tes (DB ojs_testing)
docker compose exec app php artisan test --compact --filter=nama      # tes tertentu
docker compose exec app vendor/bin/pint --dirty --format agent         # rapikan kode PHP yang diubah
docker compose exec app php artisan reminders:send-deadline            # pengingat tenggat (terjadwal tiap jam)
docker compose exec app php artisan reviews:cancel-expired-invitations # batalkan undangan kedaluwarsa (tiap jam)
docker compose exec app php artisan issues:publish-due                  # terbitkan edisi terjadwal yang jatuh tempo (tiap jam)
docker compose exec app php artisan drafts:cleanup                     # peringatan dan hapus draft terbengkalai (harian 02.00)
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
| `Table 'ojs.user_notifications' doesn't exist` | Migration diubah (skema v3.0), database dev masih skema lama | `migrate:fresh --seed` lalu `db:seed --class=DemoDataSeeder` |
| Tes gagal `Unknown database 'ojs_testing'` | Volume MySQL dibuat sebelum skrip `docker/mysql/init` ada | Buat manual: `CREATE DATABASE ojs_testing` dan beri hak ke user aplikasi, atau hapus volume MySQL |
| `Unknown column 'keywords'` / `Column not found` pada `submissions` | Skema v3.1 menambah `keywords`, database dev masih skema lama | `migrate:fresh --seed` lalu `db:seed --class=DemoDataSeeder` |
| Tampilan berantakan: tanpa padding/gap, sampul melebar, grid 1 kolom, `line-clamp` tidak jalan | Vite di Docker (drive Windows) tidak mendeteksi file Blade baru, sehingga Tailwind tidak membuat CSS untuk kelas baru | `docker compose restart node` lalu hard refresh. Lakukan setiap selesai menambah file Blade baru |

---

## 9. Backlog / pertanyaan terbuka

- **Lisensi, ditunda:** pengecualian lisensi per naskah bila ada jurnal yang butuh (EIC dengan alasan wajib, riwayat naskah, notifikasi author); formulir *License to Publish* bertanda tangan tidak direncanakan karena semua jurnal open access dan persetujuan tercatat di naskah.
- Desain dasbor 7 peran dirancang oleh asisten mengikuti pola UI (lihat `docs/UI.md`). Perlu ditinjau pengguna di Fase 2B.
- Halaman statis (Tentang, Legalitas, Akreditasi): konten dari mana? Sementara tautan `#`.
- Logo asli: letakkan di `public/images/logo.svg`.
- Pembayaran/APC: tidak ada di lingkup saat ini.
- Direktori Jurnal (Admin Sistem) belum punya tautan ke `/j/{slug}/manage`; saat ini URL diketik manual.
- Di halaman Kelola, sidebar Admin Sistem masih menampilkan menu Admin Sistem, bukan menu Kelola.
- Uji concurrency sungguhan untuk aturan Admin Sistem terakhir (saat ini disimulasikan di tes service).
- Berkas S3 jurnal tidak dibersihkan bila jurnal dihapus (saat ini jurnal tidak bisa dihapus, hanya diarsipkan). Tambahkan pembersihan bila fitur hapus jurnal dibuat.
- Foto profil pengguna bisa memakai pola unggah 3C-2 (belum dikerjakan).
- Konfirmasi pengiriman naskah ke author lewat email belum ada (tidak termasuk jenis email yang disepakati di Fase 9).
- Co-author hanya dicatat (tanpa akses, tanpa undangan, peran kontributor hanya `author`). Perlu akses atau peran translator/contributor di fase berikutnya?
- Perkiraan waktu tahap di progres naskah author (setelah Fase 9). Saat ini author hanya melihat tenggat revisi dan tenggat screening di layar sukses; tenggat tahap internal (`submissions.due_at`) sengaja tidak ditampilkan karena target internal jurnal dan belum ditegakkan. Bila dibuat: hanya tahap berjalan yang ditunggu author (screening, keputusan), berlabel "perkiraan", tanpa badge terlambat, tidak untuk tahap review.
- Peran contributor selain penulis, mis. **translator**: UI Metadata sudah memakai istilah "contributor" (tombol "Tambah contributor"), tetapi data masih hanya `author`. Perlu jenis/peran contributor per orang, tampilan di artikel/XML (Crossref), dan penyesuaian teks panel "Penulis".
- `DemoDataSeeder` mengisi penulis dan galley untuk artikel terbit Fase 8, tetapi naskah demo Fase 5-7 masih belum punya penulis, berkas, kata kunci, dan log lengkap (detail naskah demo tampil "Belum ada penulis/berkas").
- `JournalTemplate::storeUpload` (3C-2) masih memakai ekstensi dari klien untuk nama berkas S3, sedangkan berkas naskah memakai ekstensi hasil deteksi isi; seragamkan.
- Mengubah daftar penulis memuat ulang halaman Metadata sehingga isian yang belum disimpan hilang; pertimbangkan simpan otomatis.
- Uji konkurensi sungguhan untuk kirim dan tarik naskah (saat ini dilindungi `lockForUpdate`, diuji berurutan).
- Refaktor `DatabaseSeeder` agar memakai `JournalProvisioner` (logika bawaan jurnal masih duplikat).
- Tidak ada jalur untuk EIC tunggal yang menulis naskah di jurnalnya sendiri (naskah menunggu EIC lain). Perlu kebijakan darurat (mis. Admin Jurnal menambah EIC)?
- Uji konkurensi sungguhan untuk keputusan screening (saat ini dilindungi `lockForUpdate`, diuji berurutan).
- Tampilan halaman Fase 5, 6, dan 7 (antrean, detail, panel Reviewer, Menunggu Keputusan, form keputusan, blok Keputusan author, form kirim revisi, pemeriksaan revisi, ronde per Reviewer, Undangan, Review Berjalan, form kirim/ubah review, lampiran, riwayat versi, dasbor SE dan Reviewer) belum dilihat di browser; `docker compose restart node` bila CSS tidak terbentuk.
- `single_blind` dan `open` belum diimplementasikan penuh (kini sama dengan `double_blind`, ada tes yang menyatakannya).
- Anonimitas berkas: nama berkas, judul, atau abstrak bisa menyingkap author; metadata dokumen (properti file) tidak dibersihkan. Pertimbangkan penamaan berkas netral untuk reviewer dan pembersihan metadata.
- Reviewer hanya dipilih dari akun yang sudah berperan Reviewer di jurnal; belum ada undangan lewat email untuk akun baru dan pencocokan keahlian.
- Tahap naskah tidak kembali ke `reviewer_response` bila reviewer yang sudah menerima kemudian dibatalkan.
- Lampiran review diunggah satu berkas per permintaan (batas unggah 55 MB); unggah banyak berkas sekaligus belum ada.
- Objek S3 lampiran review yang dihapus setelah review dikirim tidak pernah dibersihkan (sengaja, untuk riwayat); pertimbangkan kebijakan retensi.
- Uji konkurensi sungguhan untuk undangan, jawaban, dan kirim/ubah review (saat ini dilindungi `lockForUpdate`, diuji berurutan).
- Undangan otomatis ronde ulang langsung berstatus `invited` dan langsung dinotifikasi; SE belum bisa menyusun ulang reviewer sebelum mereka diberi tahu (perlu status "draf undangan").
- Rekomendasi SE final; belum ada jalan bagi EIC untuk mengembalikan naskah ke SE bila rekomendasinya perlu diganti.
- Revisi hanya satu naskah utama per putaran; belum ada perbandingan otomatis antar versi (SE membandingkan sendiri).
- Nama berkas revisi dari author terlihat reviewer ronde ulang; sama dengan catatan anonimitas berkas di atas.
- Pergantian EIC/Admin Jurnal untuk keputusan yang salah (pembatalan keputusan, banding author) belum ada.
- Uji konkurensi sungguhan untuk rekomendasi, keputusan, kirim revisi, dan pemeriksaan revisi (dilindungi `lockForUpdate`, diuji berurutan).
- Berkas revisi pada data demo hanya berkas teks kecil; unduhan 404 bila S3 belum siap saat seeder dijalankan.
- **Fase 8, ditunda ke fase atau pekerjaan berikutnya:** peran Layout Editor/Proofreader terpisah dan putaran copyediting lebih dari satu; DOI ke registrar lain, dan pembaruan metadata DOI setelah terdaftar; kebijakan akses `delayed_open_access` dan `subscription` untuk unduhan (cukup tambah cek di `ArticleController::download`); retraksi atau koreksi artikel terbit dan mengeluarkan artikel dari edisi terbit.
- **Fase 9, ditunda:** preferensi email per pengguna (mematikan jenis tertentu), email konfirmasi pengiriman naskah, ringkasan (digest) email, perpanjangan `response_due_at` undangan reviewer, dan perkiraan waktu tahap di progres author.
- Fase 9: dua reviewer dengan tenggat identik di naskah yang sama berbagi satu pengingat terlambat untuk SE (dedup berkunci naskah, penerima, tahap, tenggat); pengingat untuk fase copyediting "menunggu author" tidak ada.
- Fase 9: produksi memakai AWS SES; verifikasi domain pengirim (SPF/DKIM) dan pantau bounce/komplain di Fase 10. Container `queue` dan `scheduler` wajib berjalan di produksi.
- Tampilan Fase 9 (tombol Perpanjang, modal, halaman Penugasan Editor, peringatan edisi tertunda, filter terlambat, email) belum dilihat di browser; cek isi email di Mailpit (`localhost:8025`).
- Uji konkurensi sungguhan untuk perpanjangan, pergantian SE, dan penerbitan otomatis (dilindungi `lockForUpdate`, diuji berurutan).
- Publik, lanjutan: unggah sampul per edisi (kini digenerate); halaman "Lihat Semua Artikel" dan navbar mockup (Editorial Team, Issue, Announcements); halaman statis jurnal di luar Halaman Jurnal; pencarian fulltext atau mesin pencari eksternal (kini `LIKE`); OAI-PMH, RSS, sitemap, JSON-LD, dan `citation_reference` terstruktur; metrik unduhan dan sitasi.
- Nama penulis disimpan sebagai satu kolom `author_name`: pemecahan nama keluarga (kata terakhir) salah untuk nama berkeluarga dua kata, di Crossref dan sitasi. Pertimbangkan kolom nama depan dan keluarga terpisah (satu paket dengan peran contributor).
- Admin Jurnal hanya bisa menghentikan naskah; bila perlu mengawasi alur editorial, beri pandangan status dan tenggat tanpa isi naskah dan review.
- Kartu dasbor "Siap Dijadwalkan" belum ada (daftarnya hanya per edisi). Penjaga hak akses bersama (Assigner, Closer, Policy) dan efisiensi rantai Policy ditunda dari code review 8A.
- Tampilan halaman Fase 8 (tab Copyediting dan Produksi, edisi, Crossref, beranda jurnal, arsip, edisi, artikel, Kutip, pencarian, Naskah Diterima) belum dilihat di browser; `docker compose restart node` bila CSS tidak terbentuk. Tombol Salin APA (clipboard) hanya bisa diuji di browser.
- Uji konkurensi sungguhan untuk penerbitan edisi, deposit DOI, penghentian, dan kirim hasil sunting (dilindungi `lockForUpdate`, diuji berurutan).
