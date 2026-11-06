# 06: Langkah 3 — Penulis dan co-author

**What to build:** Pengirim otomatis menjadi penulis pertama dengan data dari profilnya. Author menambah, mengubah, menghapus, dan mengurutkan co-author, serta menandai tepat satu penulis korespondensi. Co-author yang emailnya terdaftar otomatis tertaut ke akunnya.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q8; story 26–32).

**Blocked by:** 05

**Status:** resolved

- [x] Saat daftar penulis pertama kali dibuka, pengirim ditambahkan sebagai penulis urutan 1 (nama, email, afiliasi, negara, ORCID dari profil) dan ditandai korespondensi secara bawaan.
- [x] Tambah/ubah/hapus co-author dengan kolom nama, email, afiliasi, negara, ORCID; `contributor_role` hanya `author`.
- [x] Urutan naik/turun menyusun ulang nomor 1..n tanpa nomor kembar (pola yang sama dengan urutan persyaratan).
- [x] Tepat satu `is_corresponding`; menandai penulis lain memindahkan tanda dari yang lama; penulis korespondensi tidak bisa dihapus sebelum tanda dipindahkan (pesan validasi yang jelas).
- [x] `user_id` terisi bila email cocok dengan akun, NULL bila tidak; tidak ada email undangan; co-author tidak mendapat akses ke naskah.
- [x] Penulis pengirim tidak bisa dihapus; sebaliknya, hanya penulis milik submission yang bersangkutan yang bisa diubah (scoped, ID submission lain → 404).
- [x] Tes HTTP: penulis pertama dari profil, tautan akun, urutan, satu korespondensi, hapus/ubah, isolasi lintas naskah, naskah terkirim ditolak.

## Comments

- Route (grup `wizard.`): `contributors.store/update/destroy/move/corresponding` di bawah `/submissions/{submission}/contributors`; `{contributor}` memakai scoped binding ke `Submission::contributors()` (penulis naskah lain → 404 walau naskahnya juga milik pengguna yang sama).
- Pengirim dikenali dari `user_id = author_id` (tanpa kolom baru). Supaya itu unik, akun pengirim **tidak pernah** ditautkan ke co-author, dan email ganda dalam satu naskah ditolak (case-insensitive menurut collation). `Submission::ensureSubmitterContributor()` idempoten, dipanggil saat halaman Metadata dibuka (jadi draft lama pun ikut terisi); sebuah GET yang menulis, sengaja karena idempoten.
- Baris pengirim: data (nama, email kontak, afiliasi, dll.) bisa diubah, `user_id` tetap; tidak bisa dihapus. Penulis korespondensi tidak bisa dihapus sebelum tandanya dipindahkan (error `contributors`). Hapus menyusun ulang nomor 1..n; urutan naik/turun juga.
- Tautan akun otomatis menurut email (case-insensitive); tanpa email undangan; co-author yang punya akun tetap 403 di wizard (diuji).
- Panel Penulis diletakkan **di atas** form metadata, dengan form sendiri-sendiri; mengubah daftar penulis memuat ulang halaman, sehingga isian metadata yang belum disimpan akan hilang bila penulis diubah sesudah metadata diketik. Urutan di halaman dipilih untuk meminimalkan itu. Bisa diperbaiki nanti dengan penyimpanan otomatis atau Alpine bila terasa mengganggu.
- Validasi penulis (jumlah minimal, tepat satu korespondensi) saat kirim dikerjakan di tiket 07; di sini invarian dijaga lewat aksi (pengirim korespondensi sejak awal, korespondensi tidak bisa dihapus).
- Partial baru `author/partials/contributor-fields`. 324 tes lulus (+28); Pint bersih.
