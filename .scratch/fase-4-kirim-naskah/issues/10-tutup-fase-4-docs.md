# 10: Tutup Fase 4 di dokumentasi

**What to build:** `docs/Progress.md` mencerminkan hasil Fase 4 sehingga siapa pun yang melanjutkan ke Fase 5 langsung tahu aturan naskah, pola berkas, dan Policy yang tersedia.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Implementation Decisions → Dokumentasi).

**Blocked by:** 01, 02, 03, 04, 05, 06, 07, 08, 09

**Status:** ready-for-agent

- [ ] Tabel status fase: Fase 4 selesai, Fase 5 menjadi "Berikutnya".
- [ ] Ringkasan Fase 4 di "Sudah dikerjakan": wizard, Naskah Saya, hapus/tarik, kolom `keywords`, path S3 naskah, jumlah tes.
- [ ] Keputusan desain baru: aturan pemilik di `SubmissionPolicy` yang diperluas di Fase 5, naskah terkunci setelah dikirim, snapshot persyaratan, `due_at` dari tahap Screening.
- [ ] Versi skema di `docs/schema.sql` dan header Progress cocok.
- [ ] `DemoDataSeeder` dicek tetap kompatibel dengan model baru; perubahan yang perlu dicatat.
- [ ] Backlog diperbarui (notifikasi ke EIC menunggu Fase 9, pembersihan draft terbengkalai, akses co-author).
- [ ] Seluruh tes lulus dan hasilnya dicatat; Pint dijalankan.

## Comments
