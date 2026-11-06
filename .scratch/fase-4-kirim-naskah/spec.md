# Spec: Fase 4 — Author: wizard Kirim Naskah dan Naskah Saya

Status: ready-for-agent

Dikerjakan setelah Fase 3C-2. Memakai pola unggah/unduh berkas S3, scoped bindings, Policy, dan tes HTTP dari 3C-2 dan 3D.

## Problem Statement

Author belum punya cara mengirim naskah. Tabel `submissions`, `submission_authors`, `submission_files`, dan `submission_logs` sudah ada, tetapi belum ada model, alur, atau halaman. Akibatnya jurnal belum menerima naskah, EIC tidak punya apa pun untuk di-screening (Fase 5), dan author tidak bisa melihat atau menarik naskahnya. Template, persyaratan pengiriman, seksi, dan jenis naskah yang sudah diatur Admin Jurnal belum dipakai siapa pun.

## Solution

Author memakai wizard 6 langkah untuk mengirim naskah ke jurnal tempat ia punya peran Author aktif: **Pilih Jurnal → Persyaratan → Upload Submission → Masukkan Metadata → Konfirmasi → Selanjutnya**. Setiap langkah tersimpan sebagai draft yang bisa dilanjutkan dari halaman **Naskah Saya**. Setelah dikirim, naskah masuk tahap Screening dengan tenggat dari pengaturan jurnal, terkunci untuk author, dan hanya bisa dilihat, diunduh, atau ditarik. Draft bisa dihapus. Alur editorial berikutnya (Fase 5 dan seterusnya) berjalan di atas naskah ini.

## User Stories

Pilih jurnal
1. Sebagai Author, saya ingin memilih jurnal tujuan dari daftar jurnal tempat saya punya peran Author aktif, supaya saya tidak salah mengirim ke jurnal yang belum mengizinkan saya.
2. Sebagai Author, saya hanya ingin melihat jurnal yang aktif, supaya tidak mengirim ke jurnal yang belum dikonfigurasi atau diarsipkan.
3. Sebagai pengguna tanpa peran Author, saya ingin pesan jelas dan tautan ke pendaftaran peran, supaya saya tahu cara bisa mengirim naskah.
4. Sebagai Author, saya ingin memilih seksi dan jenis naskah di langkah pertama, supaya persyaratan dan template yang tampil sesuai naskah saya.
5. Sebagai Author, saya ingin hanya seksi dan jenis naskah aktif yang tampil, supaya pilihan tidak membingungkan.
6. Sebagai Author, saya ingin memilih jurnal tanpa langsung membuat draft kosong, supaya daftar Naskah Saya tidak penuh draft sia-sia.
7. Sebagai Author, saya ingin seksi dan jenis naskah masih bisa diubah selama naskah berstatus draft, supaya salah pilih tidak memaksa saya mengulang.

Persyaratan
8. Sebagai Author, saya ingin membaca checklist persyaratan pengiriman jurnal dan mencentangnya, supaya saya memastikan naskah memenuhi syarat.
9. Sebagai Author, saya ingin tombol lanjut baru aktif setelah semua butir wajib dicentang, supaya saya tidak melewatkan syarat penting.
10. Sebagai Author, saya ingin butir opsional boleh dilewati, supaya tidak dipaksa menyetujui hal yang tidak wajib.
11. Sebagai Author, saya ingin template manuskrip yang cocok dengan jenis naskah saya ditampilkan dan bisa diunduh, supaya saya menulis dengan format yang benar.
12. Sebagai Admin Jurnal, saya ingin persyaratan yang disetujui author disimpan sebagai salinan, supaya perubahan checklist di kemudian hari tidak mengubah catatan persetujuan lama.
13. Sebagai EIC, saya ingin tahu persyaratan apa yang disetujui author dan kapan, supaya screening punya dasar.

Unggah berkas
14. Sebagai Author, saya ingin mengunggah satu berkas naskah utama (DOCX, DOC, ODT, RTF, atau PDF), supaya editor dan reviewer menerima naskah saya.
15. Sebagai Author, saya ingin pesan jelas bila format atau ukuran berkas salah, supaya saya bisa memperbaikinya.
16. Sebagai Author, saya ingin mengganti berkas naskah utama selama draft, supaya salah unggah tidak menumpuk berkas lama.
17. Sebagai Author, saya ingin mengunggah berkas pendukung (dokumen, tabel, gambar, ZIP) hingga 10 berkas, supaya data dan lampiran ikut terkirim.
18. Sebagai Author, saya ingin menghapus berkas pendukung selama draft, supaya saya mengontrol apa yang terkirim.
19. Sebagai Author, saya ingin tidak bisa lanjut tanpa berkas naskah utama, supaya tidak mengirim naskah kosong.
20. Sebagai Admin Jurnal, saya ingin berkas naskah utama otomatis terlihat oleh reviewer sedangkan berkas pendukung tidak, supaya pengaturan double-blind aman secara bawaan.
21. Sebagai Author, saya ingin berkas saya tidak bisa diunduh siapa pun lewat URL tebakan, supaya naskah belum terbit tetap rahasia.

Metadata
22. Sebagai Author, saya ingin mengisi judul, subjudul, prefix, dan abstrak, supaya naskah tercatat lengkap.
23. Sebagai Author, saya ingin mengisi kata kunci (3 sampai 8), supaya naskah mudah ditemukan dan reviewer mudah dipilih.
24. Sebagai Author, saya ingin menulis komentar untuk editor, supaya bisa menyampaikan konteks yang tidak ada di naskah.
25. Sebagai Author, saya ingin menyimpan metadata yang belum lengkap sebagai draft, supaya bisa melanjutkan nanti.
26. Sebagai Author, saya ingin data saya terisi otomatis sebagai penulis pertama dari profil, supaya tidak mengetik ulang.
27. Sebagai Author, saya ingin menambahkan co-author (nama, email, afiliasi, negara, ORCID), supaya semua kontributor tercatat.
28. Sebagai Author, saya ingin mengurutkan penulis naik/turun, supaya urutan di artikel sesuai.
29. Sebagai Author, saya ingin menandai tepat satu penulis korespondensi, supaya editor tahu siapa yang dihubungi.
30. Sebagai Author, saya ingin menghapus atau mengubah co-author selama draft, supaya salah ketik bisa diperbaiki.
31. Sebagai Author, saya ingin co-author yang emailnya terdaftar otomatis tertaut ke akunnya, supaya riwayat kontribusinya akurat.
32. Sebagai Author, saya paham bahwa co-author tanpa akun tetap tercatat, supaya tidak perlu menunggu mereka mendaftar.

Konfirmasi dan kirim
33. Sebagai Author, saya ingin ringkasan lengkap (jurnal, seksi, jenis, berkas, metadata, penulis, persyaratan) sebelum mengirim, supaya saya bisa memeriksa terakhir kali.
34. Sebagai Author, saya ingin badge "Siap dikirim" hanya muncul bila semua syarat terpenuhi, supaya jelas kapan boleh mengirim.
35. Sebagai Author, saya ingin sistem memvalidasi ulang semuanya saat Finish Submission, supaya naskah tidak lengkap tidak lolos walau langkah dilewati lewat URL.
36. Sebagai Author, saya ingin layar sukses dengan nomor `BR-{id}` dan penjelasan langkah berikutnya, supaya saya tahu naskah diterima.
37. Sebagai EIC, saya ingin naskah terkirim langsung berstatus Submitted tahap Screening dengan tenggat sesuai pengaturan jurnal, supaya antrean screening dan keterlambatan akurat.
38. Sebagai Admin Jurnal, saya ingin pengiriman tercatat di riwayat naskah, supaya ada jejak audit.
39. Sebagai Author, saya ingin pengiriman ganda (klik dua kali, kirim ulang) tidak membuat dua naskah atau mengulang transisi, supaya data bersih.

Naskah Saya
40. Sebagai Author, saya ingin daftar semua naskah saya dengan `BR-{id}`, judul, jurnal, status, dan tanggal, supaya saya memantau semuanya.
41. Sebagai Author, saya ingin memfilter daftar berdasarkan status, supaya cepat menemukan draft atau naskah berjalan.
42. Sebagai Author, saya ingin melanjutkan draft ke langkah terakhir yang belum selesai, supaya tidak mulai dari awal.
43. Sebagai Author, saya ingin halaman detail naskah (metadata, penulis, berkas, status, riwayat), supaya saya tahu posisi naskah saya.
44. Sebagai Author, saya ingin mengunduh berkas naskah saya sendiri, supaya saya punya salinan.
45. Sebagai Author, saya hanya ingin melihat riwayat yang relevan untuk author dan tidak melihat catatan internal editor, supaya kerahasiaan editorial terjaga.
46. Sebagai Author, saya ingin naskah terkirim terkunci (hanya baca), supaya isi yang sedang di-screening tidak berubah diam-diam.
47. Sebagai Author, saya ingin tidak bisa membuka, mengubah, atau mengunduh naskah milik author lain, supaya privasi terjaga.

Hapus dan tarik
48. Sebagai Author, saya ingin menghapus draft beserta semua berkasnya, supaya draft tak terpakai tidak menumpuk di penyimpanan.
49. Sebagai Author, saya ingin tidak bisa menghapus naskah yang sudah dikirim, supaya jejak editorial tidak hilang.
50. Sebagai Author, saya ingin menarik naskah yang sudah dikirim selama belum diterima, dengan konfirmasi dan alasan opsional, supaya saya bisa mundur bila perlu.
51. Sebagai Author, saya ingin tombol Tarik hanya muncul bila memang diizinkan oleh status naskah, supaya tidak ada aksi yang gagal.
52. Sebagai EIC, saya ingin penarikan tercatat dengan alasan di riwayat, supaya ada jejak audit.

Isolasi dan keamanan
53. Sebagai Admin Jurnal, saya ingin Author tidak bisa mengirim naskah ke jurnal yang belum aktif atau yang bukan perannya, supaya jurnal terlindungi.
54. Sebagai Admin Jurnal, saya ingin seksi atau jenis naskah dari jurnal lain ditolak (aplikasi dan database), supaya data antar-jurnal tidak bocor.
55. Sebagai pengembang Fase 5, saya ingin Policy naskah yang mudah diperluas untuk EIC dan Section Editor, supaya akses editorial tidak menulis ulang aturan kepemilikan.
56. Sebagai Admin Sistem, saya ingin akun nonaktif tidak bisa mengirim atau melanjutkan naskah, supaya aturan akun tetap berlaku.

## Implementation Decisions

**Cakupan Fase 4:** wizard (buat draft, lanjutkan, kirim), Naskah Saya (daftar, detail, riwayat), hapus draft, tarik naskah. Revisi oleh author tetap Fase 7; akses EIC dan editor ke naskah Fase 5.

**Draft dan alur:**
- Baris `submissions` dibuat saat author menekan "Save and Continue" pertama di langkah 0, bukan saat sekadar membuka wizard. Setiap langkah berikutnya menyimpan ke draft yang sama. Tidak ada batas jumlah draft dan tidak ada penghapusan otomatis.
- **Jurnal terkunci sejak draft dibuat.** Hanya seksi dan jenis naskah yang bisa diubah selama draft. Untuk pindah jurnal, author menghapus draft dan memulai yang baru. Alasan: persyaratan, snapshot, template, tenggat, dan path berkas semuanya terikat jurnal.
- **Judul draft.** Kolom `title` di skema NOT NULL, jadi draft dibuat dengan judul kosong dan tampil sebagai "(Draft tanpa judul)" di Naskah Saya. Judul menjadi wajib saat langkah Metadata disimpan, supaya draft yang sudah diisi selalu bisa dikenali.
- Wizard diidentifikasi lewat naskah: langkah dibuka lewat URL naskah. Langkah yang diminta tidak boleh melewati langkah yang syaratnya belum terpenuhi; wizard mengarahkan ke langkah pertama yang belum lengkap.
- Hanya naskah berstatus `draft` yang bisa diedit lewat wizard.

**URL dan akses:**
- Author memakai URL global (keputusan desain 1), bukan `/j/{slug}/...`. Kepemilikan dicek lewat Policy (`author_id` sama dengan pengguna), tidak lewat sesi atau peran aktif sesi (keputusan desain 9).
- Langkah 0 menampilkan jurnal berstatus aktif tempat pengguna punya penugasan peran Author berstatus aktif. Pengguna tanpa itu melihat pesan dan tautan ke pendaftaran peran di Pengaturan. Server memvalidasi ulang jurnal, peran, seksi, dan jenis naskah saat menyimpan, bukan hanya mengandalkan daftar pilihan.
- Seksi dan jenis naskah yang dipilih harus aktif dan milik jurnal tersebut (FK komposit v3.0 sebagai lapis kedua).
- Middleware `active` tetap dipasang setelah `auth`.

**Model dan Policy:**
- Model baru: `Submission`, `SubmissionAuthor`, `SubmissionFile`, `SubmissionLog`, beserta factory dan state yang berguna (draft, submitted, status lain). `Submission` punya accessor `BR-{id}`, cast enum `SubmissionStatus`, dan relasi ke jurnal, seksi, jenis naskah, author, penulis, berkas, dan log.
- `SubmissionPolicy` dibuat dengan pola 3D dan dirancang agar Fase 5 bisa menambah aturan EIC dan Section Editor tanpa mengubah aturan kepemilikan. Aturan Fase 4: pemilik boleh melihat, mengunduh berkas, mengedit saat draft, menghapus saat draft, dan menarik bila `allowedNext()` mengizinkan `Withdrawn`.
- Helper tes `insertSubmission()` di `tests/Pest.php` dipertahankan sampai tes lama bisa dipindah ke factory; migrasi helper itu bukan syarat Fase 4.

**Langkah 0 — Pilih Jurnal:** jurnal, seksi, dan jenis naskah dipilih di sini. Ketiganya masih bisa diubah selama draft.

**Langkah 1 — Persyaratan:**
- Menampilkan butir persyaratan aktif jurnal dan template aktif yang cocok (jenis naskah sama, atau template untuk semua jenis), dengan unduhan lewat route publik template yang sudah ada.
- Lanjut hanya bila semua butir wajib dicentang (diperiksa di server). Saat lanjut, butir yang **dicentang author** (semua butir wajib ditambah butir opsional yang dicentang) disalin ke `requirements_snapshot` (`[{content, is_required}]`) bersama `requirements_agreed_at`. Butir opsional yang dilewati tidak tercatat. Snapshot tidak berubah bila persyaratan jurnal diedit sesudahnya.
- Bila author kembali ke langkah ini dan menyimpan ulang saat masih draft, snapshot dibuat ulang.

**Langkah 2 — Unggah berkas:**
- Satu berkas naskah utama wajib (`file_type=manuscript`, `file_stage=submission`): DOCX/DOC/ODT/RTF/PDF, maks 20 MB. Mengganti berkas menghapus objek lama di S3.
- Berkas pendukung opsional (`file_type=supplementary`), maks 50 MB per berkas, hingga 10 berkas, divalidasi lewat isi berkas. Ekstensi yang diterima (daftar putih): `pdf, doc, docx, odt, rtf, txt, xls, xlsx, ods, csv, ppt, pptx, png, jpg, jpeg, tif, tiff, zip`. SVG, HTML, dan semua yang dapat dieksekusi tidak diterima.
- `visible_to_reviewer`: 1 untuk naskah utama, 0 untuk pendukung. Editor mengubahnya di Fase 5/6.
- Path S3: `journals/{journal_id}/submissions/{submission_id}/{uuid}.{ext}`; nama asli di `file_name`. Unduhan selalu lewat controller dengan Policy; tidak ada URL publik (keputusan desain 4).

**Langkah 3 — Metadata:**
- Kolom: judul (wajib), subjudul, prefix, abstrak (wajib saat kirim, maks 3000 karakter), komentar untuk editor, kata kunci.
- **Perubahan skema:** tambah `submissions.keywords` (JSON, array string, 3 sampai 8 butir, wajib saat kirim) dengan mengubah migration asli (diizinkan sampai Fase 10) dan memperbarui `docs/schema.sql`.
- Draft boleh menyimpan metadata tidak lengkap (kecuali judul, lihat di atas); kelengkapan lain diperiksa saat kirim.
- Penulis: pengirim otomatis menjadi penulis pertama, diisi dari profilnya (nama, email, afiliasi, negara, ORCID). Co-author ditambah manual dengan kolom yang sama. Bisa diurutkan naik/turun (nomor urut disusun ulang 1..n seperti persyaratan) dan diubah/dihapus saat draft. Tepat satu penulis `is_corresponding`: menandai penulis lain memindahkan tanda itu; penulis korespondensi tidak bisa dihapus sebelum tanda dipindahkan; penulis pengirim tidak bisa dihapus sama sekali. `contributor_role` hanya `author`.
- Bila email co-author cocok dengan akun yang ada, `user_id` ditautkan; bila tidak, NULL. Tidak ada email undangan. Co-author tidak mendapat akses ke naskah; hanya pengirim.

**Langkah 4 dan 5 — Konfirmasi dan kirim:**
- Konfirmasi menampilkan ringkasan dan badge "Siap dikirim" hanya bila semua syarat kirim terpenuhi.
- "Finish Submission" memvalidasi ulang semuanya di server (persyaratan wajib, naskah utama, judul, abstrak, kata kunci, penulis dengan tepat satu korespondensi, jurnal masih aktif, peran Author masih aktif). Lalu dalam satu transaksi dengan penguncian baris: `status` draft → `submitted` (lewat `canTransitionTo`), `current_stage=screening`, `stage_entered_at` dan `submitted_at` = sekarang, `due_at` = sekarang + durasi tahap Screening jurnal, dan satu baris `submission_logs` (`action=submitted`, `from_status=draft`, `to_status=submitted`).
- Pengiriman ganda tidak boleh membuat transisi kedua atau log ganda: kirim pada naskah yang bukan draft ditolak.
- Layar sukses menampilkan `BR-{id}` dan "Apa yang terjadi selanjutnya?". Notifikasi in-app atau email ke EIC tidak dibuat; menunggu Fase 9.
- `due_at`: bila baris tenggat Screening jurnal tidak ada, dipakai durasi bawaan (`DeadlineStage::Screening`). Bila ada tetapi `is_active=false`, jurnal sengaja tidak memantau tahap ini, sehingga `due_at` NULL dan naskah tidak pernah dianggap terlambat. Pengiriman tidak pernah diblokir oleh konfigurasi tenggat.

**Naskah Saya:**
- Daftar naskah milik pengguna (semua jurnal), dengan kolom `BR-{id}`, judul, jurnal, status (badge), tanggal; filter status; paginasi. Menu "Naskah Saya" di sidebar Author menjadi aktif.
- Detail naskah: metadata, penulis, berkas (unduh), status, dan riwayat. Riwayat untuk author memakai **daftar putih** aksi: `submitted`, `desk_rejected`, `decision_made`, `revision_uploaded`, `published`, `withdrawn`. Aksi lain (penugasan editor, undangan/respons/review reviewer, rekomendasi, perpanjangan tenggat, copyediting internal) tidak tampil. Teks yang tampil adalah label tetap per aksi ditambah tanggal dan perpindahan status, bukan kolom `description`; `description` hanya ditampilkan untuk aksi milik author sendiri (`submitted`, `withdrawn`, `revision_uploaded`). Identitas reviewer dan catatan internal editor tidak pernah ditampilkan (keputusan desain 5). Aksi baru yang belum ada di daftar putih otomatis tersembunyi. Draft menampilkan tombol lanjutkan ke langkah pertama yang belum selesai.
- Naskah terkirim bersifat hanya baca bagi author.

**Hapus draft dan tarik naskah:**
- Hapus hanya untuk `draft`: menghapus baris (penulis, berkas, dan log ikut terhapus lewat cascade) dan objek S3-nya.
- Tarik naskah: tersedia bila `SubmissionStatus::allowedNext()` mengizinkan `Withdrawn` (Submitted, InReview, AwaitingDecision, RevisionRequired, RevisionSubmitted; Draft memakai hapus). Memerlukan konfirmasi, alasan opsional; mengubah status ke `withdrawn`, mengosongkan `current_stage`, `due_at`, dan mencatat log `withdrawn` beserta alasan. Status final tidak punya aksi.
- Tes unit `canTransitionTo` yang dijanjikan 3D dipindah/ditambah di seam HTTP untuk endpoint ini.

**Komponen UI:** stepper 6 langkah (sesuai `docs/UI.md`: selesai = centang + garis emas, aktif = emas bernomor, belum = abu), footer aksi Back/Save and Continue, penanda "Siap dikirim", kartu daftar naskah. Pakai komponen yang ada (`x-panel`, `x-badge`, `x-input`, `x-select`, `x-textarea`, `x-file-field`, `x-empty-state`); stepper baru. Perubahan UI mengikuti `docs/UI.md`.

**Dokumentasi:** `docs/Progress.md` diperbarui (baris Fase 4, ringkasan, keputusan desain baru, backlog), `docs/schema.sql` untuk kolom `keywords` (versi skema naik), dan DemoDataSeeder dicek agar tetap kompatibel dengan model baru.

## Testing Decisions

- **Prinsip:** uji perilaku yang terlihat dari luar (respons HTTP, isi database, objek di S3, riwayat), bukan detail implementasi. Tidak ada tes yang memanggil service atau model secara langsung kecuali mengisi data awal lewat factory.
- **Seam utama: HTTP** (feature test Pest, `RefreshDatabase`, `Storage::fake('s3')`, helper `userWithRole()`/`grantRole()`), sama dengan 3D dan 3C-2. Seam kedua yang sudah ada: tes unit `SubmissionStatus`; transisi withdraw diuji juga di HTTP.
- **Yang diuji:**
  - Pilih jurnal: hanya jurnal aktif dengan peran Author aktif; tanpa peran → pesan dan tautan; draft baru dibuat hanya setelah Save and Continue; seksi/jenis jurnal lain ditolak.
  - Persyaratan: lanjut ditolak bila butir wajib belum dicentang; snapshot tersimpan dan tidak berubah saat persyaratan jurnal diedit; template yang tampil sesuai jenis naskah.
  - Unggah: naskah utama diterima dan dicatat; format, ukuran, dan jumlah berkas pendukung ditolak sesuai batas; mengganti berkas menghapus objek lama; `visible_to_reviewer` sesuai jenis; path berformat benar.
  - Metadata dan penulis: draft tidak lengkap tetap tersimpan; penulis pertama dari profil; co-author tertaut ke akun bila email cocok; urutan; tepat satu korespondensi; kata kunci 3–8.
  - Kirim: naskah lengkap menjadi `submitted` dengan `current_stage`, `stage_entered_at`, `submitted_at`, dan `due_at` benar plus satu log; naskah tidak lengkap ditolak dan tidak berubah; kirim dua kali tidak membuat log ganda; jurnal yang dinonaktifkan atau peran yang dicabut di tengah jalan menolak kirim.
  - Naskah Saya: hanya menampilkan naskah milik pengguna; filter status; detail dan unduh berkas milik sendiri; naskah dan berkas milik author lain → 404/403; naskah terkirim tidak bisa diedit.
  - Hapus dan tarik: hapus draft menghilangkan baris dan semua objek S3; hapus naskah terkirim ditolak; tarik hanya pada status yang diizinkan, mencatat alasan dan log, serta mengosongkan tahap dan tenggat; status final tidak bisa ditarik.
  - Isolasi dan otorisasi: pengguna tanpa login → login; akun nonaktif → logout (middleware `active`); peran selain pemilik tidak bisa mengakses naskah.
- **Prior art:** `JournalIsolationTest` (dataset route ber-ID, 404 lintas jurnal), `TemplateTest`/`CoverTest` (unggah, validasi, hapus objek, `Storage::fake('s3')`), `InactiveAccountLogoutTest`, `SubmissionJournalIntegrityTest` (FK komposit), `SubmissionStatusTest`, serta helper `insertSubmission()`.

## Out of Scope

- Revisi oleh author, unggah berkas revisi, ronde review ulang (Fase 7).
- Screening, desk reject, penugasan Section Editor, dan akses editorial ke naskah atau berkasnya (Fase 5); aturan Policy untuk peran editorial.
- Undangan dan review reviewer (Fase 6).
- Notifikasi in-app dan email, termasuk pemberitahuan ke EIC saat naskah masuk dan konfirmasi ke author (Fase 9).
- Penghentian naskah oleh EIC atau Admin Jurnal setelah diterima (Fase 8); author tidak bisa menarik sejak `in_copyediting`.
- Akses atau notifikasi untuk co-author, undangan co-author lewat email, dan peran kontributor selain `author` (translator, contributor).
- Penghapusan otomatis draft yang terbengkalai dan batas jumlah draft.
- Pemeriksaan plagiarisme, pemindaian virus pada berkas, dan anonimisasi otomatis isi berkas untuk double-blind.
- Pembayaran atau APC.
- Pencarian artikel atau penulis di portal publik (Fase 8).

## Further Notes

- Migration asli boleh diubah sampai Fase 10 (keputusan desain 12); setelah itu hanya migration baru. Perubahan `keywords` mengikuti aturan ini dan memperbarui `docs/schema.sql` dan versi skema.
- Pola berkas S3 (path, nama UUID, hapus objek lama saat ganti, unduh lewat controller) mengikuti Fase 3C-2. Kerahasiaan berkas review dan penanda `visible_to_reviewer` mengikuti keputusan desain 4.
- `due_at` memakai durasi tahap Screening dari `journal_stage_deadlines`; perubahan durasi hanya berlaku untuk tahap yang dimulai sesudahnya (perilaku yang sudah ada di Fase 3B).
- Setelah menjalankan pekerjaan yang menambah file Blade baru di Docker Windows, restart Vite: `docker compose restart node`, lalu hard refresh.
- Rencana tiket: lihat `issues/` (10 tiket, vertical slice).
- Semua keputusan kecil di atas (jurnal terkunci, judul draft, penulis korespondensi, ekstensi, `due_at`, daftar putih riwayat) diserahkan pengguna ke praktik terbaik dan sudah final; tiket tidak perlu memutuskannya lagi.
