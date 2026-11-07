# 01: Antrean Screening untuk EIC

**What to build:** EIC membuka menu **Screening** di `/j/{slug}/editorial` dan melihat antrean naskah `submitted` di jurnalnya, diurutkan dari tenggat terdekat, dengan sisa waktu, penanda terlambat, pencarian (judul/ID), filter seksi dan filter terlambat, serta paginasi. Fondasi otorisasi editorial ikut dibangun: `SubmissionPolicy` diperluas dengan kemampuan EIC (berdasarkan peran EIC aktif di jurnal naskah, bukan peran sesi) tanpa mengubah aturan pemilik.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 1–8, 38–42; keputusan Policy dan Antarmuka).

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Placeholder area editorial diganti halaman Screening; menu sidebar EIC "Screening" aktif (menu "Penugasan Editor" dihapus/dilebur, "Menunggu Keputusan" tetap "segera").
- [x] Antrean hanya naskah `submitted` jurnal di URL; jurnal lain tidak bocor; ID naskah jurnal lain 404 (scoped bindings).
- [x] Daftar menampilkan BR-id, judul, author, seksi, jenis naskah, tanggal kirim, sisa waktu/terlambat; urut `due_at` terdekat (NULL terakhir).
- [x] Pencarian judul/ID, filter seksi, filter terlambat, paginasi.
- [x] 403 untuk Author, Section Editor, Admin Jurnal/Sistem tanpa peran EIC, EIC nonaktif; tamu diarahkan login.
- [x] Tes HTTP (Pest) untuk antrean, filter, isolasi jurnal, dan otorisasi per peran; Pint bersih.

## Comments

- Route `journal.editorial.screening` (`GET /j/{slug}/editorial/screening`, `Editorial\ScreeningController@index`) di dalam grup `role:eic`; `editorial.index` (placeholder) tetap untuk SE/Admin Jurnal. Menu "Penugasan Editor" dihapus dari sidebar EIC.
- `SubmissionPolicy::viewAsEditor` (EIC aktif di jurnal naskah, bukan draft); `view` milik pemilik tidak berubah (diuji). Dipakai tiket 02.
- Daftar lewat `$journal->submissions()` (terikat jurnal URL), urut `due_at` (NULL terakhir). ID seksi milik jurnal lain diabaikan.
- Tes baru: `tests/Feature/Editorial/ScreeningQueueTest.php` (19). Total 419 tes lulus; Pint bersih. Tampilan belum dilihat di browser (file Blade baru: jalankan `docker compose restart node`).
