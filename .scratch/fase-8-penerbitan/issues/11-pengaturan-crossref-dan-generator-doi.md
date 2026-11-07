# 11: Pengaturan Crossref jurnal dan generator DOI

**What to build:** Form pengaturan Crossref di Kelola Jurnal: prefix DOI, username, password (terenkripsi, tidak pernah ditampilkan ulang), mode uji atau produksi. Generator DOI `{prefix}/{singkatan}.{tahun}.{nomor urut per jurnal}` yang aman dari race condition, bisa diedit manual sebelum `registered`, terkunci sesudahnya.

**Blocked by:** 06.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Kredensial tersimpan terenkripsi dan tidak bocor ke view, log, atau respons.
- [ ] DOI terbentuk sesuai pola dengan nomor urut per jurnal tanpa duplikat saat bersamaan.
- [ ] Edit manual diizinkan sebelum `registered`, ditolak sesudahnya.
- [ ] Hanya yang berwenang (EIC / Admin Jurnal untuk pengaturan) yang bisa; tes lulus.
