# 05: Langkah 3 — Metadata naskah

**What to build:** Author mengisi judul, subjudul, prefix, abstrak, kata kunci, dan komentar untuk editor. Draft boleh disimpan tidak lengkap; kelengkapan diperiksa saat kirim.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q7; story 22–25).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Kolom: judul (maks 255), subjudul, prefix, abstrak (maks 3000 karakter), komentar untuk editor, kata kunci (3 sampai 8 butir, disimpan sebagai array di `keywords`).
- [ ] Menyimpan langkah ini mewajibkan judul (supaya draft yang sudah diisi bisa dikenali di Naskah Saya); kolom lain boleh kosong sampai kirim.
- [ ] Validasi kata kunci: jumlah, panjang tiap butir, dan duplikat dibersihkan.
- [ ] Data yang sudah tersimpan terisi ulang saat langkah dibuka lagi.
- [ ] Naskah yang bukan draft tidak bisa diubah (ditolak).
- [ ] Tes HTTP: simpan lengkap, simpan sebagian, kata kunci di luar 3–8 ditolak saat kirim, batas panjang, naskah milik orang lain → 404/403, naskah terkirim ditolak.

## Comments
