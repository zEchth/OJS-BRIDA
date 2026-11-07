# 10: Dasbor SE dan Reviewer, tautan notifikasi

**What to build:** Dasbor SE (Naskah saya, Perlu reviewer, Perlu evaluasi, Terlambat) dan Reviewer (Undangan menunggu, Review berjalan, Selesai, Mendekati tenggat) memakai data nyata dan menaut ke halamannya. Notifikasi menaut ke halaman naskah sesuai peran penerima (menutup backlog Fase 5). Story 7, 40–41.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 04, 09

**Status:** resolved

- [x] Definisi kartu sama dengan daftar yang ditaut (`response_due_at` atau `deadline` untuk terlambat/mendekati tenggat).
- [x] Daftar Notifikasi memuat tautan ke Undangan, Review Berjalan, atau detail naskah SE/EIC/author sesuai tipe dan peran.
- [x] Tidak ada kebocoran lintas jurnal atau peran pada angka kartu.
- [x] Tes HTTP untuk dasbor dan tautan; Pint bersih.

## Comments

- Definisi kartu dan daftar kini berbagi scope Eloquent: `Submission::assignedToEditor`, `active`, `overdue`, `needsReviewer`, `readyForEvaluation`, serta `Review::liveFor` (review reviewer di jurnal dengan status tertentu pada naskah `in_review` di ronde terbuka). `DashboardData` SE dan Reviewer ditulis ulang memakai scope itu (sebelumnya kueri mentah dengan definisi yang berbeda; "Perlu Evaluasi" tadinya hanya stub tahap `editor_evaluation`).
- Dasbor SE: Naskah Saya (aktif), Perlu Reviewer (tanpa review diundang/diterima/selesai di ronde terbuka), Perlu Evaluasi (= Siap dievaluasi), Terlambat. Kartu menaut ke Naskah Saya dengan `?filter=aktif|perlu_reviewer|siap_dievaluasi|terlambat`; daftar punya filter dan chip yang sama. Antrean dasbor menaut ke detail dan menampilkan badge Siap dievaluasi. Naskah yang ditulis SE sendiri tidak dihitung.
- Dasbor Reviewer: Undangan Menunggu → Undangan, Review Berjalan → Review Berjalan, Selesai → Riwayat, Mendekati Tenggat = review diterima dengan `deadline` dalam 3 hari atau sudah lewat → Review Berjalan `?mendekati=1`. Baris dasbor menaut ke Undangan atau halaman review; tanpa nama author.
- Notifikasi: `App\Support\NotificationLink` memberi tautan menurut jenis dan peran penerima, hanya bila penerima masih berhak (Policy/peran); selain itu tampil sebagai teks. Jenis: `submission_received` → detail EIC; `editor_assigned`/`review_accepted`/`review_declined`/`review_submitted`/`review_updated` → detail SE; `submission_in_review`/`desk_rejected` → detail author; `reviewer_invited` → Undangan.
- Tes baru: `tests/Feature/Editorial/ReviewDashboardsTest.php` (19). Pint bersih. Tampilan belum dilihat di browser.
