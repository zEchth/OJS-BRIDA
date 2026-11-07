# 10: Jadwalkan dan terbitkan edisi

**What to build:** Tombol jadwalkan (tanggal) dan terbitkan. Edisi dan semua artikelnya berubah status dalam satu transaksi (`scheduled`, lalu `published` dengan tanggal terbit). Edisi kosong atau artikel tanpa galley ditolak. Notifikasi ke author (tautan publik) dan log. Tombol terbit manual aktif untuk edisi `draft` maupun `scheduled` karena scheduler baru di Fase 9.

**Blocked by:** 09.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Perubahan status edisi dan artikel atomik.
- [ ] Edisi kosong / artikel tanpa galley ditolak dengan pesan jelas.
- [ ] Status di Naskah Saya mengikuti (`scheduled`, `published`).
- [ ] Penerbitan ganda dari dua tab hanya sekali.
- [ ] Notifikasi dan log; tes lulus.
