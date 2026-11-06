# 06: Langkah 3 — Penulis dan co-author

**What to build:** Pengirim otomatis menjadi penulis pertama dengan data dari profilnya. Author menambah, mengubah, menghapus, dan mengurutkan co-author, serta menandai tepat satu penulis korespondensi. Co-author yang emailnya terdaftar otomatis tertaut ke akunnya.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q8; story 26–32).

**Blocked by:** 05

**Status:** ready-for-agent

- [ ] Saat daftar penulis pertama kali dibuka, pengirim ditambahkan sebagai penulis urutan 1 (nama, email, afiliasi, negara, ORCID dari profil) dan ditandai korespondensi secara bawaan.
- [ ] Tambah/ubah/hapus co-author dengan kolom nama, email, afiliasi, negara, ORCID; `contributor_role` hanya `author`.
- [ ] Urutan naik/turun menyusun ulang nomor 1..n tanpa nomor kembar (pola yang sama dengan urutan persyaratan).
- [ ] Tepat satu `is_corresponding`; menandai penulis lain memindahkan tanda dari yang lama; penulis korespondensi tidak bisa dihapus sebelum tanda dipindahkan (pesan validasi yang jelas).
- [ ] `user_id` terisi bila email cocok dengan akun, NULL bila tidak; tidak ada email undangan; co-author tidak mendapat akses ke naskah.
- [ ] Penulis pengirim tidak bisa dihapus; sebaliknya, hanya penulis milik submission yang bersangkutan yang bisa diubah (scoped, ID submission lain → 404).
- [ ] Tes HTTP: penulis pertama dari profil, tautan akun, urutan, satu korespondensi, hapus/ubah, isolasi lintas naskah, naskah terkirim ditolak.

## Comments
