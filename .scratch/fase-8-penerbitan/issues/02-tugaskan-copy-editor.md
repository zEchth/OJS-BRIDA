# 02: SE/EIC menugaskan Copy Editor

**What to build:** Halaman Copyediting di sisi editorial berisi naskah `in_copyediting` (SE: yang ditugaskan kepadanya; EIC: seluruh jurnal) dengan form penugasan: pilih Copy Editor aktif di jurnal ini, tenggat (nilai awal dari pengaturan tahap), catatan. Penggantian diizinkan selama belum ada berkas hasil sunting. Notifikasi `copyedit_assigned` ke Copy Editor dan log.

**Blocked by:** 01.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Hanya akun berperan Copy Editor aktif di jurnal ini yang bisa dipilih.
- [x] SE yang ditugaskan dan EIC bisa menugaskan; peran lain dan jurnal lain ditolak.
- [x] Ganti Copy Editor berhasil bila belum ada berkas; ditolak bila sudah ada.
- [x] Ganda-klik tidak membuat dua baris; dilindungi `lockForUpdate`.
- [x] Notifikasi dan log tercatat; jumlah di sidebar sama dengan daftar.
- [x] Tes otorisasi dan isolasi jurnal lulus.

## Comments

- **Desain direvisi setelah masukan pengguna:** copyediting tidak punya halaman detail sendiri. Bagian "Copyediting" tampil di halaman detail naskah yang sudah ada (EIC: Semua Naskah; SE: Naskah Saya), di bawah progress tracker, menggantikan "Proses review" begitu status `in_copyediting`. "Riwayat review" tetap bisa dibuka sebagai tab kedua. Bagian ini berisi panel Copy Editor, form tugaskan/ganti, dan "Utas Copyediting" (utas terstruktur dari log `copyedit_*`; bukan chat bebas, keputusan pengguna). Data panel dari `App\Support\CopyeditingPanel`, tampilan di partial `editorial/partials/copyediting-panel`.
- Halaman daftar `Copyediting` (`journal.editorial.copyediting.index`) tetap ada untuk EIC (seluruh jurnal) dan SE (yang ditugaskan), menaut ke halaman detail naskah. Aksi `copyediting.assign` kembali ke halaman detail. Menu sidebar "Copyediting" untuk EIC dan SE.
- `Policy`: `viewCopyediting` dan `assignCopyEditor` (EIC bukan penulis, atau SE yang bertugas; penugasan hanya saat `in_copyediting`). Admin Jurnal tetap ditolak.
- `CopyeditingAssigner` (service bertransaksi + `lockForUpdate`): kandidat = Copy Editor aktif di jurnal, bukan penulis/co-author. Terkunci bila status bukan `assigned`, sudah dikirim ke author, atau sudah ada berkas `copyedit`. Memilih Copy Editor yang sama hanya memperbarui tenggat dan catatan (tanpa notifikasi atau log ulang).
- Tenggat kosong memakai `StageDueDate` tahap Copyediting. Notifikasi `copyedit_assigned` ditautkan ke area Copy Editor (halaman tugasnya dibuat di tiket 03).
- Tes: `tests/Feature/Editorial/AssignCopyEditorTest.php`.
- Tampilan dirapikan: tidak ada header "Copyediting" di bawah judul naskah; tab "Copyediting" adalah tab pertama (dan satu-satunya bila belum ada riwayat review), ukuran panel dikecilkan (teks `text-xs`, informasi penugasan satu baris, form tugaskan di dalam panel yang sama).
