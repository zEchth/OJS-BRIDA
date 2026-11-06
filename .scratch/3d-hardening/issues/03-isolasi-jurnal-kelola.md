# 03: Isolasi jurnal di area Kelola (scoped bindings)

**What to build:** Admin Jurnal yang membuka atau mengubah data jurnal lain lewat URL jurnalnya sendiri, dengan cara mengganti ID di URL, selalu mendapat 404. Perlindungan ini berasal dari scoping route grup `/j/{journal:slug}`, bukan dari cek manual di tiap controller. Dengan begitu, model jurnal di fase berikutnya otomatis ikut terlindungi.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Isolasi tenant dan otorisasi).

**Blocked by:** 01 (Fondasi tes)

**Status:** resolved

- [x] Grup route `/j/{journal:slug}` memakai scoped bindings.
- [x] Journal punya relasi yang cocok dengan parameter route untuk seksi, jenis naskah, halaman, persyaratan, dan penugasan peran. Nama parameter route disesuaikan jika perlu.
- [x] Route penghapusan Section Editor dari seksi tetap berfungsi. Parameter pengguna di-resolve lewat relasi editor seksi atau dikecualikan dari scoping secara eksplisit.
- [x] Cek kepemilikan manual (`own()` dan sejenisnya) di controller Kelola dihapus.
- [x] Tes: untuk setiap route Kelola yang menerima ID model anak (edit, update, destroy, move, approve, reject, toggle, tambah/hapus editor), ID milik jurnal lain menghasilkan 404 dan tidak mengubah database.
- [x] Tes: request yang sama dengan ID milik jurnal sendiri tetap berhasil.

## Comments

**2026-11-07 — selesai.**
- `->scopeBindings()` dipasang di grup `/j/{journal:slug}`.
- Relasi baru di Journal, dinamai sesuai parameter route: `types()` (alias manuscriptTypes), `requirements()` (alias submissionRequirements), dan `assignments()`. `{section}` dan `{page}` memakai relasi yang sudah ada.
- Route hapus editor seksi: parameter `{user}` diganti `{editor}` dan di-resolve lewat `$section->editors()`. Pengguna yang bukan editor seksi itu sekarang mendapat 404, sebelumnya redirect diam-diam.
- `own()` dihapus dari 4 controller. Cek jurnal di MemberController juga dihapus; yang tersisa hanya cek peran yang boleh dikelola (403), yang akan diganti Policy di tiket 04.
- Perubahan perilaku: anggota dari jurnal lain sekarang mendapat 404, sebelumnya 403.
- Tes: `Manage/JournalIsolationTest`, berisi 18 route × (jurnal lain → 404 tanpa perubahan data, jurnal sendiri → berhasil) ditambah 3 tes editor seksi.
