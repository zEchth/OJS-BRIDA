# 05: Semua Naskah (daftar baca-saja untuk EIC)

**What to build:** Menu **Semua Naskah** menampilkan seluruh naskah jurnal selain draft, dengan filter status, seksi, pencarian, dan paginasi; tiap baris menaut ke detail editorial. Aksi keputusan hanya muncul bila status mengizinkan.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 43–46).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Daftar tidak memuat draft; semua status lain dari jurnal di URL saja.
- [ ] Filter status/seksi, pencarian judul/ID, paginasi; menu sidebar EIC aktif.
- [ ] Detail dari daftar: naskah non-`submitted` tidak menampilkan aksi screening.
- [ ] Hanya EIC aktif (403 untuk peran lain); isolasi jurnal.
- [ ] Tes HTTP; Pint bersih.
