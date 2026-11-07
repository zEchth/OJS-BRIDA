# 07: Edit review dan riwayat versi

**What to build:** Reviewer mengedit review yang sudah dikirim selama ronde `open` dan naskah masih `in_review`. Tiap perubahan menambah versi; edit tanpa perubahan tidak. Riwayat versi terlihat oleh reviewer pemilik dan SE, tidak oleh author atau reviewer lain; SE diberi notifikasi. Story 28–29, 33–34, 36.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 06

**Status:** ready-for-agent

- [ ] Edit menambah `review_revisions` versi berikutnya dan memperbarui `reviews`; `submitted_at` tidak berubah.
- [ ] Edit tanpa perubahan tidak membuat versi; edit terkunci bila ronde ditutup atau naskah bukan `in_review`.
- [ ] Halaman riwayat memuat semua versi (termasuk komentar rahasia) untuk reviewer pemilik dan SE; reviewer lain dan Author 403.
- [ ] Notifikasi `review_updated` ke SE dan satu `submission_logs` tanpa isi review.
- [ ] Tes HTTP: versi, tanpa-perubahan, penguncian, otorisasi, kebocoran; Pint bersih.
