Status: resolved

# Spec: Fase 3D — Hardening (isolasi jurnal, otorisasi, tes, perapian skema)

Dikerjakan sebelum Fase 3C-2 (template & sampul) dan Fase 4 (wizard Kirim Naskah).

## Problem Statement

Fondasi multi-jurnal OJS BRIDA (Fase 1–3C-1) sudah berjalan, tetapi keamanan dan konsistensinya masih bergantung pada disiplin manual:

- Pemisahan data antar-jurnal dijaga oleh cek `journal_id` yang ditulis ulang di tiap controller. Di Fase 4–8 jumlah model per jurnal (naskah, review, berkas, copyediting, edisi) akan berlipat. Satu cek yang terlupa membuat staf jurnal A bisa membuka data jurnal B hanya dengan mengganti ID di URL.
- Otorisasi bisa ikut terpengaruh "peran aktif" yang tersimpan di sesi. Peran itu berpindah otomatis saat pengguna membuka halaman jurnal, sehingga hasil cek akses bisa tidak terduga bagi pengguna yang punya banyak peran.
- Pengguna yang dinonaktifkan saat sedang login masih bisa memakai dasbor, pengaturan, dan notifikasi sampai sesinya habis.
- Admin Sistem tidak bisa membuka pengaturan jurnal yang belum punya Admin Jurnal, padahal justru Admin Sistem yang perlu menyiapkan jurnal baru.
- Belum ada tes otomatis sama sekali. Semua verifikasi dilakukan manual lewat akun uji.
- Skema punya beberapa jebakan yang lebih murah diperbaiki sekarang, saat aplikasi belum pernah di-deploy:
  - nama tabel `notifications` bentrok dengan notifikasi bawaan Laravel;
  - migration tambalan timestamp;
  - konsistensi `journal_id` antara naskah dan seksi/jenis naskah belum dijamin database;
  - tidak ada catatan isi persyaratan pengiriman yang disetujui author;
  - log naskah tidak bisa menyimpan data terstruktur.
- Aturan "minimal satu Admin Sistem aktif" bisa dilanggar jika dua admin saling mencabut peran secara bersamaan.
- Jurnal bisa diarsipkan meski masih ada naskah dalam proses, sehingga editor dan reviewer jurnal itu langsung terkunci.
- Aturan penarikan naskah tidak konsisten: author tidak bisa menarik naskah yang sedang menunggu keputusan atau yang revisinya sudah dikirim.

## Solution

Dari sudut pandang pengguna, tidak ada fitur baru yang terlihat. Yang berubah adalah jaminan perilaku:

- Setiap URL `/j/{slug}/...` hanya bisa mengakses data milik jurnal itu. ID dari jurnal lain menghasilkan 404.
- Hak akses ditentukan oleh jurnal di URL dan **semua** peran aktif pengguna di jurnal tersebut. Peran aktif di sesi hanya memengaruhi tampilan (sidebar dan isi dasbor).
- Akun yang dinonaktifkan langsung keluar pada request berikutnya, dengan pesan yang jelas.
- Admin Sistem bisa membuka area Kelola (`/manage`) jurnal mana pun, termasuk yang berstatus `pending_config`. Area editorial, reviewer, dan copy editor tetap tertutup bagi Admin Sistem kecuali ia memang punya peran tersebut di jurnal itu.
- Jurnal tidak bisa diarsipkan selama masih punya naskah berjalan. Admin Sistem diberi tahu jumlah naskahnya.
- Author bisa menarik naskah di semua status sebelum naskah diterima.
- Sistem selalu menyisakan minimal satu Admin Sistem aktif, juga saat ada aksi yang terjadi bersamaan.
- Rangkaian tes otomatis menjaga semua jaminan di atas agar tidak rusak di fase berikutnya.

## User Stories

### Isolasi jurnal
1. Sebagai Admin Jurnal jurnal A, saya ingin mendapat 404 saat membuka seksi milik jurnal B lewat URL jurnal A, supaya data jurnal lain tidak bisa saya lihat atau ubah.
2. Sebagai Admin Jurnal jurnal A, saya ingin mendapat 404 saat mengubah atau menghapus jenis naskah milik jurnal B lewat URL jurnal A, supaya konfigurasi jurnal lain aman.
3. Sebagai Admin Jurnal jurnal A, saya ingin mendapat 404 saat membuka halaman Quick Menu jurnal B lewat URL jurnal A, supaya konten jurnal lain tidak bocor.
4. Sebagai Admin Jurnal jurnal A, saya ingin mendapat 404 saat mengubah, memindahkan, atau menghapus butir persyaratan pengiriman jurnal B, supaya checklist jurnal lain tidak terganggu.
5. Sebagai Admin Jurnal jurnal A, saya ingin tidak bisa menyetujui, menolak, mengaktifkan, menonaktifkan, atau menghapus penugasan peran di jurnal B, supaya anggota jurnal lain di luar kewenangan saya.
6. Sebagai Admin Jurnal, saya ingin hanya bisa menugaskan Section Editor yang punya peran Section Editor aktif di jurnal saya ke seksi jurnal saya, supaya penugasan lintas jurnal tidak terjadi.
7. Sebagai pengembang fase berikutnya, saya ingin setiap model baru yang terikat jurnal (naskah, review, berkas, copyediting, edisi) otomatis terlindungi oleh scoping route, supaya saya tidak perlu ingat menulis cek kepemilikan sendiri.
8. Sebagai pengguna anonim, saya ingin mendapat 404 untuk halaman publik jurnal yang belum aktif atau sudah diarsipkan, supaya jurnal yang belum siap tidak tampil.

### Otorisasi berbasis peran
9. Sebagai pengguna yang menjadi EIC sekaligus Reviewer di jurnal yang sama, saya ingin bisa membuka area editorial dan area reviewer tanpa harus mengganti peran aktif dulu, supaya hak akses saya tidak bergantung pada pilihan tampilan.
10. Sebagai pengguna dengan peran di beberapa jurnal, saya ingin hak akses saya di jurnal B tidak terpengaruh peran yang sedang aktif di sesi untuk jurnal A, supaya akses selalu bisa ditebak.
11. Sebagai pengguna yang punya peran di jurnal A saja, saya ingin mendapat 403 di area staf jurnal B, supaya batas kewenangan jelas.
12. Sebagai pengguna, saya ingin sidebar dan dasbor tetap mengikuti peran aktif yang saya pilih, supaya tampilan tidak berubah sendiri tanpa alasan.
13. Sebagai pengguna yang peran Author-nya masih `pending`, saya ingin diperlakukan sebagai belum punya peran itu, supaya persetujuan Admin Jurnal benar-benar berarti.
14. Sebagai pengguna yang penugasan perannya `inactive`, saya ingin tidak bisa memakai peran itu di mana pun, supaya pencabutan langsung berlaku.

### Admin Sistem di area Kelola
15. Sebagai Admin Sistem, saya ingin bisa membuka semua halaman Kelola jurnal mana pun (pengaturan, struktur, tenggat, anggota, halaman, persyaratan), supaya saya bisa menyiapkan jurnal baru sebelum Admin Jurnal-nya ditetapkan.
16. Sebagai Admin Sistem, saya ingin bisa membuka area Kelola jurnal berstatus `pending_config`, supaya jurnal bisa dikonfigurasi sebelum diaktifkan.
17. Sebagai Admin Sistem tanpa peran editorial, saya ingin mendapat 403 di area editorial, reviewer, dan copy editor sebuah jurnal, supaya kerahasiaan proses review tetap terjaga.
18. Sebagai Admin Sistem di area Anggota sebuah jurnal, saya ingin bisa mengelola peran yang boleh dikelola Admin Jurnal (EIC, Section Editor, Copy Editor, Reviewer, Author), supaya perilaku halaman itu konsisten.

### Akun nonaktif
19. Sebagai Admin Sistem, saya ingin pengguna yang saya nonaktifkan langsung keluar pada request berikutnya, supaya penonaktifan berlaku seketika.
20. Sebagai pengguna yang dinonaktifkan, saya ingin diarahkan ke halaman login dengan pesan bahwa akun saya dinonaktifkan, supaya saya tahu harus menghubungi admin.
21. Sebagai pengguna yang dinonaktifkan, saya ingin cookie "ingat saya" ikut tidak berlaku, supaya saya tidak masuk otomatis lagi.
22. Sebagai pengguna aktif, saya ingin tidak merasakan perubahan apa pun, supaya pengamanan ini tidak mengganggu.

### Admin Sistem minimal satu
23. Sebagai Admin Sistem, saya ingin sistem menolak pencabutan, penonaktifan peran, atau penonaktifan akun Admin Sistem terakhir yang aktif, supaya sistem tidak kehilangan pengelola.
24. Sebagai Admin Sistem, saya ingin aturan itu tetap berlaku saat dua admin saling mencabut di waktu bersamaan, supaya tidak ada celah race condition.
25. Sebagai Admin Sistem, saya ingin tidak bisa mencabut atau menonaktifkan peran Admin Sistem saya sendiri, supaya saya tidak mengunci diri sendiri.

### Pengarsipan jurnal
26. Sebagai Admin Sistem, saya ingin pengarsipan jurnal ditolak selama masih ada naskah berjalan, beserta jumlah naskahnya, supaya editor dan reviewer tidak terkunci di tengah proses.
27. Sebagai Admin Sistem, saya ingin aturan yang sama berlaku pada aksi massal di Direktori Jurnal, supaya tidak ada jalan pintas.
28. Sebagai Admin Sistem, saya ingin tetap bisa mengarsipkan jurnal yang hanya punya naskah draft atau naskah berstatus akhir, supaya jurnal yang sudah selesai bisa ditutup.

### Penarikan naskah
29. Sebagai Author, saya ingin bisa menarik naskah yang sedang menunggu keputusan EIC, supaya saya tidak terjebak menunggu bila saya memutuskan menarik naskah.
30. Sebagai Author, saya ingin bisa menarik naskah setelah mengirim revisi, supaya hak saya konsisten di semua tahap sebelum naskah diterima.
31. Sebagai EIC, saya ingin naskah yang sudah diterima (copyediting dan seterusnya) tidak bisa ditarik sendiri oleh author, supaya pekerjaan produksi tidak hilang sepihak.

### Integritas data
32. Sebagai Admin Jurnal, saya ingin database menolak naskah yang seksi atau jenis naskahnya berasal dari jurnal lain, supaya bug aplikasi pun tidak bisa merusak data.
33. Sebagai EIC, saya ingin tahu persis butir Persyaratan Pengiriman yang disetujui author saat mengirim naskah, meski checklist kemudian diubah, supaya ada bukti jika terjadi sengketa etika publikasi.
34. Sebagai Admin Jurnal, saya ingin riwayat penggantian Section Editor tercatat lengkap (editor lama dan editor baru), supaya jejak penanganan naskah bisa diaudit.
35. Sebagai Section Editor, saya ingin bisa mengundang kembali reviewer yang sebelumnya menolak atau yang undangannya dibatalkan di ronde yang sama, supaya kesalahan klik bisa diperbaiki.
36. Sebagai pengembang Fase 9, saya ingin tabel notifikasi in-app tidak bentrok dengan notifikasi bawaan Laravel, supaya channel mail dan channel kustom bisa dipakai bersama.

### Tes
37. Sebagai pengembang, saya ingin satu perintah untuk menjalankan seluruh tes di database MySQL terpisah, supaya data pengembangan tidak tersentuh.
38. Sebagai pengembang, saya ingin tes gagal setiap kali ada route jurnal yang membocorkan data jurnal lain, supaya regresi tertangkap sebelum dirilis.

## Implementation Decisions

### Isolasi tenant dan otorisasi
- Grup route `/j/{journal:slug}` memakai scoped bindings. Model anak di-resolve lewat relasi pada `Journal`, sehingga ID dari jurnal lain menghasilkan 404.
- `Journal` mendapat relasi yang namanya cocok dengan parameter route (seksi, jenis naskah, halaman, persyaratan, penugasan peran). Jika perlu, nama parameter route disesuaikan dengan nama relasi. Parameter yang bukan anak jurnal (misalnya pengguna pada penghapusan Section Editor dari seksi) dikecualikan dari scoping atau di-resolve lewat relasi seksi ke editor.
- Cek kepemilikan manual di controller Kelola dihapus.
- Aturan per peran yang lebih halus dari "milik jurnal ini" ditulis sebagai Policy per model. Contoh aturan semacam ini: hanya peran yang boleh dikelola Admin Jurnal, atau reviewer hanya boleh membuka review miliknya. Policy untuk model Fase 4+ dibuat bersama fasenya, tetapi polanya ditetapkan sekarang lewat model yang sudah ada (penugasan peran).
- Sumber kebenaran otorisasi adalah jurnal dari URL ditambah semua penugasan peran berstatus `active` milik pengguna di jurnal itu, ditambah peran system (Admin Sistem) bila relevan. Otorisasi tidak pernah membaca peran aktif di sesi.
- Peran aktif di sesi (ActiveContext) tetap ada, tetapi hanya untuk tampilan: sidebar, pilihan dasbor, dan pemilih jurnal/peran.
- Middleware `role` untuk grup Kelola menerima `journal_admin` dan `system_admin`. Area editorial, reviewer, dan copy editor tidak menerima `system_admin`.

### Akun nonaktif
- Middleware baru (alias `active`) dipasang di semua grup yang memakai `auth`. Jika `is_active` pengguna bernilai false, middleware melakukan logout, menghapus sesi, membuat token baru, lalu redirect ke login dengan pesan bahwa akun dinonaktifkan.
- Cek `is_active` di middleware `role` boleh dibiarkan sebagai pertahanan berlapis atau dihapus karena sudah dijamin middleware baru. Pilih salah satu dan konsisten.

### Admin Sistem minimal satu
- Operasi di RoleAssignmentService yang bisa mengurangi jumlah Admin Sistem aktif dibungkus transaksi database: menonaktifkan penugasan, menghapus penugasan, dan menonaktifkan akun. Baris penugasan Admin Sistem aktif dikunci (`lockForUpdate`) sebelum dihitung, sehingga dua operasi bersamaan diproses berurutan.
- Pesan error tetap disampaikan lewat DomainException seperti sekarang.

### Pengarsipan jurnal
- Perubahan status jurnal ke `archived`, baik satuan maupun lewat aksi massal, ditolak jika jurnal masih punya naskah dengan status yang termasuk `SubmissionStatus::active()`. Pesan error menyebutkan jumlah naskahnya.
- Aturan ini sebaiknya berada di satu tempat (service atau method model jurnal) yang dipanggil dari kedua jalur.

### Enum SubmissionStatus
- `Withdrawn` ditambahkan ke transisi yang diizinkan dari `awaiting_decision` dan `revision_submitted`.
- Status `in_copyediting` dan seterusnya tidak punya transisi `Withdrawn` untuk author. Penghentian oleh EIC atau Admin Jurnal setelah naskah diterima akan dirancang di Fase 8 dan tidak dibuat sekarang.
- `active()` dan `pipeline()` membangun daftarnya dari case enum, tidak lagi dari string yang ditulis ulang.

### Skema (aplikasi belum di-deploy, sehingga migration boleh diubah)
- Migration tambalan timestamp digabung ke migration pembuat tabel aslinya, lalu file tambalannya dihapus. Setelah Fase 10 (ada data produksi), setiap perubahan wajib berupa migration baru.
- Tabel `notifications` diganti nama menjadi `user_notifications`. Model `UserNotification` dan semua query mengikuti nama baru. Tabel `notifications` dengan skema Laravel tidak dibuat sekarang.
- `sections` dan `manuscript_types` mendapat UNIQUE(`id`, `journal_id`). `submissions` memakai FK komposit (`section_id`, `journal_id`) dan (`manuscript_type_id`, `journal_id`) yang menunjuk ke dua tabel tersebut. FK tunggal yang lama diganti. Validasi di aplikasi tetap menjadi lapisan pertama agar pesan errornya ramah.
- `submissions` mendapat kolom `requirements_snapshot` (JSON, nullable). Kolom ini berisi daftar butir persyaratan (teks dan status wajib) yang disetujui author, dan diisi bersamaan dengan `requirements_agreed_at` di Fase 4.
- `submission_logs` mendapat kolom `meta` (JSON, nullable) untuk data terstruktur, misalnya ID editor lama dan editor baru saat terjadi penggantian.
- `reviews` tetap memakai UNIQUE(`review_round_id`, `reviewer_id`). Undangan ulang di ronde yang sama dilakukan dengan mengaktifkan kembali baris lama (status kembali `invited`, waktu undangan diperbarui) dan dicatat di log naskah. Perilaku ini diimplementasikan di Fase 6. Di fase ini cukup dicatat sebagai keputusan di komentar `schema.sql`.
- `docs/schema.sql` diperbarui ke v3.0 dengan riwayat perubahan.
- Seeder dan DemoDataSeeder disesuaikan dengan perubahan skema, dan `migrate:fresh --seed` harus tetap berjalan.

### Dokumentasi
- `docs/Progress.md`: tambahkan baris Fase 3D di tabel status, poin keputusan desain baru (otorisasi tidak membaca sesi, scoped bindings wajib untuk model jurnal, Admin Sistem di area Kelola), dan perintah menjalankan tes.

## Testing Decisions

- **Prinsip:** tes hanya memeriksa perilaku yang terlihat dari luar, yaitu status respons HTTP, redirect, pesan, dan isi database sesudah request. Tes tidak memeriksa method privat, nama kelas, atau cara kerja internal. Tes harus tetap lulus jika implementasinya ditulis ulang dengan cara lain.
- **Framework:** Pest, menggantikan PHPUnit langsung. Pest tetap berjalan di atas PHPUnit 12 yang sudah terpasang.
- **Database tes:** MySQL `ojs_testing` di container `mysql` yang sama, memakai trait RefreshDatabase. SQLite in-memory tidak dipakai karena kode memakai fungsi khusus MySQL (`FIELD()`, `UPDATE` mentah, FK komposit). Konfigurasi tes diubah sesuai keputusan ini, dan database `ojs_testing` dibuat otomatis lewat skrip inisialisasi container atau langkah setup yang terdokumentasi.
- **Seam utama: request HTTP.** Tes bertindak sebagai pengguna tertentu, mengirim request ke route, lalu memeriksa respons dan database. Yang dicakup:
  - Isolasi tenant: untuk setiap route Kelola yang menerima ID model anak, ID dari jurnal lain menghasilkan 404.
  - Pengguna dengan peran di jurnal A mendapat 403 di area staf jurnal B.
  - Pengguna yang punya dua peran di jurnal yang sama bisa mengakses kedua area, apa pun peran aktif di sesinya.
  - Penugasan `pending` atau `inactive` tidak memberi akses.
  - Admin Sistem lolos di area Kelola (termasuk jurnal `pending_config`), tetapi mendapat 403 di area editorial, reviewer, dan copy editor.
  - Akun yang dinonaktifkan saat login: request berikutnya di-logout dan diarahkan ke login.
  - Aturan minimal satu Admin Sistem pada cabut peran, nonaktifkan peran, nonaktifkan akun, dan cabut milik sendiri.
  - Persetujuan dan penolakan peran oleh Admin Jurnal, termasuk notifikasi in-app yang tercipta.
  - Pengarsipan jurnal ditolak jika ada naskah berjalan, dan diizinkan jika hanya ada draft atau status akhir (satuan dan massal).
- **Seam kedua (sementara): enum SubmissionStatus.** Tes unit untuk `canTransitionTo` yang mencakup aturan withdraw. Tes ini dipindah ke seam HTTP saat endpoint withdraw dibuat di Fase 4.
- **Integritas skema:** satu tes memastikan database menolak naskah yang seksi atau jenis naskahnya berasal dari jurnal lain.
- **Race condition:** penguncian di transaksi tidak dites secara paralel karena tes paralel rapuh. Yang dites adalah perilaku berurutan, dan penguncian dijamin lewat review kode.
- **Factory:** buat factory untuk Journal, User, Role (atau seeding RoleSeeder di setup tes), UserJournalRole, Section, dan ManuscriptType agar tes ringkas.
- **Prior art:** belum ada tes di codebase (hanya ExampleTest bawaan). Tes Fase 3D menjadi pola untuk fase berikutnya.

## Out of Scope

- Endpoint withdraw, wizard Kirim Naskah, dan pengisian `requirements_snapshot` (Fase 4).
- Policy untuk Submission, Review, SubmissionFile, Copyediting, dan Issue. Policy dibuat bersama fasenya masing-masing dengan pola dari fase ini.
- Logika undangan ulang reviewer (Fase 6) dan pencatatan penggantian editor ke `submission_logs.meta` (Fase 5 dan 7). Fase ini hanya menyiapkan skemanya.
- Penghentian naskah oleh EIC atau Admin Jurnal setelah naskah diterima (Fase 8).
- Mode jurnal "diarsipkan tetapi naskah berjalan tetap bisa diselesaikan". Yang dipilih adalah menolak pengarsipan.
- Notifikasi ke Admin Jurnal saat ada permintaan peran baru (backlog Fase 9).
- Refaktor DatabaseSeeder agar memakai JournalProvisioner (tetap di backlog, kecuali dibutuhkan untuk perubahan skema).
- Template manuskrip dan sampul jurnal (Fase 3C-2, dikerjakan sesudah fase ini).
- CI pipeline.

## Further Notes

- Urutan kerja yang disarankan:
  1. Pasang Pest dan siapkan database tes.
  2. Rapikan skema (gabung migration, ganti nama tabel, FK komposit, kolom baru).
  3. Buat tes isolasi tenant (merah).
  4. Terapkan scoped bindings dan hapus cek manual (hijau).
  5. Buat middleware `active`.
  6. Beri akses Admin Sistem ke area Kelola.
  7. Tambahkan transaksi dan lock pada aturan Admin Sistem.
  8. Tambahkan aturan pengarsipan.
  9. Perbarui enum.
  10. Perbarui dokumentasi.
- Ingat catatan lingkungan di Progress: setelah menambah file Blade baru, jalankan `docker compose restart node`. Di Git Bash, pakai `MSYS_NO_PATHCONV=1`.
- Belum ada `GLOSSARY.md`. Istilah yang dipakai di sini (naskah, seksi, jenis naskah, penugasan peran, area Kelola, Quick Menu, Persyaratan Pengiriman) mengikuti `docs/Progress.md` dan UI. Ini kandidat yang baik untuk dibakukan lewat `/domain-modeling`.
