# 06: Notifikasi in-app dan dasbor EIC

**What to build:** Empat notifikasi in-app: ke semua EIC aktif saat naskah dikirim; ke Section Editor saat ditugaskan; ke Author saat desk reject; ke Author saat naskah diteruskan ke review. Kartu dasbor EIC "Menunggu Screening" dan "Terlambat" berisi tautan ke antrean (dengan filter terlambat) dan definisinya sama dengan antrean.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 47–51, 53–54; keputusan Notifikasi dan Dasbor).

**Blocked by:** 03, 04

**Status:** resolved

- [x] Hook kirim naskah (`SubmissionSubmitter`) membuat notifikasi untuk EIC aktif jurnal itu; tanpa email.
- [x] Notifikasi SE, desk reject, dan teruskan ke review dibuat di dalam transaksi keputusan; isi tidak membocorkan identitas EIC ke author.
- [x] Jenis notifikasi baru terdaftar (komentar tipe di skema + `docs/schema.sql` bila perlu).
- [x] Angka dan tautan kartu dasbor EIC sesuai antrean; naskah `in_review` tahap `editor_assignment` tampil "Dalam review" bagi author dan masih bisa ditarik.
- [x] Tes HTTP/feature: penerima tepat, tidak ada duplikasi pada aksi ulang, kartu dasbor; Pint bersih.

## Comments

- `App\Services\SubmissionNotifier` (`submitted`, `sentToReview`, `deskRejected`), dipanggil di dalam transaksi `SubmissionSubmitter` dan `ScreeningDecider`; aksi ditolak/diulang tidak membuat notifikasi. Jenis baru: `submission_received`, `submission_in_review`, `desk_rejected` (+ `editor_assigned` yang sudah ada); komentar tipe di `docs/schema.sql` diperbarui (kolom `VARCHAR`, tanpa migration).
- EIC penerima naskah baru: EIC aktif di jurnal itu (akun aktif), kecuali EIC yang penulis naskah itu. Pesan author tidak memuat nama EIC, alasan, atau catatan internal.
- Dasbor EIC: "Menunggu Screening" dan "Screening Terlambat" (submitted dan `due_at` lewat) kini sama persis dengan antrean dan menaut ke `screening` / `screening?terlambat=1`; kartu "Menunggu Penugasan Editor" dihapus (penugasan kini bagian keputusan screening) dan diganti "Dalam Review" (menaut ke Semua Naskah terfilter). Judul di antrean dasbor menaut ke detail editorial. "Menunggu Keputusan" tetap tanpa tautan (Fase 7).
- Pint merapikan beberapa baris lama di `DashboardData` (hanya perataan).
- Tes baru: `tests/Feature/Editorial/ScreeningNotificationsTest.php` (10). Total 515 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
