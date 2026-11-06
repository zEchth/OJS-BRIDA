# 01: Fondasi naskah — model, factory, Policy, kolom `keywords`

**What to build:** Naskah menjadi entitas yang bisa dibuat, dimiliki, dan dilindungi. Ada model `Submission` (aksesor `BR-{id}`, cast `SubmissionStatus`), `SubmissionAuthor`, `SubmissionFile`, dan `SubmissionLog`, beserta factory dan state berguna. `SubmissionPolicy` menetapkan aturan kepemilikan dan dirancang agar Fase 5 bisa menambah aturan EIC dan Section Editor tanpa mengubah aturan pemilik. Skema mendapat kolom kata kunci.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Implementation Decisions → Model dan Policy, Perubahan skema).

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Model dan relasi: `Submission` ke jurnal, seksi, jenis naskah, author (pemilik), penulis, berkas, dan log; relasi `Journal` untuk naskah dinamai agar cocok dengan parameter route (scoped bindings).
- [x] Aksesor `BR-{id}`; `status` ter-cast ke `SubmissionStatus`; `keywords` ter-cast array.
- [x] Migration asli `submissions` diubah: tambah `keywords` (JSON, nullable); `docs/schema.sql` dan nomor versi skema diperbarui.
- [x] Factory untuk keempat model, dengan state draft, submitted, dan status lain yang dibutuhkan tes berikutnya.
- [x] `SubmissionPolicy`: pemilik boleh lihat, unduh berkas, edit saat draft, hapus saat draft, dan tarik bila `allowedNext()` mengizinkan; pengguna lain ditolak. Aturan tidak membaca peran aktif sesi.
- [x] Tes (seam HTTP lewat route sementara atau tes Policy via Gate, mengikuti pola 3D): pemilik diizinkan, bukan pemilik ditolak, aturan per status (draft vs terkirim) benar.
- [x] Seluruh tes lama tetap lulus; helper `insertSubmission()` tetap berfungsi.

## Comments

- Model `Submission`, `SubmissionAuthor`, `SubmissionFile`, `SubmissionLog` + empat factory. Relasi pemilik bernama `author()` (kolom `author_id`), daftar penulis `contributors()` agar tidak rancu. `SubmissionLog` tanpa `updated_at`. `Journal::submissions()` ditambahkan.
- Aksesor `display_id` (`BR-{id}`); cast `status` ke enum, `keywords` dan `requirements_snapshot` ke array.
- Migration asli `submissions` diubah: `keywords` (JSON, nullable). `docs/schema.sql` naik ke v3.1. **Database dev `ojs` belum dimigrasi ulang**: jalankan `docker compose exec app php artisan migrate:fresh --seed` (lalu `DemoDataSeeder` bila perlu). Database tes otomatis.
- `SubmissionPolicy` (terdeteksi otomatis): `view`, `downloadFile`, `update` (draft), `delete` (draft), `withdraw` (bukan draft dan `canTransitionTo(Withdrawn)`). Admin Jurnal dan Admin Sistem sengaja ditolak sampai Fase 5.
- Karena belum ada route, Policy diuji lewat `Gate::forUser` (tidak membaca sesi). Tes HTTP mulai di tiket 02.
- `insertSubmission()` tetap berfungsi. 204 tes lulus; Pint bersih.
