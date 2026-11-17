# 01: Menu Review Reviewer dengan tiga tab, tanpa dasbor

**What to build:** Satu item sidebar "Review" untuk Reviewer dengan tab Undangan (jumlah), Berjalan (jumlah), dan Riwayat; kartu Mendekati Tenggat dan Selesai di atas tab; `/dashboard` mengalihkan ke Undangan.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/menu-review-dan-copyediting/spec.md`.

- [x] Komponen `x-reviewer-tabs`, kelas `ReviewerStats` dan `ReviewerQueueCounts`
- [x] Tiga halaman Reviewer memakai tab dan berjudul "Review"; detail review tidak berubah
- [x] Sidebar: empat item lama diganti satu item "Review", aktif di semua tab dan detail review
- [x] `/dashboard` Reviewer mengalihkan ke Undangan
- [x] Tidak ada data author di halaman mana pun (double-blind tetap terjaga)
- [x] Tes dasbor Reviewer lama dipindahkan ke halaman baru; tes Feature hijau; Pint dijalankan

## Comments

Selesai. Kartu Undangan Menunggu dan Review Berjalan dihapus karena jumlahnya sudah di tab. Tabel gabungan di dasbor lama tidak dipertahankan.
