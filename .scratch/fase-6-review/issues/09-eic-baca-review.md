# 09: EIC baca-saja review dan penanda Siap dievaluasi

**What to build:** EIC membuka review, riwayat, dan lampiran dari detail naskah editorial (baca-saja, tanpa notifikasi edit). Daftar dan detail SE menampilkan penanda **Siap dievaluasi** bila semua undangan aktif `completed` (minimal satu); status naskah tidak berubah. Story 17, 35.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 07 (dan 08 untuk lampiran)

**Status:** resolved

- [x] EIC aktif di jurnal naskah dapat membaca review, riwayat, dan mengunduh lampiran; peran lain (Admin, Author, SE lain) 403.
- [x] Penanda `Siap dievaluasi` muncul tepat saat kondisi terpenuhi; undangan `declined`/`cancelled` tidak dihitung; status dan tahap tidak berubah.
- [x] Tes HTTP: akses EIC, penanda (0 undangan, sebagian selesai, semua selesai), isolasi jurnal; Pint bersih.

## Comments

- EIC: detail naskah editorial (`journal.editorial.submissions.show`) menampilkan panel Reviewer yang sama dengan SE (partial `editorial.partials.reviewers-panel`) dalam mode baca-saja (`$canManage = false`: tanpa cari/undang/batalkan), lengkap dengan rekomendasi, kedua komentar, lampiran, dan riwayat versi. Panel hanya tampil bila naskah punya review. Tanpa notifikasi edit untuk EIC.
- Unduh lampiran EIC: `journal.editorial.submissions.reviews.files.download` (grup `role:eic`, scoped binding naskah → review → berkas), ability `downloadReviewFileAsEditor` (= `viewAsEditor`). Hanya lampiran yang pernah tercantum di versi terkirim; draft dan lampiran review lain = 404; peran lain = 403.
- Penanda: `Submission::scopeReadyForEvaluation` / `isReadyForEvaluation()` = status `in_review`, ada ronde `open` dengan minimal satu review `completed` dan tanpa review `invited`/`accepted`; `declined`/`cancelled` diabaikan. Tampil sebagai badge "Siap dievaluasi" di detail naskah (EIC dan SE) dan di daftar Naskah Saya SE. Status dan tahap naskah tidak berubah.
- Tes baru: `tests/Feature/Editorial/EicReviewAccessTest.php` (24). Pint bersih. Tampilan belum dilihat di browser.
