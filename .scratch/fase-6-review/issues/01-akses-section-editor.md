# 01: Akses Section Editor dan Naskah Saya

**What to build:** Section Editor membuka menu **Naskah Saya** dan melihat naskah yang ditugaskan kepadanya di jurnal URL, lalu membuka detail naskah (semua data, riwayat, unduh berkas tahap `submission` termasuk yang tidak terlihat reviewer). `SubmissionPolicy` diperluas untuk SE tanpa mengubah aturan pemilik dan EIC. Story 1–6.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Daftar Naskah Saya hanya berisi naskah dengan `section_editor_id` = pengguna di jurnal URL; menu sidebar SE aktif.
- [x] Akses detail dan unduh berkas hanya untuk SE yang ditugaskan, peran SE aktif, akun aktif, dan bukan penulis naskah itu.
- [x] SE lain, Admin Jurnal, Admin Sistem, Author, dan tamu ditolak (403/redirect login); naskah jurnal lain 404 (scoped binding).
- [x] Pengunduhan lewat controller + Policy; admin tetap tanpa akses isi naskah.
- [x] Tes HTTP (Pest) untuk akses per peran, isolasi jurnal, dan unduh berkas; Pint bersih.

## Comments

- Route baru di grup `role:section_editor` (`editorial/assigned`): `journal.editorial.assigned.index`, `.show`, `.files.download`; controller `Editorial\AssignedSubmissionController`. Menu "Naskah Saya" SE aktif.
- `SubmissionPolicy`: `viewAsSectionEditor` (ditugaskan + peran SE aktif + bukan penulis + bukan draft) dan `downloadFileAsSectionEditor`. Aturan pemilik dan EIC tidak berubah.
- View detail EIC dipakai ulang lewat variabel opsional (`heading`, `backUrl`, `backLabel`, `downloadRoute`); panel keputusan screening tidak tampil untuk SE.
- Daftar Naskah Saya menyembunyikan naskah yang ditulis SE sendiri (pengirim atau co-author berakun), urut tenggat terdekat.
- Tes baru: `tests/Feature/Editorial/AssignedSubmissionsTest.php`. Total 536 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
