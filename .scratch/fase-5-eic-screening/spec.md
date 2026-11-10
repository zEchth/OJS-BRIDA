# Spec: Fase 5 — EIC: Screening, Desk Reject, Penugasan Section Editor

Status: ready-for-agent

Dikerjakan setelah Fase 4 (sudah digabung ke `main`; branch kerja `fase-5-eic-screening`). Memakai pola Fase 4: `SubmissionPolicy` yang diperluas, scoped bindings `j/{journal:slug}`, service bertransaksi + `lockForUpdate`, otorisasi sebelum validasi, `submission_logs` dengan daftar putih aksi.

## Problem Statement

Naskah yang dikirim author berhenti di status `submitted` tahap `screening`. EIC belum punya halaman apa pun: tidak bisa melihat antrean, membaca naskah beserta berkasnya, menolak naskah yang tidak layak (desk reject), atau meneruskannya ke Section Editor. Area `/j/{slug}/editorial` masih placeholder, menu EIC di sidebar belum aktif, dan dasbor EIC belum punya data screening yang dapat ditindaklanjuti. Akibatnya alur editorial macet sebelum Fase 6.

## Solution

EIC membuka **Screening**: antrean naskah `submitted` di jurnalnya dengan sisa waktu tenggat dan filter terlambat. Dari detail naskah, EIC membaca semua data dan mengunduh semua berkas tahap submission, lalu mengambil satu dari dua keputusan:

- **Teruskan ke review**: memilih satu Section Editor (terdaftar di seksi naskah, aktif) dalam form yang sama. Naskah menjadi `in_review` dengan tahap kecil `editor_assignment` dan tenggat dari pengaturan jurnal.
- **Desk reject**: alasan untuk author wajib, catatan internal opsional. Status `desk_rejected`, final.

Keputusan dicatat di `editorial_decisions` dan `submission_logs`, author dan Section Editor mendapat notifikasi in-app. EIC juga punya **Semua Naskah** (daftar baca-saja semua status jurnal). EIC yang adalah penulis naskah itu tidak boleh memutuskan. Bila ada beberapa EIC, antrean bersama dan yang pertama menyimpan menang.

## User Stories

Antrean Screening
1. Sebagai EIC, saya ingin melihat daftar naskah berstatus `submitted` di jurnal saya, supaya saya tahu apa yang menunggu keputusan.
2. Sebagai EIC, saya ingin daftar menampilkan ID (BR-{id}), judul, author, seksi, jenis naskah, tanggal kirim, dan sisa waktu tenggat, supaya saya bisa memprioritaskan.
3. Sebagai EIC, saya ingin naskah yang terlambat (`due_at` lewat) ditandai dan bisa difilter, supaya yang mendesak terlihat.
4. Sebagai EIC, saya ingin daftar diurutkan dari tenggat terdekat, supaya yang paling mendesak di atas.
5. Sebagai EIC, saya ingin mencari berdasarkan judul atau ID dan memfilter seksi, supaya menemukan naskah tertentu.
6. Sebagai EIC, saya ingin paginasi pada daftar, supaya halaman tetap ringan.
7. Sebagai EIC, saya hanya ingin melihat naskah jurnal tempat saya EIC aktif, supaya data jurnal lain tidak bocor.
8. Sebagai EIC di dua jurnal, saya ingin antrean mengikuti jurnal di URL, supaya tidak tercampur.

Detail dan berkas
9. Sebagai EIC, saya ingin melihat detail lengkap naskah: judul, subjudul, prefix, abstrak, kata kunci, komentar untuk editor, seksi, jenis naskah, tanggal kirim, supaya screening punya dasar.
10. Sebagai EIC, saya ingin melihat identitas author dan semua co-author (afiliasi, negara, ORCID, korespondensi), supaya saya bisa menilai dan memeriksa konflik kepentingan.
11. Sebagai EIC, saya ingin melihat persyaratan yang disetujui author beserta waktunya (snapshot), supaya saya tahu apa yang dijanjikan author.
12. Sebagai EIC, saya ingin mengunduh naskah utama dan semua berkas pendukung tahap submission (termasuk yang tidak terlihat reviewer), supaya saya menilai isi sebenarnya. Panel "Berkas" ada paling atas di bawah judul, tertutup bawaan dengan tombol "Lihat berkas (N)" yang membuka semua berkas ke bawah. Sejak Fase 8 panel ini juga memuat berkas revisi, berkas copyediting (hasil sunting dan perbaikan), dan galley, masing-masing dengan keterangan tahapnya.
13. Sebagai EIC, saya ingin unduhan lewat controller dengan pengecekan Policy, supaya berkas tidak bisa diambil lewat URL tebakan atau dari jurnal lain.
14. Sebagai EIC, saya ingin riwayat naskah lengkap dengan pelaku, supaya jejak audit jelas.
15. Sebagai EIC, saya ingin naskah jurnal lain menghasilkan 404, supaya isolasi jurnal terjaga.

Teruskan ke review
16. Sebagai EIC, saya ingin meloloskan naskah dan memilih Section Editor dalam satu form, supaya prosesnya cepat dan tidak ada naskah menggantung tanpa editor.
17. Sebagai EIC, saya ingin pilihan Section Editor hanya berisi SE terdaftar pada seksi naskah dan berperan aktif, supaya penugasan sesuai bidang.
18. Sebagai EIC, saya ingin pesan jelas bila seksi belum punya Section Editor ("minta Admin Jurnal menambah Section Editor"), dan aksi meloloskan diblokir, supaya saya tahu apa yang harus dilakukan.
19. Sebagai EIC, saya ingin SE di luar seksi atau nonaktif ditolak walau form dimanipulasi, supaya aturan ditegakkan di server.
20. Sebagai EIC, saya ingin setelah diteruskan naskah menjadi `in_review` tahap `editor_assignment` dengan tenggat dari pengaturan jurnal, supaya Section Editor punya batas waktu.
21. Sebagai EIC, saya ingin catatan internal opsional saat meloloskan, supaya bisa meninggalkan arahan untuk SE yang tidak terlihat author.
22. Sebagai Admin Jurnal, saya ingin tenggat `editor_assignment` yang nonaktif menghasilkan `due_at` NULL dan konfigurasi tenggat tidak pernah memblokir keputusan, supaya konsisten dengan aturan tenggat Fase 4.

Desk reject
23. Sebagai EIC, saya ingin menolak naskah dengan alasan untuk author yang wajib diisi, supaya author tahu mengapa.
24. Sebagai EIC, saya ingin menambah catatan internal opsional saat menolak, supaya terdokumentasi bagi editor lain.
25. Sebagai EIC, saya ingin konfirmasi sebelum desk reject, supaya tidak menolak tak sengaja.
26. Sebagai EIC, saya paham desk reject final tanpa tombol batal, supaya keputusannya tegas.
27. Sebagai Author, saya ingin melihat alasan desk reject di detail Naskah Saya, supaya saya bisa memperbaiki naskah.
28. Sebagai Author, saya ingin catatan internal dan identitas EIC tidak pernah terlihat, supaya kerahasiaan editorial terjaga.
29. Sebagai Author, saya ingin naskah yang ditolak tidak lagi bisa ditarik, supaya status akhir tidak berubah.

Kendali konflik dan konkurensi
30. Sebagai EIC yang juga pengirim naskah, saya tidak boleh memutuskan naskah saya sendiri, supaya tidak ada konflik kepentingan.
31. Sebagai EIC yang tercatat sebagai co-author dengan akun terhubung, saya juga tidak boleh memutuskan naskah itu, supaya konflik kepentingan tertutup.
32. Sebagai EIC lain di jurnal yang sama, saya tetap boleh memutuskan naskah itu, supaya naskah tidak macet.
33. Sebagai Admin Jurnal, saya ingin naskah dari satu-satunya EIC tetap terblokir tanpa jalan pintas sampai ada EIC lain, supaya tidak ada pelanggaran diam-diam.
34. Sebagai EIC, saya ingin antrean bersama semua EIC jurnal, supaya siapa pun yang tersedia bisa bekerja.
35. Sebagai EIC kedua, saya ingin pesan "sudah diputuskan" bila EIC lain menyelesaikan lebih dulu, supaya tidak ada keputusan ganda.
36. Sebagai EIC, saya ingin klik ganda atau permintaan berulang tidak menghasilkan dua keputusan atau dua log, supaya data konsisten.
37. Sebagai EIC, saya ingin `editor_id` keputusan mencatat siapa yang memutuskan, supaya ada akuntabilitas.

Otorisasi
38. Sebagai Section Editor yang bukan EIC, saya tidak boleh men-screening, supaya peran terpisah.
39. Sebagai Admin Jurnal atau Admin Sistem tanpa peran EIC, saya tetap tidak punya akses ke isi naskah, supaya kerahasiaan terjaga.
40. Sebagai Author, saya tidak boleh mengakses halaman editorial, supaya batas peran jelas.
41. Sebagai EIC dengan peran nonaktif, saya ditolak (403), supaya akses mengikuti status peran.
42. Sebagai pengguna tak berhak, saya mendapat 403 sebelum pesan validasi, supaya tidak ada kebocoran informasi lewat validasi.

Semua Naskah
43. Sebagai EIC, saya ingin melihat semua naskah jurnal (kecuali draft) dari semua status, supaya punya gambaran menyeluruh.
44. Sebagai EIC, saya ingin filter status, seksi, dan pencarian pada daftar itu, supaya mudah menelusuri.
45. Sebagai EIC, saya ingin daftar baca-saja yang menaut ke detail, supaya aksi hanya muncul bila diizinkan oleh status.
46. Sebagai EIC, saya ingin draft author tidak pernah muncul, supaya saya tidak melihat pekerjaan setengah jadi.

Notifikasi dan dasbor
47. Sebagai EIC, saya ingin notifikasi in-app saat naskah baru dikirim author, supaya saya segera tahu.
48. Sebagai Section Editor, saya ingin notifikasi in-app saat ditugaskan pada naskah, supaya saya segera bertindak.
49. Sebagai Author, saya ingin notifikasi in-app saat naskah ditolak (desk reject), supaya tahu hasilnya tanpa membuka daftar.
50. Sebagai Author, saya ingin notifikasi in-app saat naskah diteruskan ke review, supaya tahu naskah maju.
51. Sebagai EIC, saya ingin kartu dasbor "Menunggu screening" dan "Terlambat" berisi angka dan tautan nyata, supaya dasbor bisa ditindaklanjuti.
52. Sebagai Author, saya ingin riwayat di Naskah Saya menampilkan keputusan screening dengan label tetap, supaya progres terlihat tanpa membuka identitas editor.

Penanda status
53. Sebagai Author, saya ingin naskah `in_review` tahap `editor_assignment` tampil sebagai "Dalam review", supaya saya tidak bingung dengan tahap internal.
54. Sebagai Author, saya tetap boleh menarik naskah yang sudah diteruskan ke review (sesuai aturan transisi), supaya haknya tidak hilang.

## Implementation Decisions

- **Satu aksi atomik untuk lolos + penugasan.** Tidak ada status baru. `Submitted → InReview` memakai transisi yang sudah ada. `section_editor_id` dan `section_editor_assigned_at` diisi, `current_stage` = `editor_assignment`, `stage_entered_at` = sekarang, `due_at` mengikuti aturan tenggat Fase 4 (baris aktif → now + durasi; tidak ada → durasi bawaan; ada tapi nonaktif → NULL; konfigurasi tidak pernah memblokir).
- **Desk reject:** `Submitted → DeskRejected`, `current_stage` dan `due_at` dikosongkan. Alasan untuk author wajib (`comments_to_author`), catatan internal opsional (`internal_notes`). Final, tanpa pembatalan.
- **Pencatatan keputusan:** satu baris `editorial_decisions` per keputusan, `decision_stage = screening`, `review_round_id` NULL, `decision` = `send_to_review` atau `desk_reject`, `editor_id` = EIC pemutus. Satu baris `submission_logs` per keputusan. Jika keputusan perlu mencatat SE yang dipilih, simpan di `meta` log, bukan kolom baru.
- **Service tunggal bertransaksi** untuk dua keputusan, mengikuti `SubmissionSubmitter`/`SubmissionWithdrawer`: transaksi, `lockForUpdate` pada baris naskah, cek ulang status `submitted` di dalam kunci, cek ulang SE kandidat di dalam transaksi. Permintaan kedua dijawab "sudah diputuskan" tanpa mengubah apa pun dan tanpa log kedua.
- **Kandidat Section Editor:** pengguna yang terdaftar di `section_editors` untuk seksi naskah **dan** punya peran Section Editor aktif di jurnal itu. Seksi tanpa kandidat memblokir aksi lolos (desk reject tetap bisa) dengan pesan jelas.
- **Konflik kepentingan:** EIC tidak boleh memutuskan naskah bila ia `author_id` atau tertaut sebagai co-author (`submission_authors.user_id`). Dicek di Policy (`screen`) dan diulang di service. Tidak ada jalan pintas bagi satu-satunya EIC.
- **Policy:** `SubmissionPolicy` diperluas tanpa mengubah aturan pemilik (keputusan 16): kemampuan baru untuk melihat sebagai editor, mengunduh berkas, dan memutuskan screening. Berbasis peran EIC aktif **di jurnal naskah** (bukan peran sesi, keputusan 9). Admin Jurnal dan Admin Sistem tetap tanpa akses isi naskah (keputusan 11). Section Editor belum mendapat akses di fase ini.
- **Akses berkas EIC:** (panel "Berkas" kemudian diperluas, lihat cakupan Fase 8: berkas copyediting dan galley memakai route unduh dan Policy masing-masing) semua berkas tahap `submission`, termasuk yang `visible_to_reviewer = false`, lewat controller + Policy + scoped binding (pola `submissions.files.download`). Riwayat untuk EIC lengkap dengan pelaku; riwayat author tetap daftar putih (keputusan 22): label tetap untuk aksi keputusan screening, alasan desk reject tampil khusus untuk author, `internal_notes` tidak pernah.
- **Alasan desk reject untuk author** ditampilkan dari `editorial_decisions.comments_to_author`, bukan `description` log (Progress mencatat perlunya tampilan sendiri untuk isi keputusan). Tampilan author cukup blok "Keputusan" sederhana; tampilan lengkap surat keputusan tetap Fase 7.
- **Antarmuka:** area `/j/{slug}/editorial` mengganti placeholder. Halaman: Screening (antrean), detail naskah editorial, Semua Naskah. Route berada di grup `j/{journal:slug}` dengan scoped bindings; middleware peran memakai peran EIC (halaman SE belum ada). Daftar dengan filter, pencarian, urut tenggat, paginasi, mengikuti pola Naskah Saya dan `docs/UI.md`. Menu sidebar EIC "Screening" dan "Semua Naskah" aktif; "Penugasan Editor" menjadi bagian aksi screening (menu tidak dipakai atau dihapus dari daftar), "Menunggu Keputusan" ditunda ke Fase 7.
- **Notifikasi in-app** (`user_notifications`, tanpa email): (a) ke semua EIC aktif saat naskah baru dikirim (disambungkan ke `SubmissionSubmitter`), (b) ke SE saat ditugaskan, (c) ke author saat desk reject, (d) ke author saat diteruskan ke review. Jenis notifikasi baru ditambahkan ke komentar tipe di skema bila perlu (komentar saja). Email dan pengingat tetap Fase 9. Notifikasi tidak menyertakan identitas EIC kepada author.
- **Dasbor EIC:** kartu "Menunggu Screening" dan "Terlambat" diberi tautan ke antrean (filter terlambat); angka tetap dari `DashboardData`. Pastikan definisi "menunggu screening" sama dengan antrean.
- **Skema:** diharapkan tanpa migration baru (semua kolom sudah ada). Bila ada penyesuaian kecil (mis. komentar tipe), ubah migration asli sesuai keputusan 12 dan perbarui `docs/schema.sql` serta versinya.
- **Dokumentasi:** `docs/Progress.md` diperbarui di akhir fase (Fase 5 selesai, Fase 6 "Berikutnya", keputusan desain baru, backlog).

## Testing Decisions

- **Seam tunggal: HTTP feature test (Pest)**, seperti Fase 4: tes memanggil route sebagai pengguna terautentikasi dan mengamati respons, status database, objek `Storage::fake('s3')`, dan `user_notifications`. Tes tidak memeriksa implementasi service. Unit test hanya untuk aturan murni yang sudah ada (`SubmissionStatus`).
- Tes baik = perilaku eksternal: siapa boleh/tidak, perubahan status, isi keputusan, log, notifikasi, tampilan ke author.
- Yang diuji: (1) antrean (hanya `submitted`, jurnal sendiri, filter terlambat, urutan, pencarian, paginasi, jurnal lain 404); (2) otorisasi per peran (EIC aktif/nonaktif, SE, Admin Jurnal, Admin Sistem, Author, tamu; 403 sebelum validasi); (3) teruskan ke review (SE valid di seksi, SE di luar seksi/nonaktif/di jurnal lain ditolak, seksi tanpa SE terblokir, `due_at` tiga skenario, nilai `current_stage`, keputusan + log tercatat); (4) desk reject (alasan wajib, final, kolom tahap/tenggat kosong, alasan terlihat author, `internal_notes` tidak); (5) konflik kepentingan (pengirim, co-author dengan akun, EIC lain boleh); (6) idempotensi/dua EIC berurutan (satu keputusan, satu log, pesan "sudah diputuskan"); (7) unduh berkas EIC (termasuk berkas non-reviewer, jurnal lain 404, bukan EIC 403); (8) Semua Naskah (tanpa draft, filter); (9) notifikasi empat kejadian; (10) dasbor EIC; (11) tampilan riwayat author tidak membocorkan pelaku/catatan internal.
- **Prior art:** `tests/Feature/Submissions/WizardSubmitTest.php`, `DeleteAndWithdrawTest.php`, `SubmissionPolicyTest.php`, `MySubmissionsTest.php`, `tests/Feature/Manage/JournalIsolationTest.php`, helper `userWithRole()`, `grantRole()`, `insertSubmission()` di `tests/Pest.php`, factory yang sudah ada.

## Out of Scope

- Penggantian/perubahan Section Editor setelah ditugaskan (EIC atau Admin Jurnal); dibahas di Fase 6/7.
- Halaman "Menunggu Keputusan" (Fase 7) dan keputusan setelah review.
- Akses Section Editor ke naskah dan halaman "Naskah Saya" milik SE (Fase 6).
- Undangan reviewer dan seluruh alur review.
- Email, pengingat terjadwal, dan eskalasi tenggat (Fase 9).
- Pembatalan desk reject, banding author, dan surat keputusan lengkap berformat (Fase 7).
- Penghentian naskah oleh EIC setelah diterima (Fase 8).
- Akses Admin Jurnal/Admin Sistem ke isi naskah.
- Isi demo penulis/berkas pada `DemoDataSeeder` (tetap di backlog).

## Further Notes

- Seam tes sama dengan Fase 4 (satu seam HTTP); mohon dikoreksi bila ingin seam lain.
- Branch: `fase-5-eic-screening` dari `main` (Fase 4 sudah di-merge fast-forward).
- Setiap file Blade baru di Docker Windows perlu `docker compose restart node` agar CSS Tailwind dibuat (Progress §8).
- Jalankan `vendor/bin/pint --dirty --format agent` dan tes sebelum menutup tiap tiket.
