# 06: Notifikasi in-app dan dasbor EIC

**What to build:** Empat notifikasi in-app: ke semua EIC aktif saat naskah dikirim; ke Section Editor saat ditugaskan; ke Author saat desk reject; ke Author saat naskah diteruskan ke review. Kartu dasbor EIC "Menunggu Screening" dan "Terlambat" berisi tautan ke antrean (dengan filter terlambat) dan definisinya sama dengan antrean.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 47–51, 53–54; keputusan Notifikasi dan Dasbor).

**Blocked by:** 03, 04

**Status:** ready-for-agent

- [ ] Hook kirim naskah (`SubmissionSubmitter`) membuat notifikasi untuk EIC aktif jurnal itu; tanpa email.
- [ ] Notifikasi SE, desk reject, dan teruskan ke review dibuat di dalam transaksi keputusan; isi tidak membocorkan identitas EIC ke author.
- [ ] Jenis notifikasi baru terdaftar (komentar tipe di skema + `docs/schema.sql` bila perlu).
- [ ] Angka dan tautan kartu dasbor EIC sesuai antrean; naskah `in_review` tahap `editor_assignment` tampil "Dalam review" bagi author dan masih bisa ditarik.
- [ ] Tes HTTP/feature: penerima tepat, tidak ada duplikasi pada aksi ulang, kartu dasbor; Pint bersih.
