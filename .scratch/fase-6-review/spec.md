# Spec: Fase 6 — Section Editor Mengundang Reviewer, Reviewer Menelaah

Status: ready-for-agent

Dikerjakan setelah Fase 5 (sudah digabung ke `main`; branch kerja `fase-6-review`). Memakai pola Fase 4 dan 5: `SubmissionPolicy` yang diperluas, scoped bindings `j/{journal:slug}`, service bertransaksi + `lockForUpdate`, otorisasi sebelum validasi, `submission_logs` dengan daftar putih aksi, `SubmissionNotifier`, unggah/unduh S3 lewat controller + Policy.

## Problem Statement

Setelah EIC meneruskan naskah ke review (Fase 5), naskah berhenti di `in_review` tahap `editor_assignment`. Section Editor yang ditugaskan belum bisa membuka naskahnya, belum punya halaman "Naskah Saya", dan belum bisa mengundang reviewer. Reviewer belum punya halaman apa pun: tidak bisa menerima atau menolak undangan, membaca naskah (tanpa identitas author), maupun mengirim review. Alur editorial macet sebelum Fase 7.

## Solution

Section Editor membuka **Naskah Saya**, memilih naskah yang ditugaskan, lalu mengundang satu atau lebih reviewer dari daftar Reviewer aktif di jurnal itu. Undangan pertama membuat **ronde review 1**. Reviewer menerima atau menolak (alasan wajib bila menolak). Reviewer yang menerima membaca naskah dalam mode **double-blind** (tanpa nama author, hanya berkas yang ditandai `visible_to_reviewer`), lalu mengirim review: rekomendasi, komentar untuk author, komentar rahasia untuk editor, dan boleh melampirkan berkas.

Review yang sudah dikirim **masih bisa diedit** selama ronde terbuka dan naskah masih `in_review`. Setiap kirim/edit menyimpan satu versi di riwayat (termasuk daftar berkas), dan Section Editor mendapat notifikasi saat review diedit. Riwayat lengkap terlihat oleh reviewer pemilik, Section Editor naskah, dan EIC (baca-saja), tidak pernah oleh author maupun reviewer lain. Bila semua undangan aktif sudah `completed`, naskah ditandai **Siap dievaluasi** (hanya penanda; status tidak berubah). Rekomendasi Section Editor ke EIC dan keputusan EIC adalah Fase 7.

## User Stories

Akses Section Editor
1. Sebagai Section Editor, saya ingin membuka naskah yang ditugaskan kepada saya, supaya saya bisa mengelola reviewnya.
2. Sebagai Section Editor, saya ingin halaman "Naskah Saya" hanya berisi naskah yang ditugaskan kepada saya di jurnal URL, supaya tidak tercampur.
3. Sebagai Section Editor, saya ingin membaca semua data naskah dan mengunduh semua berkas tahap `submission` (termasuk yang tidak terlihat reviewer), supaya saya bisa menilai sebelum mengundang.
4. Sebagai Section Editor, saya tidak boleh membuka naskah milik SE lain atau jurnal lain, supaya data tidak bocor.
5. Sebagai Section Editor yang peran SE-nya dinonaktifkan, saya kehilangan akses ke naskah, supaya otorisasi mengikuti peran aktif.
6. Sebagai Section Editor yang juga penulis naskah itu, saya tidak boleh mengelola reviewnya, supaya tidak ada konflik kepentingan.
7. Sebagai Section Editor, saya ingin dasbor memuat kartu "Naskah saya", "Perlu reviewer", "Perlu evaluasi", dan "Terlambat" yang menaut ke daftar, supaya saya tahu tugas saya.

Mengundang reviewer
8. Sebagai Section Editor, saya ingin mencari reviewer berdasarkan nama atau email dari akun berperan Reviewer aktif di jurnal ini, supaya undangan tepat sasaran.
9. Sebagai Section Editor, saya tidak boleh mengundang penulis atau co-author berakun dari naskah yang sama, supaya tidak ada konflik kepentingan.
10. Sebagai Section Editor, saya tidak boleh mengundang akun nonaktif atau reviewer jurnal lain.
11. Sebagai Section Editor, saya ingin undangan pertama membuat ronde 1 dan memindahkan tahap naskah dari `editor_assignment` ke `reviewer_response`, supaya status tahap benar.
12. Sebagai Section Editor, saya ingin undangan memuat `response_due_at` dari pengaturan tahap `reviewer_response` jurnal, supaya reviewer tahu batas menjawab.
13. Sebagai Section Editor, saya tidak ingin satu reviewer punya dua undangan aktif di ronde yang sama, supaya tidak duplikat.
14. Sebagai Section Editor, saya ingin mengundang ulang reviewer yang pernah menolak/dibatalkan di ronde yang sama dengan mengaktifkan kembali barisnya (status kembali `invited`) dan tercatat di log, supaya aturan unique tidak dilanggar.
15. Sebagai Section Editor, saya ingin membatalkan undangan atau review yang berjalan (status `cancelled`), supaya saya bisa mengganti reviewer yang tidak responsif.
16. Sebagai Section Editor, saya ingin melihat daftar reviewer per naskah dengan status (diundang, diterima, ditolak beserta alasan, selesai, dibatalkan), tenggat, dan rekomendasi, supaya saya memantau progres.
17. Sebagai Section Editor, saya ingin penanda "Siap dievaluasi" muncul bila semua undangan aktif sudah `completed` (dan ada minimal satu), supaya saya tahu kapan lanjut. Status naskah tidak berubah.

Reviewer: undangan
18. Sebagai Reviewer, saya ingin halaman Undangan berisi undangan yang menunggu jawaban, dengan judul, abstrak, seksi, dan batas menjawab, supaya saya bisa memutuskan.
19. Sebagai Reviewer, saya ingin menerima undangan, supaya review dimulai dan `deadline` dihitung dari `responded_at` + durasi tahap `review`.
20. Sebagai Reviewer, saya ingin menolak undangan dengan alasan wajib, supaya Section Editor mencari penggantinya.
21. Sebagai Reviewer, saya tidak ingin undangan yang sudah dijawab/dibatalkan dijawab lagi (dua kali klik, tab ganda).
22. Sebagai Reviewer, saya hanya melihat undangan milik saya, supaya privasi terjaga.

Reviewer: menelaah dan mengirim review
23. Sebagai Reviewer, saya ingin halaman "Review Berjalan" untuk undangan yang sudah saya terima, dengan sisa waktu dan penanda mendekati tenggat.
24. Sebagai Reviewer, saya ingin membaca naskah tanpa nama author, afiliasi, email, co-author, dan metadata yang menyingkap author, supaya review double-blind.
25. Sebagai Reviewer, saya hanya ingin bisa mengunduh berkas yang ditandai `visible_to_reviewer`, dan hanya setelah menerima undangan.
26. Sebagai Reviewer, saya ingin mengirim review: rekomendasi (accept, minor_revision, major_revision, reject), komentar untuk author (wajib, minimal 10 karakter), komentar rahasia untuk editor (opsional).
27. Sebagai Reviewer, saya ingin melampirkan berkas review (pola unggah sama dengan berkas naskah), supaya saya bisa memberi anotasi. Minimal satu lampiran **wajib** sebelum review dapat dikirim: tombol Kirim review nonaktif selama lampiran kosong dan server menolak pengiriman tanpa lampiran.
28. Sebagai Reviewer, saya ingin mengedit review yang sudah terkirim selama ronde terbuka dan naskah masih `in_review`, termasuk mengganti/menghapus lampiran. Lampiran terakhir pada review yang sudah terkirim tidak boleh dihapus; unggah pengganti dahulu, baru hapus yang lama.
29. Sebagai Reviewer, saya ingin riwayat versi review saya terlihat, supaya jelas apa yang berubah.
30. Sebagai Reviewer, saya ingin halaman "Riwayat" berisi review selesai, ditolak, dan dibatalkan.
31. Sebagai Reviewer, saya tidak boleh melihat review reviewer lain.
32. Sebagai Reviewer, saya tidak boleh mengirim/mengedit review bila undangan saya `cancelled`, `declined`, atau belum diterima.

Riwayat dan transparansi
33. Sebagai Section Editor, saya ingin melihat review terbaru dan seluruh riwayat versinya (termasuk komentar rahasia dan lampiran), supaya saya tahu apa yang berubah.
34. Sebagai Section Editor, saya ingin notifikasi in-app `review_updated` setiap review diedit.
35. Sebagai EIC, saya ingin membuka halaman baca-saja review dan riwayatnya untuk naskah di jurnal saya (tanpa notifikasi edit).
36. Sebagai Author, saya tidak pernah melihat riwayat review, komentar rahasia, identitas reviewer, maupun berkas review dalam Fase 6.
37. Sebagai Section Editor, saya ingin mengunduh lampiran review lewat controller + Policy.

Notifikasi dan dasbor
38. Sebagai Reviewer, saya ingin notifikasi `reviewer_invited` yang menaut ke halaman Undangan.
39. Sebagai Section Editor, saya ingin notifikasi `review_accepted`, `review_declined`, `review_submitted` untuk naskah saya.
40. Sebagai Reviewer, saya ingin dasbor berisi "Undangan menunggu", "Review berjalan", "Selesai", dan "Mendekati tenggat" yang menaut ke halaman terkait.
41. Sebagai pengguna, saya ingin notifikasi naskah menaut ke halaman naskah yang relevan bagi peran saya (menutup backlog Fase 5).

Isolasi dan integritas
42. Sebagai pengguna di dua jurnal, saya ingin semua halaman mengikuti jurnal di URL; ID naskah/review jurnal lain mengembalikan 404.
43. Sebagai pemilik sistem, saya ingin setiap perubahan (undang, terima, tolak, batal, kirim, edit) tercatat di `submission_logs` tanpa memuat isi review.
44. Sebagai pemilik sistem, saya ingin transisi ini aman dari balapan (dua klik, dua SE) lewat transaksi + `lockForUpdate`.

## Implementation Decisions

**Lingkup dan alur**
- Fase 6 berhenti saat review masuk dan SE bisa melihatnya. Tidak ada rekomendasi SE, keputusan EIC, atau status `awaiting_decision` (Fase 7). Naskah tetap `in_review`.
- Ronde review 1 dibuat bersamaan dengan undangan reviewer pertama; Fase 5 tidak diubah. Tahap kecil bergerak `editor_assignment → reviewer_response` saat ronde dibuat. Tahap berikutnya (`review`) ditentukan sebagai berikut: setelah minimal satu reviewer menerima, tahap naskah menjadi `review`; tenggat naskah (`due_at`) mengikuti aturan `StageDueDate`. Penentuan persis diputuskan di tiket terkait dan dicatat di Comments tiket.
- Penutupan ronde, ronde baru, dan pergantian SE di luar Fase 6.

**Otorisasi (SubmissionPolicy diperluas, aturan pemilik dan EIC tidak berubah)**
- Kemampuan baru untuk Section Editor: lihat naskah, unduh berkas tahap `submission`, kelola review. Syarat: `section_editor_id` = dirinya, peran SE aktif di jurnal naskah, bukan penulis naskah itu, akun aktif.
- Kemampuan Reviewer berbasis baris `reviews` miliknya: lihat naskah versi aman reviewer hanya bila status `accepted`/`completed`; lihat undangan sendiri bila `invited`; unduh hanya berkas `visible_to_reviewer`.
- EIC mendapat akses baca review dan riwayat di jurnalnya. Admin Jurnal dan Admin Sistem tetap tanpa akses isi naskah (keputusan 11/27 di Progress.md).
- Otorisasi sebelum validasi (403 sebelum 422), seperti Fase 4–5.

**Kandidat reviewer**
- Akun aktif + peran Reviewer aktif di jurnal naskah + bukan penulis/co-author berakun. Pencarian nama/email saja, tanpa pencocokan keahlian. Unique `(review_round_id, reviewer_id)` dipertahankan; undangan ulang mengaktifkan kembali baris lama dan menulis log.

**Tenggat**
- Undangan: `response_due_at` dari tahap `reviewer_response`. Terima: `deadline` = `responded_at` + durasi tahap `review`. Perpanjangan tenggat, pengingat, dan pembatalan otomatis karena lewat tenggat: Fase 9. Pembatalan manual SE masuk Fase 6.

**Blind**
- `double_blind` ditegakkan penuh: reviewer tidak menerima nama/afiliasi/email author, co-author, dan data pelaku riwayat; hanya berkas `visible_to_reviewer`. `single_blind` dan `open` diperlakukan seperti `double_blind` untuk sementara, dengan tes yang menyatakan perilaku itu; implementasi penuh masuk backlog.
- View reviewer dibangun dari data terpilih (whitelist), bukan model naskah mentah, supaya field baru tidak bocor tak sengaja.

**Review dan riwayat**
- Isi review: `recommendation`, `comments_to_author` (wajib, min 10, maks 5000), `comments_to_editor` (opsional). `comments_to_editor` tidak pernah masuk view author.
- Kirim pertama = versi 1 dan mengisi `submitted_at`, status `completed`. Kirim pertama mewajibkan minimal satu lampiran review (`ReviewSubmitter::submit` menolak dengan error `review`; tombol pembuka form nonaktif di tampilan). Edit tidak mengubah `submitted_at`. Edit hanya selama ronde `open` dan naskah `in_review`. Edit tanpa perubahan tidak membuat versi.
- Tabel baru `review_revisions` (skema v3.3, migration + `docs/schema.sql`): `review_id`, `version_number`, `recommendation`, `comments_to_author`, `comments_to_editor`, daftar berkas (JSON: id/nama/ukuran), `created_at`. Unique `(review_id, version_number)`. `reviews` menyimpan versi terbaru.
- Riwayat terlihat oleh reviewer pemilik, SE naskah, dan EIC (baca-saja); tidak oleh author atau reviewer lain.
- Edit mengirim notifikasi `review_updated` ke SE dan satu `submission_logs` tanpa isi review.

**Berkas review**
- Memakai `submission_files` dengan `file_stage = review`, `file_type = review_attachment`, `review_round_id`, `uploaded_by` = reviewer. Kolom baru: `review_id` (FK ke `reviews`, nullable) dan `visible_to_author` (default 0; hanya disiapkan, dipakai Fase 7).
- Aturan jenis/ukuran sama dengan berkas naskah. Lampiran draft (sebelum kirim) boleh dihapus bebas, tetapi setelah review terkirim lampiran terakhir tidak bisa dihapus (`ReviewAttachmentManager::remove`; tombol hapus nonaktif), jadi mengganti lampiran berarti unggah pengganti lalu hapus yang lama. Berkas yang dihapus/diganti saat edit tetap ada di S3 dan di snapshot riwayat. Unduh lewat controller + Policy; berkas hanya terlihat reviewer pemilik, SE naskah, EIC. Tidak pernah `visible_to_reviewer` bagi reviewer lain.
- Pembersihan metadata berkas (identitas reviewer di properti dokumen) tidak dikerjakan.

**Halaman dan menu**
- Section Editor: Dasbor, Naskah Saya, (Evaluasi Review dan Periksa Revisi tetap "segera"). Detail naskah SE memuat daftar reviewer, form undang, review dan riwayat.
- Reviewer: Dasbor, Undangan, Review Berjalan, Riwayat.
- EIC: halaman baca-saja review/riwayat dari detail naskah editorial.
- Mengikuti `docs/UI.md`; komponen Blade yang ada dipakai ulang.

**Notifikasi** (via `SubmissionNotifier`, dalam transaksi yang sama): `reviewer_invited` (reviewer), `review_accepted`, `review_declined`, `review_submitted`, `review_updated` (SE). Tipe baru ditambahkan ke komentar skema. Notifikasi naskah mendapat tautan ke halaman yang sesuai peran penerima.

**Dasbor**
- SE: kartu dihitung dari data nyata dengan definisi yang sama dengan daftar. Reviewer: empat kartu seperti UI.md. "Terlambat/mendekati tenggat" memakai `response_due_at` atau `deadline`.

**Service dan model**
- Service bertransaksi + `lockForUpdate` untuk: mengundang/membatalkan, menjawab undangan, mengirim/mengedit review. Model baru: `ReviewRound`, `Review`, `ReviewRevision` (+ factory). Semua log lewat daftar putih aksi `submission_logs`.

## Testing Decisions

- **Seam tunggal: HTTP feature test (Pest)** seperti Fase 4–5: panggil route sebagai pengguna terautentikasi dan amati respons, database, `Storage::fake('s3')`, dan `user_notifications`. Tes tidak memeriksa implementasi service.
- Tes baik = perilaku eksternal: siapa boleh/tidak, perubahan status/tahap, isi riwayat, log, notifikasi, dan apa yang tampil/tidak tampil bagi tiap peran.
- Yang diuji: (1) akses SE (ditugaskan/bukan, nonaktif, penulis sendiri, jurnal lain 404); (2) daftar Naskah Saya SE; (3) undang (kandidat valid/tidak, ronde 1 dibuat, tahap, `response_due_at`, duplikat, undang ulang, batal); (4) jawab undangan (terima/tolak, alasan wajib, `deadline`, idempotensi, milik orang lain 403/404); (5) blind (view reviewer tanpa author, berkas non-visible 403, sebelum terima 403); (6) kirim review (validasi, versi 1, `submitted_at`, status, wajib lampiran); (7) edit (versi baru, tanpa perubahan tidak bertambah, terkunci bila ronde ditutup/naskah bukan `in_review`, `submitted_at` tetap); (8) berkas review (unggah, ganti, hapus tetap di snapshot, lampiran terakhir tidak bisa dihapus setelah kirim, akses reviewer/SE/EIC, author dan reviewer lain 403); (9) kebocoran ke author (komentar rahasia, riwayat, identitas reviewer tidak tampil); (10) EIC baca-saja; (11) penanda "Siap dievaluasi"; (12) notifikasi lima kejadian + tautan; (13) dasbor SE dan reviewer; (14) isolasi jurnal; (15) dua aksi berurutan pada baris yang sama; (16) perilaku sementara `single_blind`/`open`.
- **Prior art:** `tests/Feature/Editorial/SendToReviewTest.php`, `ScreeningNotificationsTest.php`, `SubmissionDetailTest.php`, `tests/Feature/Submissions/WizardSubmitTest.php`, `DeleteAndWithdrawTest.php`, `SubmissionPolicyTest.php`, `tests/Feature/Manage/JournalIsolationTest.php`, helper `userWithRole()`, `grantRole()`, `insertSubmission()` di `tests/Pest.php`.

## Out of Scope

- Rekomendasi Section Editor ke EIC, keputusan EIC, status `awaiting_decision`, revisi author, ronde baru, penutupan ronde (Fase 7).
- Menampilkan komentar review/berkas ke author (Fase 7; kolom `visible_to_author` hanya disiapkan).
- Mengganti Section Editor setelah ditugaskan.
- Perpanjangan tenggat, pengingat, pembatalan otomatis lewat tenggat, email (Fase 9).
- `single_blind` dan `open` penuh; pembersihan metadata berkas; pencocokan keahlian reviewer.
- Pendaftaran reviewer baru lewat undangan email untuk akun yang belum ada.

## Further Notes

- Pembaruan pasca-implementasi: lampiran review wajib (keputusan 47a di Progress.md). Helper tes `attachReviewFile()` di `tests/Pest.php` memasang lampiran sebelum tes mengirim review.

- Seam tes sama dengan Fase 4–5 (satu seam HTTP); mohon dikoreksi bila ingin seam lain.
- Branch: `fase-6-review` dari `main`.
- Migration baru (skema v3.3): tabel `review_revisions`; kolom `review_id` dan `visible_to_author` di `submission_files`; tipe notifikasi baru. Wajib memperbarui `docs/schema.sql` dan Progress.md.
- Setiap file Blade baru di Docker Windows perlu `docker compose restart node` agar CSS Tailwind dibuat (Progress §8).
- Jalankan `vendor/bin/pint --dirty --format agent` dan tes sebelum menutup tiap tiket.
- `docs/` tidak punya `GLOSSARY.md` maupun `docs/adr/`; bahasa domain mengikuti Progress.md.
