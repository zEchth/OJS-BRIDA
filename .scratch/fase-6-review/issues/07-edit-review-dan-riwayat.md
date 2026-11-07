# 07: Edit review dan riwayat versi

**What to build:** Reviewer mengedit review yang sudah dikirim selama ronde `open` dan naskah masih `in_review`. Tiap perubahan menambah versi; edit tanpa perubahan tidak. Riwayat versi terlihat oleh reviewer pemilik dan SE, tidak oleh author atau reviewer lain; SE diberi notifikasi. Story 28–29, 33–34, 36.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 06

**Status:** resolved

- [x] Edit menambah `review_revisions` versi berikutnya dan memperbarui `reviews`; `submitted_at` tidak berubah.
- [x] Edit tanpa perubahan tidak membuat versi; edit terkunci bila ronde ditutup atau naskah bukan `in_review`.
- [x] Halaman riwayat memuat semua versi (termasuk komentar rahasia) untuk reviewer pemilik dan SE; reviewer lain dan Author 403.
- [x] Notifikasi `review_updated` ke SE dan satu `submission_logs` tanpa isi review.
- [x] Tes HTTP: versi, tanpa-perubahan, penguncian, otorisasi, kebocoran; Pint bersih.

## Comments

- `ReviewSubmitter::update` (satu service dengan `submit`; penjaga dipakai bersama): review harus `completed`, ronde `open`, naskah `in_review`. Isi dibandingkan setelah `trim` (komentar editor kosong = NULL); tanpa perubahan mengembalikan `false` (tanpa versi, log, atau notifikasi; pesan "Tidak ada perubahan pada review"). Perubahan menambah versi `max + 1`, menyalin daftar lampiran dari versi sebelumnya, tidak mengubah `submitted_at`.
- `ReviewPolicy::edit`: milik reviewer, peran aktif, status `completed`, naskah `in_review`, ronde `open`. Terkunci = 403 pada PUT dan form diganti pesan "terkunci". Route `journal.review.update` (PUT). Validasi dipakai bersama dengan kirim.
- Riwayat versi (terbaru di atas, termasuk komentar rahasia) tampil di halaman naskah reviewer pemilik dan di panel Reviewer Section Editor; hanya tampil bila ada lebih dari satu versi. Author dan reviewer lain tidak melihatnya (tes). Tampilan untuk EIC menyusul di tiket 09 lewat partial `editorial.partials.review-versions`.
- Log `review_updated` (tanpa isi) dan notifikasi `review_updated` ke SE.
- Tes baru: `tests/Feature/Reviewer/EditReviewTest.php` (21). Total 678 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
