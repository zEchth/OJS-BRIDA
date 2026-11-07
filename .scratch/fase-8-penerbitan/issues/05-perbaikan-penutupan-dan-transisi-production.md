# 05: Perbaikan, penutupan, dan transisi ke production

**What to build:** Bila author meminta perbaikan, Copy Editor mengunggah berkas perbaikan dan mengirim sekali ke SE. SE menutup copyediting hanya setelah author menjawab: status tugas `completed`, naskah menjadi `in_production` (tahap production), dan berkas hasil sunting terakhir menjadi naskah final untuk production. Tenggat copyediting hanya ditampilkan (label terlambat).

**Blocked by:** 04.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Kiriman perbaikan hanya satu kali dan hanya bila author meminta perbaikan.
- [ ] SE yang ditugaskan tidak bisa menutup sebelum author menjawab.
- [ ] Penutupan mengisi `completed_at`, status naskah `in_production`, tahap production, log, dan notifikasi.
- [ ] Penutupan ganda dari dua tab hanya membuat satu transisi.
- [ ] `SubmissionStatus` / progress naskah di Naskah Saya mengikuti.
- [ ] Tes lulus.

## Catatan desain (dari tiket 02)

- Tombol tutup copyediting oleh SE berada di bagian Copyediting pada halaman detail naskah (tiket 02); hasil sunting, jawaban author, dan perbaikan tampil di Utas Copyediting.
