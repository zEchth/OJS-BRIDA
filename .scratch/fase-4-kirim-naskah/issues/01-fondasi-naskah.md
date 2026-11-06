# 01: Fondasi naskah — model, factory, Policy, kolom `keywords`

**What to build:** Naskah menjadi entitas yang bisa dibuat, dimiliki, dan dilindungi. Ada model `Submission` (aksesor `BR-{id}`, cast `SubmissionStatus`), `SubmissionAuthor`, `SubmissionFile`, dan `SubmissionLog`, beserta factory dan state berguna. `SubmissionPolicy` menetapkan aturan kepemilikan dan dirancang agar Fase 5 bisa menambah aturan EIC dan Section Editor tanpa mengubah aturan pemilik. Skema mendapat kolom kata kunci.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Implementation Decisions → Model dan Policy, Perubahan skema).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Model dan relasi: `Submission` ke jurnal, seksi, jenis naskah, author (pemilik), penulis, berkas, dan log; relasi `Journal` untuk naskah dinamai agar cocok dengan parameter route (scoped bindings).
- [ ] Aksesor `BR-{id}`; `status` ter-cast ke `SubmissionStatus`; `keywords` ter-cast array.
- [ ] Migration asli `submissions` diubah: tambah `keywords` (JSON, nullable); `docs/schema.sql` dan nomor versi skema diperbarui.
- [ ] Factory untuk keempat model, dengan state draft, submitted, dan status lain yang dibutuhkan tes berikutnya.
- [ ] `SubmissionPolicy`: pemilik boleh lihat, unduh berkas, edit saat draft, hapus saat draft, dan tarik bila `allowedNext()` mengizinkan; pengguna lain ditolak. Aturan tidak membaca peran aktif sesi.
- [ ] Tes (seam HTTP lewat route sementara atau tes Policy via Gate, mengikuti pola 3D): pemilik diizinkan, bukan pemilik ditolak, aturan per status (draft vs terkirim) benar.
- [ ] Seluruh tes lama tetap lulus; helper `insertSubmission()` tetap berfungsi.

## Comments
