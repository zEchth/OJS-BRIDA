# 01: Akses Section Editor dan Naskah Saya

**What to build:** Section Editor membuka menu **Naskah Saya** dan melihat naskah yang ditugaskan kepadanya di jurnal URL, lalu membuka detail naskah (semua data, riwayat, unduh berkas tahap `submission` termasuk yang tidak terlihat reviewer). `SubmissionPolicy` diperluas untuk SE tanpa mengubah aturan pemilik dan EIC. Story 1–6.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Daftar Naskah Saya hanya berisi naskah dengan `section_editor_id` = pengguna di jurnal URL; menu sidebar SE aktif.
- [ ] Akses detail dan unduh berkas hanya untuk SE yang ditugaskan, peran SE aktif, akun aktif, dan bukan penulis naskah itu.
- [ ] SE lain, Admin Jurnal, Admin Sistem, Author, dan tamu ditolak (403/redirect login); naskah jurnal lain 404 (scoped binding).
- [ ] Pengunduhan lewat controller + Policy; admin tetap tanpa akses isi naskah.
- [ ] Tes HTTP (Pest) untuk akses per peran, isolasi jurnal, dan unduh berkas; Pint bersih.
