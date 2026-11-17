# 02: Menu Copyediting Copy Editor dengan dua tab, tanpa dasbor

**What to build:** Satu item sidebar "Copyediting" untuk Copy Editor dengan tab Penugasan dan Selesai; kartu Ditugaskan, Dikerjakan, dan Terlambat di atas tab; `/dashboard` mengalihkan ke Penugasan.

**Blocked by:** 01 (pola komponen tab dan pengalihan dasbor dibuat bersama; urutan pengerjaan tidak menghalangi)

**Status:** done

Spec induk: `.scratch/menu-review-dan-copyediting/spec.md`.

- [x] Komponen `x-copy-editor-tabs` dan kelas `CopyEditorStats`
- [x] Halaman Penugasan dan Selesai memakai tab dan berjudul "Copyediting"
- [x] Sidebar: tiga item lama (Dasbor, Penugasan, Selesai) diganti satu item "Copyediting"; cabang khusus item berfilter di `Navigation` dihapus
- [x] `/dashboard` Copy Editor mengalihkan ke Penugasan; `DashboardData` dan dua view dasbor dihapus
- [x] Tes dasbor Copy Editor lama dipindahkan ke halaman baru; tes sidebar ditulis ulang; tes Feature hijau; Pint dijalankan

## Comments

Selesai. Kartu Selesai dihapus karena sudah menjadi tab. Suite penuh hijau (1773 tes).
