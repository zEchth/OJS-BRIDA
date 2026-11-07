# 02: SE/EIC menugaskan Copy Editor

**What to build:** Halaman Copyediting di sisi editorial berisi naskah `in_copyediting` (SE: yang ditugaskan kepadanya; EIC: seluruh jurnal) dengan form penugasan: pilih Copy Editor aktif di jurnal ini, tenggat (nilai awal dari pengaturan tahap), catatan. Penggantian diizinkan selama belum ada berkas hasil sunting. Notifikasi `copyedit_assigned` ke Copy Editor dan log.

**Blocked by:** 01.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Hanya akun berperan Copy Editor aktif di jurnal ini yang bisa dipilih.
- [ ] SE yang ditugaskan dan EIC bisa menugaskan; peran lain dan jurnal lain ditolak.
- [ ] Ganti Copy Editor berhasil bila belum ada berkas; ditolak bila sudah ada.
- [ ] Ganda-klik tidak membuat dua baris; dilindungi `lockForUpdate`.
- [ ] Notifikasi dan log tercatat; jumlah di sidebar sama dengan daftar.
- [ ] Tes otorisasi dan isolasi jurnal lulus.
