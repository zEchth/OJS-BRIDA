# 002 — Review: 35 commit `origin/main..HEAD`

- Rentang: `origin/main..HEAD` (35 commit, sampai `f695733`)
- Tanggal: 2026-11-18
- Cara: `/code-review high --max-findings all`, dibatasi ke `app`, `routes`, `resources/views`, `database`,
  `tests`, `config` (`config` tidak berubah)
- Catatan: review mencakup perubahan di rentang commit ini, bukan seluruh basis kode. Tidak ada verify pass dan
  test tidak dijalankan, jadi sebagian temuan mungkin tidak terbukti. Semua temuan berstatus **belum
  diperbaiki**.
- Temuan yang sudah ada di [001](001-gabung-menu-reviewer-dan-copy-editor.md) ditandai dan tidak diulang
  detailnya.
- Prioritas semua temuan: lihat [README](README.md).

## Bug

### 1. Upload file terbawa ke item berikutnya

`resources/views/components/file-upload.blade.php:27`

Bila `existingBind` dan `resetOn` dipakai bersamaan, komponen menulis dua atribut `x-effect` di elemen yang
sama. Browser hanya memakai yang pertama, jadi `reset()` tidak pernah jalan.

Skenario: di Tim Editorial, pilih foto untuk anggota A, batalkan panel, lalu buka anggota B. File masih ada di
daftar dan di input file, sehingga menyimpan B mengunggah foto A ke B. Sama halnya di panel template dan cover
pengumuman. `FileUploadComponentTest` hanya mengecek kedua string ada di HTML, jadi tidak menangkapnya.

### 2. Panel staf tertutup setelah error validasi

`app/Http/Controllers/Admin/AssignmentController.php:42`

`$request->validate()` di `storeForJournal` redirect tanpa flash `staff_panel`. Admin yang mengirim Tambah
staf tanpa peran atau dengan email salah melihat panel tertutup; pesan error ada di dalam panel yang
tersembunyi, sehingga seolah tidak terjadi apa-apa.

### 3. Foto profil lama terhapus bila upload gagal

`app/Http/Controllers/SettingsController.php:59`

Disk s3 memakai `'throw' => false`. Bila penulisan gagal, `storeAs` mengembalikan `false`, `?: null` membuat
`photo_path` null, lalu foto lama dihapus karena berbeda dari path baru. Pengguna kehilangan foto tanpa pesan
error. `EditorialTeamController::storePhoto` sudah menangani kasus ini dengan membiarkan foto lama.

### 4. Reviewer/Copy Editor kena 404 di jurnal nonaktif

Sama dengan [001 #2](001-gabung-menu-reviewer-dan-copy-editor.md#2-jurnal-nonaktif-membuat-reviewercopy-editor-kena-404).
Tambahan: `ActiveContext::resolve` tidak menyaring penugasan berdasarkan status jurnal, jadi jurnal
`archived` dan `pending_config` juga terkena.

### 5. Panel staf jurnal baru kosong bila jurnal tidak di halaman 1

`app/Http/Controllers/Admin/JournalController.php:71`

Setelah membuat jurnal, pengguna diarahkan ke halaman 1 indeks (urut nama, 10 per halaman) dengan
`staff_panel`. Dengan 10 jurnal atau lebih, jurnal baru seperti "Zeta Journal" tidak ada di halaman 1:
judul panel kosong, tidak ada daftar staf, dan badge EIC/Journal Manager hilang. Ajakan menugaskan Journal
Admin dan EIC jadi tidak berguna.

### 6. Pesan validasi password email tidak pernah tampil

`app/Http/Controllers/SettingsController.php:41`

Key pesan kustom `current_password.required`, padahal field-nya `email_password`. Pengguna melihat pesan
bawaan Laravel, bukan "Masukkan password Anda untuk mengganti email."

### 7. Ganti email tanpa verifikasi

`app/Http/Controllers/SettingsController.php:32`

Email login bisa diganti ke alamat apa pun yang belum dipakai tanpa konfirmasi kepemilikan, dan
`email_verified_at` tidak direset. Salah ketik (`gmial.com`) membuat link reset password terkirim ke alamat
salah dan akun bisa tidak terpulihkan, sementara akun tetap tampak terverifikasi.

### 8. Respons 304 avatar tetap mengunduh dari S3

`app/Http/Controllers/SettingsController.php:83`

`isNotModified()` mengubah status menjadi 304, tetapi `Storage::response` adalah `StreamedResponse` yang
callback-nya tetap jalan: file tetap dibaca dari S3 dan dikirim sebagai body. `disk->exists()` sebelumnya
menambah satu request S3 lagi di setiap muat halaman.

### 9. `User::photoUrl()` selalu foto pengguna yang login

`app/Models/User.php:54`

Method ini mengabaikan user yang dipanggil dan selalu mengembalikan `settings.photo`. Bila dipakai untuk user
lain (detail user admin, daftar staf, panel tim), semua orang akan tampil dengan foto si penampil.
**Usulan:** route per user dengan otorisasi, atau ganti nama agar jelas hanya untuk user saat ini.

### 10. Tiga field upload `name="file"` di satu form revisi

`resources/views/author/partials/revision-form.blade.php:29`

Id `file`, `file-zone`, `file-error` terduplikasi dan `@error('file')` tampil di ketiganya. Error ukuran file
tracked-changes muncul di bawah naskah, tracked-changes, dan file pendukung sekaligus; label kedua dan ketiga
memfokuskan zona pertama.

### 11. `aria-labelledby` modal rusak

`resources/views/components/form-modal.blade.php:12`

`titleId` dibangun dari `$model`, yang kini bisa berupa ekspresi seperti `roleEditing !== null`. Hasilnya
`aria-labelledby="roleEditing !== null-modal-d41d8c"` (spasi dan `!`, id sama untuk setiap modal dengan
action kosong), sehingga pembaca layar mengumumkan dialog tanpa nama.

### 12. `autocomplete="off"` dipindah ke `<div>`

`resources/views/manage/crossref.blade.php:41`

Di `<div>` atribut ini tidak berefek. Browser bisa mengisi username situs yang tersimpan ke field username
Crossref, dan menyimpan form menimpa `crossref_username` tanpa disadari.

## Kebersihan kode dan desain

### 13. Format ukuran file disalin 13 kali

`resources/views/editorial/partials/thread-review.blade.php:39` (juga `author/partials/revisions.blade.php:26`,
`revision-form.blade.php:7`)

Formatter byte ke MB/KB ditempel inline di sekitar 13 view dan sudah mulai berbeda-beda. **Usulan:** satu
helper, misalnya accessor `SubmissionFile` atau fungsi support.

### 14. Elemen kelima `filter` di Navigation mati

Sama dengan [001 #7](001-gabung-menu-reviewer-dan-copy-editor.md#7-elemen-kelima-filter-di-navigation-sudah-mati).

### 15. Query COUNT berlebih di komponen tab

`resources/views/components/reviewer-tabs.blade.php:21`

Memperluas [001 #10](001-gabung-menu-reviewer-dan-copy-editor.md#10-query-count-tambahan-di-setiap-tab-reviewer):
selain Reviewer, `CopyEditorStats` dan `EicQueueCounts` juga menjalankan 3–4 COUNT terpisah yang bisa
digabung dengan satu query `GROUP BY status`, atau memakai total paginator untuk tab aktif.

### 16. Docblock `contributions()` salah tempat

`app/Models/User.php:52`

`photoUrl()` dan `initial()` disisipkan di antara `contributions()` dan docblock-nya. Docblock "Keikutsertaan
sebagai penulis" kini menggantung di atas docblock `photoUrl`, dan `contributions()` tidak punya docblock.

### 17. Dua statement `@php` dalam satu baris

`resources/views/admin/journals/index.blade.php:110`

`$manager = ...` dan `$issn = ...` ada di satu baris, dipisah deretan spasi panjang. Mudah terlewat dan rawan
rusak saat diedit.

### 18. Komentar inline untuk logika biasa

`database/seeders/DemoDataSeeder.php:70`

Komentar `//` baru untuk reset field review biasa, bertentangan dengan CLAUDE.md: "Prefer PHPDoc blocks over
inline comments. Only add inline comments for exceptionally complex logic."

### 19. Redirect `/settings/password` memakai path hardcode

`routes/web.php:174`

Redirect lama menulis `'/settings/profile'` langsung, bertentangan dengan CLAUDE.md yang menyarankan named
route. **Usulan:** `Route::get('/password', fn () => redirect()->route('settings.profile'))`.
