# 07: Kartu dasbor "Terlambat" untuk semua tahap

**What to build:** Kartu "Terlambat" dasbor EIC dan daftarnya mencakup semua tahap berbatas waktu (screening, review, evaluasi, keputusan, revisi, pemeriksaan revisi, copyediting, production) dengan aturan terlambat `due_at < sekarang`. SE mendapat kartu serupa untuk naskah yang ia tangani. Angka kartu sama persis dengan daftar yang dituju tautannya.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Kartu EIC menghitung naskah terlambat di semua tahap berbatas waktu, dan daftar yang dituju berisi himpunan yang sama persis
- [ ] SE melihat kartu dan daftar hanya untuk naskahnya
- [ ] Naskah berstatus akhir dan jurnal lain tidak dihitung
- [ ] Tampilan mengikuti `docs/UI.md`
- [ ] Tes Feature Pest hijau; Pint dijalankan
