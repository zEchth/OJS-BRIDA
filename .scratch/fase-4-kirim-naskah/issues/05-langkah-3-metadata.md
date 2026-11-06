# 05: Langkah 3 — Metadata naskah

**What to build:** Author mengisi judul, subjudul, prefix, abstrak, kata kunci, dan komentar untuk editor. Draft boleh disimpan tidak lengkap; kelengkapan diperiksa saat kirim.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q7; story 22–25).

**Blocked by:** 02

**Status:** resolved

- [x] Kolom: judul (maks 255), subjudul, prefix, abstrak (maks 3000 karakter), komentar untuk editor, kata kunci (3 sampai 8 butir, disimpan sebagai array di `keywords`).
- [x] Menyimpan langkah ini mewajibkan judul (supaya draft yang sudah diisi bisa dikenali di Naskah Saya); kolom lain boleh kosong sampai kirim.
- [x] Validasi kata kunci: jumlah, panjang tiap butir, dan duplikat dibersihkan.
- [x] Data yang sudah tersimpan terisi ulang saat langkah dibuka lagi.
- [x] Naskah yang bukan draft tidak bisa diubah (ditolak).
- [x] Tes HTTP: simpan lengkap, simpan sebagian, kata kunci di luar 3–8 ditolak saat kirim, batas panjang, naskah milik orang lain → 404/403, naskah terkirim ditolak.

## Comments

- `GET/PUT /submissions/{submission}/metadata` (`wizard.metadata`, `wizard.metadata.update`); setelah simpan menuju `wizard.confirm` (kerangka sampai tiket 07, menolak bila judul masih kosong).
- Kata kunci diisi sebagai **satu isian teks** (dipisah koma, titik koma, atau baris baru), diubah menjadi array tanpa duplikat (tanpa membedakan huruf besar/kecil) di `prepareForValidation`. Maks 8 butir dan 60 karakter per butir saat simpan; kosong disimpan sebagai NULL. **Minimal 3 butir dan abstrak wajib** sengaja tidak diperiksa di sini (draft boleh tidak lengkap); itu diperiksa saat kirim di tiket 07.
- Batas: judul/subjudul 255, prefix 50, abstrak 3000, komentar untuk editor 5000 (angka terakhir dipilih di tiket ini; spec tidak menyebutnya).
- `UpdateMetadataRequest::authorize` mensyaratkan pemilik + draft + persyaratan disetujui + naskah utama ada (403 bila tidak), sehingga langkah tidak bisa dilewati lewat endpoint.
- Bug yang ditemukan tes dan diperbaiki: `\R` tidak boleh di dalam character class regex (500); diganti `\r\n`.
- Panel penulis (tiket 06) akan menempati halaman yang sama.
- 296 tes lulus (+20); Pint bersih.
