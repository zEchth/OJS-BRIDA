# 03: Copy Editor mengerjakan dan mengirim ke author

**What to build:** Dasbor Copy Editor (kartu Ditugaskan/Dikerjakan/Selesai/Terlambat) menaut ke halaman tugas. Copy Editor mengunduh naskah final, mengunggah satu atau lebih berkas hasil sunting ke S3 lewat controller + Policy, menulis catatan untuk author, lalu mengirim ke author. Status `assigned` menjadi `in_progress` di unggahan pertama; berkas terkunci setelah kirim.

**Blocked by:** 02.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Hanya Copy Editor yang ditugaskan yang bisa membuka tugas dan mengunggah; lainnya ditolak.
- [ ] Berkas divalidasi seperti berkas naskah (tipe dari isi, batas ukuran) dan disimpan `file_stage = copyedit`, `file_type = copyedited` di path jurnal.
- [ ] Kirim butuh minimal satu berkas; setelah kirim tidak bisa unggah atau hapus.
- [ ] Notifikasi ke author saat dikirim; log tercatat.
- [ ] Kartu dasbor Copy Editor sama persis dengan daftar tugas.
- [ ] Tes lulus termasuk kasus negatif otorisasi.

## Catatan desain (dari tiket 02)

- Sisi editorial (SE/EIC) melihat hasil sunting dan catatan di bagian Copyediting pada halaman detail naskah (panel dan utas dari tiket 02), bukan halaman terpisah.
