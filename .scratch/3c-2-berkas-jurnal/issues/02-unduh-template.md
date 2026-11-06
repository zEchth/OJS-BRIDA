# 02: Unduh template (publik dan staf)

**What to build:** Calon author mengunduh template aktif dari beranda jurnal tanpa login. Template nonaktif tidak terlihat publik. Staf jurnal tetap bisa mengunduh semua template dari area Kelola. Unduhan selalu lewat controller dengan nama berkas asli; bucket tidak dibuka.

Lihat spec: `.scratch/3c-2-berkas-jurnal/spec.md` (keputusan 1).

**Blocked by:** 01

**Status:** resolved

- [x] `GET /j/{slug}/template/{template}` (middleware `journal`): hanya template aktif; nonaktif, milik jurnal lain, atau jurnal belum aktif → 404.
- [x] `GET manage/templates/{template}/download`: staf boleh mengunduh template nonaktif.
- [x] Unduhan memakai nama asli (`file_name`), bukan nama UUID.
- [x] Beranda jurnal menampilkan kotak "Template Manuskrip" berisi template aktif saja.
- [x] Tes: unduh publik, nonaktif 404, jurnal lain 404, jurnal pending 404, unduh staf, tampil/tersembunyi di beranda.

## Comments

- Tiket ditulis setelah pekerjaan selesai.
