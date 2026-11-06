# 01: Kelola template manuskrip (tambah, ubah, ganti berkas, hapus)

**What to build:** Admin Jurnal membuka tab "Template Manuskrip" di Halaman Jurnal, mengunggah berkas template beserta label, bahasa, dan jenis naskah (opsional), lalu mengubah, mengganti berkas, menonaktifkan, atau menghapusnya. Berkas tersimpan di S3 dengan nama UUID. Ini sekaligus menetapkan pola unggah berkas S3 untuk Fase 4.

Lihat spec: `.scratch/3c-2-berkas-jurnal/spec.md` (keputusan 2, 3, 6).

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Model `JournalTemplate` + `JournalTemplateFactory`; relasi `Journal::templates()` (dipakai scoped binding `{template}`).
- [x] Berkas disimpan di `journals/{id}/templates/{uuid}.{ext}` pada disk `s3`; nama asli, MIME, dan ukuran dicatat.
- [x] Format DOCX/DOC/ODT/RTF/PDF, maks 10 MB, divalidasi dari isi berkas. Format lain (php, exe, png, zip) ditolak.
- [x] Label wajib; berkas wajib saat tambah; jenis naskah harus milik jurnal yang sama.
- [x] Ubah tanpa berkas baru mempertahankan berkas lama; dengan berkas baru, objek lama dihapus dari S3.
- [x] Hapus template juga menghapus objek S3-nya.
- [x] Tab "Template Manuskrip" di `<x-content-tabs>` aktif; komponen `<x-file-field>`; view daftar+tambah dan view ubah.
- [x] Tes (`TemplateTest`, `Storage::fake('s3')`): unggah, format ditolak, >10 MB, wajib isi, jenis naskah jurnal lain, ganti berkas, tanpa ganti berkas, hapus.

## Comments

- Tiket ditulis setelah pekerjaan selesai (menyusul permintaan pengguna).
- Objek lama dihapus setelah baris DB diperbarui, agar tidak ada baris yang menunjuk berkas hilang.
