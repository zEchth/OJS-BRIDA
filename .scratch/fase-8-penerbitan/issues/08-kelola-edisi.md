# 08: EIC membuat dan mengelola edisi

**What to build:** Menu Edisi untuk EIC: daftar dengan filter status, buat, ubah, dan arsipkan edisi (volume, nomor, tahun, judul, deskripsi), status awal `draft`.

**Blocked by:** 06.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Kombinasi volume, nomor, tahun unik per jurnal dan tervalidasi.
- [x] Hanya EIC jurnal itu yang bisa; jurnal lain dan peran lain ditolak.
- [x] Edisi `published` tidak bisa diubah selain koreksi halaman.
- [x] Tes lulus.

## Comments

- Menu "Edisi" di sidebar EIC (`journal.editorial.issues.*`): daftar (cari volume/nomor/judul, filter status, paginasi, jumlah artikel, tanpa edisi arsip secara bawaan), buat, ubah, dan arsipkan. Edisi baru selalu `draft`; status dan jurnal tidak bisa diisi dari form.
- `IssuePolicy` + `IssueRequest` (otorisasi sebelum validasi): hanya EIC aktif di jurnal. `update` hanya untuk `draft` dan `scheduled`; edisi `published` dan `archived` terkunci penuh (koreksi halaman artikel ada di tiket 09). `archive` hanya untuk edisi `draft` yang belum berisi artikel, agar tidak ada artikel tertinggal; fitur pulihkan ditambahkan atas permintaan pengguna (lihat di bawah).
- Kombinasi volume + nomor + tahun unik per jurnal divalidasi di form (pesan jelas) selain constraint database; kombinasi yang sama di jurnal lain diizinkan.
- `Issue` kini punya `label()` ("Vol. 3 No. 2 (2026)"), `statusLabel()`, `statusTone()`, `isEditable()`; `IssueFactory::draft()`.
- Tes: `tests/Feature/Editorial/IssueManagementTest.php`.
- **Pulihkan dari arsip** (`issues.restore`, `IssuePolicy::restore`): hanya untuk edisi `archived`, hasilnya `draft`, hanya EIC jurnal itu; tombol ikon di daftar (terlihat lewat filter Diarsipkan). Edisi terbit tetap tidak bisa diarsipkan. Edisi baru dengan kombinasi yang sama dengan edisi arsip tetap ditolak (constraint unik), dengan petunjuk di form agar memulihkan atau mengubah edisi arsip itu.
