# 10: Tutup Fase 4 di dokumentasi

**What to build:** `docs/Progress.md` mencerminkan hasil Fase 4 sehingga siapa pun yang melanjutkan ke Fase 5 langsung tahu aturan naskah, pola berkas, dan Policy yang tersedia.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Implementation Decisions → Dokumentasi).

**Blocked by:** 01, 02, 03, 04, 05, 06, 07, 08, 09

**Status:** resolved

- [x] Tabel status fase: Fase 4 selesai, Fase 5 menjadi "Berikutnya".
- [x] Ringkasan Fase 4 di "Sudah dikerjakan": wizard, Naskah Saya, hapus/tarik, kolom `keywords`, path S3 naskah, jumlah tes.
- [x] Keputusan desain baru: aturan pemilik di `SubmissionPolicy` yang diperluas di Fase 5, naskah terkunci setelah dikirim, snapshot persyaratan, `due_at` dari tahap Screening.
- [x] Versi skema di `docs/schema.sql` dan header Progress cocok.
- [x] `DemoDataSeeder` dicek tetap kompatibel dengan model baru; perubahan yang perlu dicatat.
- [x] Backlog diperbarui (notifikasi ke EIC menunggu Fase 9, pembersihan draft terbengkalai, akses co-author).
- [x] Seluruh tes lulus dan hasilnya dicatat; Pint dijalankan.

## Comments

- `docs/Progress.md`: header (skema v3.1), baris status (Fase 4 selesai, Fase 5 "Berikutnya"), ringkasan Fase 4, keputusan desain 16–23, baris "Masalah yang pernah muncul" untuk kolom `keywords`, dan 8 butir backlog baru.
- `DemoDataSeeder` dicek: tetap kompatibel (dijalankan setelah `migrate:fresh` tanpa error; kolom baru nullable). Belum mengisi penulis/berkas/kata kunci/log untuk naskah demo; dicatat di backlog, bukan diubah (agar tidak memaksa `migrate:fresh` ulang yang menghapus data uji pengguna).
- Database dev berisi 1 naskah, 2 penulis, 1 berkas, dan 1 log di luar data seeder (dugaan: sisa uji manual di browser; belum dikonfirmasi). Tidak disentuh.
- Seluruh 400 tes lulus; Pint bersih.
