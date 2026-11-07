# 08: Lampiran review

**What to build:** Reviewer melampirkan berkas pada review (unggah, ganti, hapus) dengan pola unggah/unduh S3 seperti berkas naskah. Daftar lampiran disimpan di snapshot riwayat; berkas lama tidak dihapus dari S3. Story 27, 37.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 07

**Status:** ready-for-agent

- [ ] Berkas tersimpan di `submission_files` dengan `file_stage = review`, `file_type = review_attachment`, `review_round_id`, `review_id`, `uploaded_by` reviewer; jenis dan ukuran sama dengan berkas naskah.
- [ ] Ganti/hapus saat edit membuat versi baru; snapshot versi lama tetap menyebut berkas lama dan berkasnya masih di S3.
- [ ] Unduh lewat controller + Policy hanya untuk reviewer pemilik, SE naskah, dan EIC; Author dan reviewer lain 403; `visible_to_author` tetap 0.
- [ ] Tes HTTP dengan `Storage::fake('s3')`: unggah, ganti, hapus, unduh per peran, isolasi; Pint bersih.
