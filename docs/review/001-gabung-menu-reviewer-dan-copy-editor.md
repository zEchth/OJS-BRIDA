# 001 — Review: gabung menu Reviewer dan Copy Editor

- Commit: `f695733` (Gabungkan menu Reviewer menjadi Review dan menu Copy Editor menjadi Copyediting dengan tab)
- Tanggal: 2026-11-18
- Cara: `/code-review high` atas `HEAD~1..HEAD`
- Catatan: temuan belum diverifikasi dengan menjalankan test (`php` tidak tersedia saat review). Semua temuan
  berstatus **belum diperbaiki**.
- Lihat juga [002](002-review-35-commit-belum-push.md): review yang lebih luas; #2, #7, dan #10 di sini muncul
  lagi di sana (002 #4, #14, #15).
- Prioritas semua temuan: lihat [README](README.md).

## Regresi

### 1. Pesan flash hilang saat ganti peran ke Reviewer/Copy Editor

`app/Http/Controllers/DashboardController.php:42`

`ContextController::update` redirect ke `/dashboard` dengan status "Peran aktif diganti ke ...". `/dashboard`
kini redirect lagi ke `journal.review.invitations` atau `journal.copyediting.index`, sehingga flash sudah
kedaluwarsa dan alert di `layouts/app.blade.php` tidak tampil. Pesan dari `RegisterController` juga hilang.
Sebelumnya kedua peran ini merender dasbor langsung dan pesannya tampil.

**Usulan:** panggil `$request->session()->reflash()` sebelum redirect.

### 2. Jurnal nonaktif membuat Reviewer/Copy Editor kena 404

`app/Http/Controllers/DashboardController.php:46`

Tujuan redirect berada di balik middleware `journal`, yang `abort_unless($journal->isActive())` dengan 404.
Reviewer yang satu-satunya penugasan aktifnya ada di jurnal suspended/belum aktif langsung kena 404 setelah
login. Dasbor yang dihapus dulu tetap tampil apa pun status jurnalnya. Copy Editor mengalami hal yang sama.

### 3. Tab "Selesai" bentrok dengan filter

`resources/views/copyeditor/index.blade.php:12`

Tab Selesai hanyalah `filter=completed`, jadi di tab itu:

- dropdown filter masih menampilkan "Selesai" terpilih dan menawarkan "Dikerjakan"/"Terlambat"; memilihnya
  diam-diam pindah ke tab Penugasan;
- chip "Filter: Selesai" dan tautan "hapus filter" tampil; menghapusnya pindah ke tab Penugasan;
- bila kosong, muncul "Tidak ada tugas yang cocok — Coba ubah atau hapus filter", bukan empty state biasa.

Di tab Penugasan, memilih "Selesai" di dropdown juga berpindah tab.

## Test yang bisa lolos walau fitur rusak

### 4. Cek tab Penugasan aktif tertipu sidebar

`tests/Feature/CopyEditor/CopyeditTaskTest.php:337`

`assertSeeInOrder(['href="'.$tasksTab.'"', 'aria-current="page"', 'Penugasan'])` sudah terpenuhi oleh item
sidebar "Copyediting" (URL sama, `aria-current="page"`, muncul lebih dulu di DOM). Test tetap hijau meski
`x-copy-editor-tabs` salah menandai tab aktif atau tidak merender tab sama sekali.

### 5. Cek angka badge tertipu nama class

`tests/Feature/Editorial/ReviewDashboardsTest.php:198`

`assertSeeInOrder(['Undangan', '3', 'Berjalan', '1', 'Riwayat'])` mencocokkan digit tunggal yang juga ada di
class seperti `py-3`. Hapus span badge dari `reviewer-tabs.blade.php` dan test tetap lolos.

**Usulan:** assert markup badge, misalnya `'>3</span>'`.

## Kebersihan kode dan desain

### 6. Fallback diam-diam ke halaman Copy Editor

`app/Http/Controllers/DashboardController.php:46`

`return` terakhir tanpa syarat mengirim peran apa pun yang tidak tertangani ke `journal.copyediting.index`
(lalu 403 dari `role:copy_editor`). `DashboardData::build()` yang dihapus memakai `match` dan gagal dengan
jelas. **Usulan:** ganti tujuh blok `if` dengan satu `match ($slug)` plus `default` eksplisit.

### 7. Elemen kelima `filter` di Navigation sudah mati

`app/Support/Navigation.php:61`

Satu-satunya pemakai (menu Copy Editor "Selesai") sudah dihapus, tetapi `array_pad` ke 5 dan merge filter di
baris 79 masih ada. **Usulan:** `array_pad($item, 4, null)` dan `route($routeName, $params)`.

### 8. Guard dan fallback stats yang tidak pernah berlaku

`resources/views/components/copy-editor-tabs.blade.php:11` (juga `reviewer-tabs`)

Satu-satunya pemanggil selalu mengirim `stats`, dan rutenya sudah `role:copy_editor`, jadi guard `hasRole`
dan `$stats ?? CopyEditorStats::for(...)` tidak pernah terpakai. `CopyEditorStats` juga mengulang aturan
filter assigned/in_progress/terlambat dari controller dalam query `DB::table` terpisah, sehingga bisa
menyimpang.

### 9. Markup tab nav terduplikasi

`resources/views/components/reviewer-tabs.blade.php:16`

Markup nav hampir sama persis dengan `section-editor-submission-tabs`, `eic-submission-tabs`, dan
`content-tabs` (kini sekitar lima salinan: class anchor, logika `aria-current`, span badge). **Usulan:**
komponen generik `x-tab-nav` yang menerima `[key => [label, url, count]]`.

### 10. Query COUNT tambahan di setiap tab Reviewer

`app/Support/ReviewerQueueCounts.php:19`

Setiap halaman tab Reviewer menjalankan empat COUNT tambahan dengan `whereHas` bersarang (dua di
`ReviewerQueueCounts`, dua di `ReviewerStats`). Di tab Undangan dan Berjalan (tanpa filter mendekati),
paginator sudah menghitung himpunan `liveFor` yang sama. **Usulan:** satu query dikelompokkan per
`reviews.status`, atau pakai total paginator.
