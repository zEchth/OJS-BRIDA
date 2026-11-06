# 02: Langkah 0 — Pilih Jurnal dan buat draft

**What to build:** Author membuka menu "Naskah Saya" lalu "Kirim Naskah", melihat stepper 6 langkah, dan memilih jurnal (aktif, dengan peran Author aktif), seksi, dan jenis naskah. Save and Continue membuat draft pertama dan membawanya ke langkah berikutnya. Pengguna tanpa peran Author melihat pesan dan tautan ke pendaftaran peran. Memilih tanpa lanjut tidak membuat apa-apa.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q2, Q3, Q4; story 1–7, 53, 54, 56).

**Blocked by:** 01

**Status:** resolved

- [x] Route Author global untuk wizard (bukan di bawah `/j/{slug}`), dilindungi `auth` dan `active`; otorisasi lewat Policy dan penugasan peran, bukan sesi.
- [x] Hanya jurnal berstatus aktif dengan penugasan Author aktif milik pengguna yang tampil; seksi dan jenis naskah hanya yang aktif dan milik jurnal itu.
- [x] Server memvalidasi ulang jurnal, peran, seksi, dan jenis naskah saat menyimpan; nilai dari jurnal lain atau jurnal tidak aktif ditolak.
- [x] Draft (`status=draft`, pemilik = pengguna) dibuat hanya saat Save and Continue; membuka halaman saja tidak membuat baris.
- [x] Jurnal terkunci begitu draft dibuat; hanya seksi dan jenis naskah yang bisa diubah selama draft (memilih seksi/jenis jurnal lain ditolak). Pindah jurnal = hapus draft lalu mulai baru; tes memastikan permintaan mengganti jurnal pada draft diabaikan atau ditolak.
- [x] Draft dibuat dengan `title` kosong (kolom NOT NULL) dan tampil sebagai "(Draft tanpa judul)" di mana pun judul ditampilkan.
- [x] Komponen stepper 6 langkah sesuai `docs/UI.md`; footer Back/Save and Continue; menu sidebar "Kirim Naskah" aktif (menu "Naskah Saya" aktif di tiket 08, bersama daftarnya).
- [x] Pengguna tanpa peran Author aktif melihat pesan dan tautan pendaftaran peran.
- [x] Tes HTTP: jurnal yang muncul benar; jurnal pending/arsip atau tanpa peran ditolak; seksi/jenis jurnal lain ditolak; draft dibuat hanya setelah simpan; akun nonaktif keluar.

## Comments

- Route global di grup `auth`+`active`+`context`, nama berawalan `wizard.` (`wizard.create`, `store`, `edit`, `update`, `requirements`); `submissions.*` dicadangkan untuk Naskah Saya (tiket 08). URL: `/submissions/new`, `/submissions`, `/submissions/{submission}/start`, `/submissions/{submission}/requirements`.
- `Journal::openToAuthor($user)` = jurnal aktif + penugasan Author aktif milik pengguna. Dipakai daftar pilihan dan validasi `StoreSubmissionRequest` (jurnal, seksi, jenis naskah aktif milik jurnal itu). `UpdateSubmissionRequest` tidak pernah membaca `journal_id`, jadi jurnal terkunci; permintaan yang membawa jurnal lain diabaikan (diuji).
- Pemilik dicek lewat `SubmissionPolicy::update` (draft + pemilik) → 403 untuk orang lain atau naskah terkirim.
- Draft dibuat dengan `title=''`; aksesor `Submission::display_title` menampilkan "(Draft tanpa judul)".
- Komponen baru `<x-wizard-stepper>` (6 langkah). Langkah Persyaratan masih kerangka (`author.wizard-pending`), diganti di tiket 03. Tombol "Kirim Naskah" di dasbor Author juga diaktifkan.
- Kelayakan akhir (jurnal masih aktif, peran Author masih aktif) diperiksa ulang saat kirim (tiket 07), bukan di tiap langkah.
- 226 tes lulus (+22); Pint bersih. Pilihan seksi/jenis di form memakai Alpine (daftar per jurnal); belum diuji di browser, hanya lewat HTTP.
