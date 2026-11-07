# 19: Hentikan naskah setelah diterima

**What to build:** EIC dan Admin Jurnal dapat menghentikan naskah `in_copyediting`, `in_production`, atau `scheduled` dengan alasan wajib. Hasil: `withdrawn`, tugas copyediting ditutup, artikel dikeluarkan dari edisi `draft`/`scheduled`, log dan notifikasi ke author. `published` ditolak. Admin Jurnal tetap tanpa akses isi naskah. `allowedNext()` serta keputusan 14 dan 16 di `docs/Progress.md` diperbarui.

**Blocked by:** 05, 09.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Hanya EIC dan Admin Jurnal jurnal itu yang bisa; SE, Copy Editor, author, dan jurnal lain ditolak.
- [ ] Alasan wajib dan tercatat di log; author mendapat notifikasi.
- [ ] Efek samping benar: tugas copyediting, keluar dari edisi.
- [ ] `published` ditolak.
- [ ] Tes lulus.
