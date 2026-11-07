# 01: Antrean Screening untuk EIC

**What to build:** EIC membuka menu **Screening** di `/j/{slug}/editorial` dan melihat antrean naskah `submitted` di jurnalnya, diurutkan dari tenggat terdekat, dengan sisa waktu, penanda terlambat, pencarian (judul/ID), filter seksi dan filter terlambat, serta paginasi. Fondasi otorisasi editorial ikut dibangun: `SubmissionPolicy` diperluas dengan kemampuan EIC (berdasarkan peran EIC aktif di jurnal naskah, bukan peran sesi) tanpa mengubah aturan pemilik.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 1–8, 38–42; keputusan Policy dan Antarmuka).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Placeholder area editorial diganti halaman Screening; menu sidebar EIC "Screening" aktif (menu "Penugasan Editor" dihapus/dilebur, "Menunggu Keputusan" tetap "segera").
- [ ] Antrean hanya naskah `submitted` jurnal di URL; jurnal lain tidak bocor; ID naskah jurnal lain 404 (scoped bindings).
- [ ] Daftar menampilkan BR-id, judul, author, seksi, jenis naskah, tanggal kirim, sisa waktu/terlambat; urut `due_at` terdekat (NULL terakhir).
- [ ] Pencarian judul/ID, filter seksi, filter terlambat, paginasi.
- [ ] 403 untuk Author, Section Editor, Admin Jurnal/Sistem tanpa peran EIC, EIC nonaktif; tamu diarahkan login.
- [ ] Tes HTTP (Pest) untuk antrean, filter, isolasi jurnal, dan otorisasi per peran; Pint bersih.
