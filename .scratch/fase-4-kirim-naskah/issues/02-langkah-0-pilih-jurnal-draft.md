# 02: Langkah 0 — Pilih Jurnal dan buat draft

**What to build:** Author membuka menu "Naskah Saya" lalu "Kirim Naskah", melihat stepper 6 langkah, dan memilih jurnal (aktif, dengan peran Author aktif), seksi, dan jenis naskah. Save and Continue membuat draft pertama dan membawanya ke langkah berikutnya. Pengguna tanpa peran Author melihat pesan dan tautan ke pendaftaran peran. Memilih tanpa lanjut tidak membuat apa-apa.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q2, Q3, Q4; story 1–7, 53, 54, 56).

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Route Author global untuk wizard (bukan di bawah `/j/{slug}`), dilindungi `auth` dan `active`; otorisasi lewat Policy dan penugasan peran, bukan sesi.
- [ ] Hanya jurnal berstatus aktif dengan penugasan Author aktif milik pengguna yang tampil; seksi dan jenis naskah hanya yang aktif dan milik jurnal itu.
- [ ] Server memvalidasi ulang jurnal, peran, seksi, dan jenis naskah saat menyimpan; nilai dari jurnal lain atau jurnal tidak aktif ditolak.
- [ ] Draft (`status=draft`, pemilik = pengguna) dibuat hanya saat Save and Continue; membuka halaman saja tidak membuat baris.
- [ ] Jurnal terkunci begitu draft dibuat; hanya seksi dan jenis naskah yang bisa diubah selama draft (memilih seksi/jenis jurnal lain ditolak). Pindah jurnal = hapus draft lalu mulai baru; tes memastikan permintaan mengganti jurnal pada draft diabaikan atau ditolak.
- [ ] Draft dibuat dengan `title` kosong (kolom NOT NULL) dan tampil sebagai "(Draft tanpa judul)" di mana pun judul ditampilkan.
- [ ] Komponen stepper 6 langkah sesuai `docs/UI.md`; footer Back/Save and Continue; menu sidebar "Naskah Saya" aktif.
- [ ] Pengguna tanpa peran Author aktif melihat pesan dan tautan pendaftaran peran.
- [ ] Tes HTTP: jurnal yang muncul benar; jurnal pending/arsip atau tanpa peran ditolak; seksi/jenis jurnal lain ditolak; draft dibuat hanya setelah simpan; akun nonaktif keluar.

## Comments
