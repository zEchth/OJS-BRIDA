# 04: Desk reject dan keputusan terlihat author

**What to build:** EIC menolak naskah dengan alasan wajib untuk author dan catatan internal opsional, dengan konfirmasi. Naskah menjadi `desk_rejected` (final). Author melihat blok "Keputusan" berisi alasan di detail Naskah Saya; catatan internal dan identitas EIC tidak pernah terlihat.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 23–29, 52; keputusan Desk reject dan alasan untuk author).

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] Alasan untuk author wajib; catatan internal opsional; konfirmasi sebelum kirim.
- [ ] `status=desk_rejected`, `current_stage` dan `due_at` NULL; satu `editorial_decisions` (`desk_reject`) dan satu log; tidak ada pembatalan.
- [ ] Memakai service keputusan yang sama dengan tiket 03: aturan konflik kepentingan, `lockForUpdate`, dan idempotensi berlaku (aksi kedua tidak membuat keputusan/log kedua).
- [ ] Author melihat alasan di detail Naskah Saya; `internal_notes` dan pelaku tidak muncul; naskah ditolak tidak bisa ditarik.
- [ ] Desk reject tetap bisa walau seksi tanpa Section Editor.
- [ ] Tes HTTP: validasi alasan, final, tampilan author tanpa kebocoran, konflik kepentingan, idempotensi; Pint bersih.
