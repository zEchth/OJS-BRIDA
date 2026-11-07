# 06: SE memeriksa revisi (tanpa review ulang)

**What to build:** SE yang ditugaskan membuka revisi `revision_submitted` (berkas dan balasan author, dapat dibandingkan dengan versi sebelumnya) dan mengisi satu form pemeriksaan: `needs_re_review` (nilai awal: major = ya, minor = tidak; SE bebas mengubah) dan `check_notes`. Bila tidak perlu review ulang, SE sekaligus mengisi rekomendasi baru ke EIC (ditautkan ke ronde terakhir), revisi → `checked`, naskah → `awaiting_decision`. EIC memutuskan lagi lewat halaman Menunggu Keputusan, termasuk reject setelah revisi atau revisi putaran berikutnya (tanpa batas). Story 36–38, 44, 15 (putaran berikutnya), 18.

**Blocked by:** 02, 05

**Status:** ready-for-agent

- [ ] Hanya SE yang ditugaskan dan status `revision_submitted`; otorisasi sebelum validasi; transaksi `lockForUpdate`.
- [ ] Nilai awal `needs_re_review` mengikuti tingkat revisi; pilihan SE yang disimpan.
- [ ] Cabang tanpa review ulang membuat `editor_recommendations` baru, mengisi `checked_by/checked_at/check_notes`, status/tahap benar, notifikasi ke EIC.
- [ ] Keputusan EIC putaran berikutnya membuat `revision_number` + 1 dan tetap lolos uji kebocoran data.
- [ ] Tes HTTP; Pint bersih.
