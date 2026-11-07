# Spec: Fase 7 — Rekomendasi Editor, Keputusan EIC, Revisi, Ronde Ulang

Status: ready-for-agent

Dikerjakan setelah Fase 6 (sudah digabung ke `main`; branch kerja `fase-7-keputusan`). Memakai pola Fase 4–6: `SubmissionPolicy` yang diperluas, scoped bindings `j/{journal:slug}`, service bertransaksi + `lockForUpdate`, otorisasi sebelum validasi, `submission_logs` dengan daftar putih aksi, `SubmissionNotifier`, unggah/unduh S3 lewat controller + Policy, tampilan mengikuti `docs/UI.md`.

## Problem Statement

Setelah reviewer mengirim review (Fase 6), naskah berhenti di `in_review`. Section Editor (SE) belum bisa mengirim rekomendasi ke EIC, EIC belum bisa memutuskan (tolak, revisi, terima), dan author belum bisa melihat hasil keputusan atau mengunggah revisi. Alur editorial macet di tengah, dan halaman "Menunggu Keputusan" EIC masih berstatus "segera".

## Solution

SE yang ditugaskan mengirim **rekomendasi** ke EIC (terima, revisi minor, revisi major, tolak) dengan komentar untuk EIC; ronde review ditutup dan naskah menjadi `awaiting_decision`. EIC memutuskan di halaman **Menunggu Keputusan**: `accept`, `minor_revision`, `major_revision`, atau `reject`, menulis surat keputusan untuk author, memilih komentar reviewer dan lampiran mana yang diteruskan ke author, dan (untuk revisi) menetapkan tenggat. EIC boleh memutuskan tanpa rekomendasi SE.

Author melihat blok **Keputusan** di detail naskahnya. Untuk revisi, author mengunggah berkas revisi dan balasan ke reviewer pada Submission ID yang sama. SE yang ditugaskan memeriksa revisi dalam satu form: bila perlu review ulang, dibuat **ronde baru** dan reviewer ronde sebelumnya yang sudah menyelesaikan review otomatis ditambahkan (boleh dibatalkan, boleh menambah reviewer lain); bila tidak, SE langsung mengirim rekomendasi baru ke EIC.

## User Stories

Rekomendasi Section Editor
1. Sebagai Section Editor, saya ingin mengirim rekomendasi (accept, minor_revision, major_revision, reject) beserta komentar untuk EIC, supaya EIC punya masukan terstruktur.
2. Sebagai Section Editor, saya hanya boleh mengirim rekomendasi bila ada minimal satu review `completed` di ronde terbuka, supaya rekomendasi berdasar data.
3. Sebagai Section Editor, saya ingin diberi peringatan dan konfirmasi bila masih ada undangan aktif saat mengirim, supaya saya sadar ronde akan ditutup.
4. Sebagai Section Editor, saya ingin ronde review ditutup dan naskah menjadi `awaiting_decision` (tahap `eic_decision`) saat rekomendasi terkirim, supaya review dan lampiran terkunci.
5. Sebagai Section Editor, saya tidak ingin rekomendasi bisa diubah setelah dikirim, supaya jejak keputusan jelas.
6. Sebagai Section Editor, saya hanya boleh mengirim rekomendasi untuk naskah yang ditugaskan kepada saya dan masih `in_review`; ganda-klik tidak membuat dua rekomendasi.
7. Sebagai Section Editor, saya ingin melihat ringkasan semua review ronde itu (rekomendasi, komentar, komentar rahasia, lampiran) di halaman rekomendasi, supaya saya menimbang dengan lengkap.

Keputusan EIC
8. Sebagai EIC, saya ingin halaman "Menunggu Keputusan" yang berisi naskah `awaiting_decision` jurnal ini, dengan filter, pencarian, dan paginasi, supaya saya tahu antrean saya.
9. Sebagai EIC, saya ingin kartu dasbor "Menunggu Keputusan" menaut ke halaman itu dengan jumlah yang sama persis dengan daftar.
10. Sebagai EIC, saya ingin membaca rekomendasi SE, semua review (termasuk komentar rahasia), lampiran, dan riwayat versi sebelum memutuskan.
11. Sebagai EIC, saya ingin memilih keputusan accept, minor_revision, major_revision, atau reject, supaya naskah bergerak ke tahap berikutnya.
12. Sebagai EIC, saya ingin menulis komentar untuk author (wajib) dan catatan internal (opsional, tidak terlihat author).
13. Sebagai EIC, saya ingin memilih komentar reviewer mana (`comments_to_author`) dan lampiran mana yang diteruskan ke author (menandai `visible_to_author`), supaya surat keputusan terkurasi.
14. Sebagai EIC, saya ingin boleh memutuskan tanpa rekomendasi SE (mis. SE tidak responsif), dengan peringatan "belum ada rekomendasi SE" dan konfirmasi, supaya alur tidak macet.
15. Sebagai EIC, saya ingin boleh memutuskan saat naskah masih `in_review` (SE belum merekomendasikan); ronde ditutup saat saya memutuskan.
16. Sebagai EIC, saya ingin menetapkan tenggat revisi, dengan nilai awal dari pengaturan tenggat tahap jurnal dan boleh diubah.
17. Sebagai EIC, saya ingin keputusan `reject` menjadikan status `rejected`, `accept` menjadikan `in_copyediting`, dan revisi menjadikan `revision_required`.
18. Sebagai EIC, saya ingin tetap bisa menolak setelah putaran revisi, supaya naskah yang revisinya tidak memadai tidak harus diterima.
19. Sebagai EIC, saya tidak boleh memutuskan naskah yang saya tulis sendiri, dan keputusan ganda dari dua tab tidak boleh tercatat dua kali.
20. Sebagai EIC, saya ingin keputusan tercatat di `editorial_decisions` dan `submission_logs` (`decision_made`), supaya ada jejak audit.

Author
21. Sebagai author, saya ingin blok "Keputusan" di detail Naskah Saya yang memuat jenis keputusan, tanggal, surat dari EIC, komentar reviewer yang diteruskan (diberi nama "Reviewer 1", "Reviewer 2", ...), dan lampiran yang diteruskan, supaya saya paham hasilnya.
22. Sebagai author, saya tidak pernah melihat nama atau identitas reviewer, komentar rahasia ke editor, catatan internal EIC, atau rekomendasi SE.
23. Sebagai author, saya ingin notifikasi in-app saat keputusan dibuat dan saat revisi diminta, supaya saya segera bertindak.
24. Sebagai author, saya ingin kartu dasbor "Perlu Revisi" yang menaut ke naskah terkait.
25. Sebagai author, saya ingin melihat tenggat revisi dan label "terlambat" bila lewat.
26. Sebagai author, saya hanya melihat keputusan naskah saya sendiri.

Revisi oleh author
27. Sebagai author pada naskah `revision_required`, saya ingin mengunggah satu atau lebih berkas revisi, supaya naskah terbaru tersimpan.
28. Sebagai author, saya ingin menulis balasan ke reviewer (wajib), supaya perubahan saya dijelaskan.
29. Sebagai author, saya ingin berkas revisi divalidasi seperti berkas naskah (tipe dari isi, batas ukuran) dan tersimpan di S3 lewat controller + Policy.
30. Sebagai author, saya ingin draft revisi tersimpan sampai saya menekan Kirim, dan bisa menghapus berkas draft sebelum kirim.
31. Sebagai author, saya hanya bisa mengirim bila ada minimal satu berkas revisi dan balasan terisi; setelah kirim, revisi final dan tidak bisa diedit.
32. Sebagai author, saya ingin Submission ID tetap sama dan berkas naskah lama tetap tersimpan sebagai riwayat.
33. Sebagai author, saya boleh mengirim revisi setelah tenggat (penegakan di Fase 9).
34. Sebagai author, saya boleh menarik naskah saat `revision_required` atau `revision_submitted`; revisi yang berjalan ditutup.
35. Sebagai author, saya tidak boleh mengunggah revisi untuk naskah orang lain atau status selain `revision_required`.

Pemeriksaan revisi oleh SE
36. Sebagai Section Editor, saya ingin melihat revisi baru (berkas, balasan author) dan membandingkannya dengan versi sebelumnya.
37. Sebagai Section Editor, saya ingin satu form pemeriksaan: `needs_re_review` (nilai awal: ya untuk revisi major, tidak untuk minor), catatan pemeriksaan, dan tombol kirim.
38. Sebagai Section Editor, bila saya memilih tidak perlu review ulang, saya ingin sekaligus mengisi rekomendasi baru ke EIC dan naskah menjadi `awaiting_decision`.
39. Sebagai Section Editor, bila saya memilih perlu review ulang, saya ingin dibuat ronde baru (`round_number` + 1), naskah kembali `in_review` tahap `reviewer_response`.
40. Sebagai Section Editor, saya ingin reviewer ronde sebelumnya yang review-nya `completed` otomatis diundang di ronde baru, supaya tidak mengulang kerja manual.
41. Sebagai Section Editor, saya ingin membatalkan undangan otomatis itu dan mengundang reviewer lain, supaya saya bisa mengganti susunan reviewer.
42. Sebagai Section Editor, saya ingin reviewer ronde 2 hanya melihat berkas revisi terbaru dan balasan author, tidak melihat review reviewer lain.
43. Sebagai Section Editor, saya ingin dasbor memuat kartu "Revisi Menunggu Diperiksa".
44. Sebagai Section Editor, saya hanya bisa memeriksa revisi naskah yang ditugaskan kepada saya dan berstatus `revision_submitted`.

Reviewer
45. Sebagai Reviewer, saya ingin menerima undangan ronde baru seperti undangan biasa (terima/tolak), supaya alurnya konsisten.
46. Sebagai Reviewer, saya tidak ingin bisa mengedit review ronde yang sudah ditutup.
47. Sebagai Reviewer, saya tidak pernah melihat identitas author pada berkas revisi (aturan double-blind Fase 6 tetap berlaku).

Notifikasi, riwayat, data
48. Sebagai EIC, saya ingin notifikasi `recommendation_sent` saat SE mengirim rekomendasi.
49. Sebagai SE, saya ingin notifikasi `revision_submitted` saat author mengirim revisi.
50. Sebagai author, saya ingin riwayat naskah memuat `decision_made` dan `revision_uploaded` dengan label tetap, tanpa membocorkan `description` rahasia.
51. Sebagai pengembang, saya ingin `DemoDataSeeder` memuat ronde, undangan, review, rekomendasi, dan keputusan contoh, supaya halaman Fase 5–7 bisa dilihat tanpa menyiapkan data manual.

## Implementation Decisions

- **Skema v3.4** (migration + `docs/schema.sql`): `editor_recommendations.recommendation` dan `editorial_decisions.decision` memakai `accept | minor_revision | major_revision | reject` (ditambah `send_to_review | desk_reject` pada keputusan screening yang sudah ada); nilai `request_revision` dihapus karena belum ada data. Status naskah tetap satu: `revision_required`.
- **Rekomendasi SE**: service bertransaksi, naskah dikunci `lockForUpdate`, penjaga SE yang ditugaskan dan status `in_review` diulang di dalam transaksi. Syarat minimal satu review `completed` di ronde terbuka. Setelah terkirim, final (tanpa edit, tanpa "kembalikan ke SE"). Menutup ronde, status → `awaiting_decision`, tahap → `eic_decision`.
- **Keputusan EIC**: EIC boleh memutuskan dari `in_review` maupun `awaiting_decision`; tanpa rekomendasi SE ditampilkan peringatan dan konfirmasi. Memutuskan menutup ronde bila masih terbuka. Pemetaan: `accept` → `in_copyediting` (Fase 7 berhenti di sini, tanpa halaman copyediting), `reject` → `rejected`, `minor_revision`/`major_revision` → `revision_required`.
- **Kurasi untuk author**: EIC memilih review mana yang `comments_to_author`-nya diteruskan dan lampiran mana yang `visible_to_author`. Ini mengubah catatan backlog Fase 6 yang menyebut SE yang menandai. Nama reviewer tidak pernah dikirim ke tampilan author; view dibangun dari kolom whitelist dengan label "Reviewer N". Bila perlu penyimpanan pilihan review yang diteruskan, ditambahkan pada skema v3.4 (kolom penanda per review atau tabel pivot — diputuskan saat implementasi, harus ada di migration dan `docs/schema.sql`).
- **Revisi**: keputusan revisi membuat satu `submission_revisions` (`awaiting_author`, `due_date` dari EIC dengan nilai awal pengaturan tahap jurnal, `revision_number` berikutnya). Tenggat hanya ditampilkan; penegakan dan perpanjangan di Fase 9.
- **Unggah revisi**: memakai pola unggah berkas Fase 4 (tipe dari isi, S3, unduh lewat controller + Policy), `file_stage = revision`, `revision_id`. Minimal satu berkas dan `author_response` wajib; setelah kirim → `submitted`, status naskah `revision_submitted`, final. Naskah tetap satu Submission ID.
- **Pemeriksaan revisi**: satu aksi SE berisi `needs_re_review`, `check_notes`, dan (bila tidak perlu review ulang) rekomendasi baru ke EIC yang ditautkan ke ronde terakhir. Nilai awal `needs_re_review` mengikuti tingkat revisi (major = ya, minor = tidak), SE bebas mengubah. Tingkat revisi hanya saran, tidak memaksa alur.
- **Ronde ulang**: dibuat dengan `round_number` berikutnya, status `in_review`, tahap `reviewer_response`. Reviewer ronde sebelumnya yang review-nya `completed` otomatis ditambahkan sebagai undangan baru (tidak termasuk yang menolak atau dibatalkan); SE dapat membatalkannya (memakai aksi batal yang sudah ada) dan mengundang reviewer lain. Reviewer hanya melihat berkas revisi terbaru dan balasan author, bukan review reviewer lain. Jumlah putaran revisi tidak dibatasi.
- **Tarik naskah**: transisi `RevisionRequired → Withdrawn` dan `RevisionSubmitted → Withdrawn` sudah ada di `SubmissionStatus`; revisi berjalan ditutup saat ditarik.
- **Otorisasi**: SE hanya atas naskah yang ditugaskan; EIC hanya atas jurnal URL; author hanya atas naskahnya; semua diperiksa sebelum validasi dan diulang dalam transaksi. Scoped binding mengikuti pola `Submission::reviews()`.
- **Log dan notifikasi**: aksi log `recommendation_sent`, `decision_made`, `revision_uploaded` (dan pemeriksaan revisi) masuk daftar putih sesuai aturan Fase 4: untuk author hanya `decision_made` dan `revision_uploaded` dengan label tetap. Notifikasi in-app jenis `recommendation_sent`, `decision_made`, `revision_requested`, `revision_submitted` yang sudah ada di skema. Email ditunda ke Fase 9.
- **Antarmuka**: halaman EIC "Menunggu Keputusan" (menu aktif), kartu dasbor EIC "Menunggu Keputusan" dengan tautan, kartu SE "Revisi Menunggu Diperiksa", kartu author "Perlu Revisi", blok "Keputusan" di detail Naskah Saya, form rekomendasi SE, form keputusan EIC, form revisi author, form pemeriksaan revisi SE. Definisi kartu dan filter memakai scope Eloquent bersama (keputusan desain 38).
- **Pergantian SE** tidak dikerjakan (dipindah ke Fase 9).

## Testing Decisions

- **Seam tunggal: tes HTTP Feature (Pest)** yang menembus route → controller → service → database, seperti Fase 4–6. Tidak ada seam baru. Tes menguji perilaku eksternal (status, redirect, isi halaman, baris database, notifikasi, log), bukan detail implementasi.
- Cakupan: kirim rekomendasi (syarat review completed, peringatan undangan aktif, final, ganda-klik); keputusan EIC (semua empat jenis, tanpa rekomendasi, pemetaan status, penutupan ronde, kurasi komentar/lampiran, tenggat); tampilan author (tidak bocor: nama reviewer, komentar rahasia, catatan internal, rekomendasi SE; sertakan `description` rahasia seperti uji Fase 4); unggah dan kirim revisi (validasi berkas, balasan wajib, final, ID tetap, terlambat tetap boleh); pemeriksaan revisi (kedua cabang, nilai awal, ronde baru, reviewer lama otomatis diundang, batal, reviewer ronde 2 tidak melihat review lain); tarik naskah saat revisi; otorisasi dan isolasi jurnal untuk semua peran; dasbor dan kartu sama persis dengan daftar; skema (`tests/Feature/Schema`) untuk v3.4.
- Prior art: `tests/Feature/Editorial` (mis. tes undang reviewer dan screening), `tests/Feature/Reviewer`, `tests/Feature/Submissions`, `tests/Feature/Dashboard`, dan `tests/Feature/Schema`. Pakai factory yang ada; cek state khusus sebelum menyusun data manual.
- Uji konkurensi sungguhan tetap backlog; perlindungan `lockForUpdate` diuji berurutan seperti fase sebelumnya.
- Jalankan `vendor/bin/pint --dirty --format agent` dan tes terarah per tiket; seluruh suite di tiket penutup.

## Out of Scope

- Halaman dan alur copyediting, production, galley, edisi, dan publikasi (Fase 8).
- Scheduler tenggat, pengingat, perpanjangan tenggat, pembatalan otomatis undangan lewat tenggat, email (Fase 9).
- Mengganti atau mengubah Section Editor sesudah ditugaskan (Fase 9).
- Mengedit rekomendasi SE atau mengembalikan naskah ke SE.
- Perluasan kartu "Terlambat" EIC ke tahap keputusan (Fase 9).
- Banding author, pembatalan keputusan, surat keputusan berformat/PDF.
- Implementasi penuh `single_blind` dan `open`; pembersihan metadata berkas; unggah banyak berkas sekaligus.
- Kebijakan darurat untuk EIC tunggal yang menulis di jurnalnya sendiri.

## Further Notes

- **Reviewer otomatis ronde ulang**: undangan otomatis dibuat berstatus `invited` dan reviewer langsung menerima notifikasi. Bila SE ingin mengganti reviewer sebelum mereka diberi tahu, itu belum didukung (butuh status "draf undangan"). Ditandai agar dibahas bila terasa mengganggu.
- Backlog Fase 6 ("author melihat lampiran yang SE tandai `visible_to_author`") diperbarui: yang menandai adalah EIC saat memutuskan. Perbarui di tiket penutup.
- Tiket penutup memperbarui `docs/Progress.md` (status Fase 7, keputusan desain baru mulai nomor 39, backlog, jumlah tes) dan `docs/schema.sql` v3.4.
- Urutan tiket yang disarankan: skema v3.4 → rekomendasi SE → keputusan EIC (reject/accept) + halaman Menunggu Keputusan → keputusan revisi + blok Keputusan author → unggah revisi → pemeriksaan revisi + ronde ulang → dasbor dan notifikasi → data demo dan tutup docs.
