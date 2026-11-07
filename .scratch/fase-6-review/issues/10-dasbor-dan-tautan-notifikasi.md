# 10: Dasbor SE dan Reviewer, tautan notifikasi

**What to build:** Dasbor SE (Naskah saya, Perlu reviewer, Perlu evaluasi, Terlambat) dan Reviewer (Undangan menunggu, Review berjalan, Selesai, Mendekati tenggat) memakai data nyata dan menaut ke halamannya. Notifikasi menaut ke halaman naskah sesuai peran penerima (menutup backlog Fase 5). Story 7, 40–41.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 04, 09

**Status:** ready-for-agent

- [ ] Definisi kartu sama dengan daftar yang ditaut (`response_due_at` atau `deadline` untuk terlambat/mendekati tenggat).
- [ ] Daftar Notifikasi memuat tautan ke Undangan, Review Berjalan, atau detail naskah SE/EIC/author sesuai tipe dan peran.
- [ ] Tidak ada kebocoran lintas jurnal atau peran pada angka kartu.
- [ ] Tes HTTP untuk dasbor dan tautan; Pint bersih.
