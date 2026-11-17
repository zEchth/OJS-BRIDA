# Spec: Fase 8 — Copyediting, Production, Edisi, Publikasi, Halaman Publik, dan DOI Crossref

Status: ready-for-agent

Dikerjakan setelah Fase 7 (sudah di `main`). Memakai pola Fase 4–7: `SubmissionPolicy` yang diperluas, scoped bindings `j/{journal:slug}`, service bertransaksi + `lockForUpdate`, otorisasi sebelum validasi, `submission_logs` dengan daftar putih aksi, `SubmissionNotifier`, unggah/unduh S3 lewat controller + Policy, tampilan mengikuti `docs/UI.md`. Skema awal (`copyediting`, `production_files`, `article_metadata`, `issues`, `issue_articles`) sudah ada di `docs/schema.sql`.

Fase ini dipecah menjadi empat sub-fase yang dikerjakan berurutan, masing-masing dengan tiket sendiri:

- **8A** Copyediting.
- **8B** Production (galley PDF), edisi, penjadwalan, publikasi, dan registrasi DOI ke Crossref.
- **8C** Halaman publik: beranda jurnal, daftar edisi, halaman artikel, pencarian artikel dan penulis, Unduh PDF, Kutip.
- **8D** Penghentian naskah oleh EIC atau Admin Jurnal setelah naskah diterima.

## Problem Statement

Setelah EIC menerima naskah (Fase 7), naskah berhenti di `in_copyediting`. Belum ada yang bisa menugaskan copy editor, menyunting bahasa, meminta persetujuan author, menyiapkan berkas terbit (galley), mengelompokkan artikel ke dalam edisi, menerbitkannya, atau mendaftarkan DOI-nya. Pembaca umum belum bisa membaca, mencari, mengunduh, atau mengutip artikel. Naskah yang sudah diterima juga belum bisa dihentikan bila ada masalah (plagiarisme, sengketa penulis).

## Solution

Naskah yang diterima melewati rantai terstruktur. **Copyediting:** SE yang ditugaskan menugaskan seorang Copy Editor. Copy Editor mengunggah berkas hasil sunting, author memeriksa dan menyetujui atau meminta perbaikan (satu putaran), lalu SE menandai copyediting selesai dan naskah masuk `in_production`. **Production:** SE mengunggah galley PDF dan melengkapi metadata artikel (DOI, bahasa, lisensi, halaman), lalu mengirim galley final ke author untuk **diperiksa sekali** (setuju, atau minta perbaikan yang dikerjakan SE). Artikel baru siap dijadwalkan setelah pemeriksaan author tuntas. EIC menyusun **edisi** (volume, nomor, tahun), memasukkan artikel, menjadwalkan, lalu menerbitkan edisi. Saat terbit, artikel menjadi `published` dan DOI-nya didaftarkan ke **Crossref** lewat antrean. **Halaman publik:** pembaca melihat beranda jurnal, daftar edisi, halaman artikel dengan tombol Unduh PDF dan Kutip (APA, BibTeX, RIS), serta mencari artikel dan penulis. EIC atau Admin Jurnal bisa **menghentikan** naskah yang sudah diterima dengan alasan tercatat.

## User Stories

### 8A. Copyediting

1. Sebagai Section Editor, saya ingin melihat daftar naskah `in_copyediting` yang ditugaskan kepada saya, supaya saya tahu mana yang perlu ditindaklanjuti.
2. Sebagai Section Editor, saya ingin menugaskan seorang Copy Editor aktif di jurnal ini beserta tenggat dan catatan, supaya penyuntingan dimulai.
3. Sebagai Section Editor, saya hanya boleh memilih akun yang berperan Copy Editor aktif di jurnal ini, supaya penugasan tidak salah sasaran.
4. Sebagai Section Editor, saya ingin mengganti Copy Editor selama belum ada berkas yang diunggah, supaya salah tugas bisa diperbaiki.
5. Sebagai EIC, saya ingin juga bisa menugaskan Copy Editor bila SE tidak responsif, dengan jejak log siapa yang menugaskan.
6. Sebagai Copy Editor, saya ingin notifikasi in-app saat ditugaskan, supaya saya segera mulai.
7. Sebagai Copy Editor, saya ingin dasbor yang sudah ada (Ditugaskan, Dikerjakan, Selesai, Terlambat) menaut ke halaman tugas saya dengan jumlah yang sama persis.
8. Sebagai Copy Editor, saya ingin membaca naskah final yang diterima (versi terbaru, bersih), metadata, dan catatan penugasan, supaya saya tahu apa yang disunting.
9. Sebagai Copy Editor, saya ingin status tugas berubah dari `assigned` ke `in_progress` saat saya mengunggah berkas pertama.
10. Sebagai Copy Editor, saya ingin mengunggah satu atau lebih berkas hasil sunting (divalidasi seperti berkas naskah) ke S3 lewat controller + Policy, supaya hasil kerja tersimpan aman.
11. Sebagai Copy Editor, saya ingin menulis catatan untuk author tentang perubahan besar, supaya author paham.
12. Sebagai Copy Editor, saya ingin mengirim hasil sunting ke author sekali saja; setelah dikirim berkas terkunci, supaya jejaknya jelas.
13. Sebagai Copy Editor, saya tidak boleh mengakses naskah yang bukan tugas saya atau dari jurnal lain.
14. Sebagai author, saya ingin notifikasi saat hasil copyediting siap diperiksa.
15. Sebagai author, saya ingin mengunduh berkas hasil sunting dan catatan Copy Editor di detail Naskah Saya.
16. Sebagai author, saya ingin menyetujui hasil sunting atau meminta perbaikan dengan catatan wajib, supaya naskah tidak terbit dengan kesalahan.
17. Sebagai author, saya hanya punya satu putaran; setelah saya menjawab, jawaban final dan tidak bisa diubah.
18. Sebagai Copy Editor, saya ingin bila author meminta perbaikan, saya boleh mengunggah berkas perbaikan dan mengirim ulang sekali ke SE (bukan ke author lagi), supaya alur tidak berputar tanpa batas.
19. Sebagai Section Editor, saya ingin melihat hasil sunting, jawaban author, dan berkas perbaikan, supaya saya menimbang sebelum menutup.
20. Sebagai Section Editor, saya ingin menandai copyediting selesai hanya bila author sudah menjawab, supaya persetujuan tidak terlewat.
21. Sebagai Section Editor, saya ingin saat copyediting selesai status tugas menjadi `completed`, naskah menjadi `in_production`, dan tahap naskah berpindah ke production.
22. Sebagai Section Editor, saya ingin berkas hasil sunting terakhir menjadi naskah final yang dipakai production.
23. Sebagai Section Editor, saya tidak ingin dua orang menandai selesai bersamaan menghasilkan transisi ganda.
24. Sebagai EIC, saya ingin kartu dan daftar naskah `in_copyediting` di jurnal saya, supaya saya memantau.
25. Sebagai EIC, saya ingin tenggat copyediting terisi dari pengaturan tenggat tahap jurnal dan boleh diubah SE; label "terlambat" ditampilkan (penegakan di Fase 9).
26. Sebagai Admin Jurnal dan Admin Sistem, saya tetap tidak punya akses isi naskah (keputusan 11 dan 27).

### 8B. Production, edisi, publikasi, dan DOI

27. Sebagai Section Editor, saya ingin halaman Production untuk naskah `in_production` yang ditugaskan kepada saya.
28. Sebagai Section Editor, saya ingin mengunggah galley PDF (satu atau lebih, dengan label mis. "PDF" atau "PDF Inggris"), supaya pembaca punya berkas unduhan.
29. Sebagai Section Editor, saya ingin menghapus atau mengganti galley selama artikel belum terbit.
30. Sebagai Section Editor, saya ingin melengkapi metadata artikel: kata kunci, bahasa, lisensi, daftar pustaka, dan DOI. *(Diperbarui: lisensi kini ditetapkan jurnal dan disetujui author saat mengirim naskah; lihat `.scratch/lisensi-artikel-jurnal/spec.md`.)*
31. Sebagai Section Editor, saya ingin DOI terisi otomatis dari prefix jurnal dan pola sufiks, dengan opsi mengubahnya manual sebelum terbit.
32. Sebagai Section Editor, saya ingin menandai artikel "siap dijadwalkan" hanya bila ada minimal satu galley PDF dan metadata wajib terisi, supaya tidak ada artikel tanpa berkas.
32a. Sebagai Section Editor, saya ingin mengirim galley final ke author untuk diperiksa (sekali, dengan catatan opsional), supaya kesalahan terakhir tertangkap sebelum terbit.
32b. Sebagai author, saya ingin notifikasi dan panel "Pemeriksaan galley" di detail Naskah Saya dengan unduhan galley, supaya saya bisa memeriksa berkas yang akan terbit.
32c. Sebagai author, saya ingin menyetujui galley (tidak ada perbaikan) atau meminta perbaikan dengan catatan wajib; jawaban hanya sekali dan final.
32d. Sebagai Section Editor, saya ingin galley terkunci selagi author memeriksa dan setelah disetujui, supaya yang disetujui sama dengan yang terbit.
32e. Sebagai Section Editor, saya ingin bila author meminta perbaikan galley terbuka lagi dan saya mengganti galley (tanpa putaran kedua ke author); artikel dianggap siap setelah galley diperbarui.
32f. Sebagai EIC, saya ingin artikel hanya muncul sebagai kandidat edisi dan hanya bisa diterbitkan bila pemeriksaan galley oleh author tuntas, supaya tidak ada artikel terbit tanpa persetujuan author.
32g. Sebagai EIC atau Section Editor, saya ingin panel "Berkas" di detail naskah juga memuat berkas copyediting (hasil sunting dan perbaikan) dan galley, supaya semua berkas naskah terlihat di satu tempat. Panel hanya untuk melihat dan mengunduh: unggah dan hapus tetap di tab Copyediting dan Produksi, dan unduhan memakai route serta Policy tab tersebut.
33. Sebagai EIC, saya ingin membuat edisi (volume, nomor, tahun, judul, deskripsi) berstatus `draft`, dengan kombinasi unik per jurnal.
34. Sebagai EIC, saya ingin mengubah dan mengarsipkan edisi.
35. Sebagai EIC, saya ingin memasukkan artikel yang siap ke sebuah edisi, mengatur urutan, dan mengisi halaman awal dan akhir.
36. Sebagai EIC, saya ingin mengeluarkan artikel dari edisi `draft` atau `scheduled`, supaya susunan bisa diperbaiki.
37. Sebagai EIC, saya ingin satu artikel hanya masuk satu edisi.
38. Sebagai EIC, saya ingin menjadwalkan edisi dengan tanggal terbit, sehingga status edisi `scheduled` dan artikelnya `scheduled`.
39. Sebagai EIC, saya ingin menerbitkan edisi (sekarang atau pada tanggal terjadwal), sehingga edisi `published` dan artikelnya `published` dengan tanggal terbit.
40. Sebagai EIC, saya ingin edisi tidak bisa diterbitkan bila kosong atau ada artikel tanpa galley.
41. Sebagai EIC, saya ingin pengaturan Crossref jurnal (username, password, prefix DOI, mode uji atau produksi) di halaman pengaturan, dengan kredensial tersimpan terenkripsi dan tidak pernah ditampilkan ulang. *(Diubah: pengaturan ini kini dikelola Admin Jurnal sebagai tab Crossref & DOI di Atur Jurnal; EIC tidak lagi mengubahnya. Lihat `.scratch/crossref-di-atur-jurnal/spec.md`.)*
42. Sebagai EIC, saya ingin saat artikel terbit, pendaftaran DOI ke Crossref berjalan di antrean, bukan di request web, supaya penerbitan tidak lambat atau gagal karena jaringan.
43. Sebagai EIC, saya ingin melihat status DOI tiap artikel (belum didaftarkan, menunggu, terdaftar, gagal) dan pesan galat terakhir.
44. Sebagai EIC, saya ingin tombol "Coba lagi" untuk DOI yang gagal, supaya saya tidak perlu minta developer.
45. Sebagai EIC, saya ingin penerbitan tetap berhasil walau Crossref gagal; DOI bisa didaftarkan ulang kemudian.
46. Sebagai EIC, saya ingin jurnal tanpa prefix atau kredensial Crossref tetap bisa menerbitkan (DOI dilewati dengan peringatan), supaya jurnal tanpa DOI tidak terhalang.
47. Sebagai author, saya ingin notifikasi saat artikel saya dijadwalkan dan saat terbit, lengkap dengan tautan publik dan DOI.
48. Sebagai author, saya ingin status naskah di Naskah Saya mengikuti `in_copyediting`, `in_production`, `scheduled`, `published`.
49. Sebagai EIC, saya ingin kartu dasbor untuk Siap Dijadwalkan, Terjadwal, dan Terbit yang sama persis dengan daftarnya.

### 8C. Halaman publik

50. Sebagai pembaca, saya ingin beranda jurnal `/j/{slug}` dengan deskripsi, fokus dan ruang lingkup, edisi terbaru, dan artikel terbaru, serta Quick Menu dari halaman jurnal, supaya saya memahami jurnal itu.
51. Sebagai pembaca, saya ingin daftar semua edisi terbit (arsip) yang diurutkan terbaru dulu.
52. Sebagai pembaca, saya ingin halaman edisi yang memuat daftar artikelnya sesuai urutan dan halaman.
53. Sebagai pembaca, saya ingin halaman artikel dengan judul, penulis, afiliasi, abstrak, kata kunci, tanggal terbit, edisi, DOI (tertaut), lisensi, dan daftar pustaka.
54. Sebagai pembaca, saya ingin tombol Unduh PDF yang mengunduh galley publik tanpa login.
55. Sebagai pembaca, saya ingin tombol Kutip yang menampilkan sitasi APA yang bisa disalin serta unduhan BibTeX dan RIS.
56. Sebagai pembaca, saya ingin mencari artikel berdasarkan judul, abstrak, dan kata kunci, dengan paginasi.
57. Sebagai pembaca, saya ingin mencari penulis berdasarkan nama dan melihat artikel mereka.
58. Sebagai pembaca, saya ingin pencarian bisa dibatasi ke satu jurnal atau semua jurnal di portal.
59. Sebagai pembaca, saya hanya melihat artikel `published` dari edisi `published` di jurnal `active`; draf, terjadwal, dan ditarik tidak pernah tampil atau bisa diunduh.
60. Sebagai pembaca, saya ingin tautan Unduh PDF tidak membuka path S3 mentah, melainkan lewat controller yang mengecek status terbit.
61. Sebagai pemilik jurnal, saya ingin halaman publik memakai tema dan komponen publik yang ada (`<x-layouts.public>`), responsif sampai ponsel.
62. Sebagai Admin Sistem, saya ingin jurnal berstatus `archived` tidak menampilkan artikel barunya di pencarian umum, tetapi arsip tetap bisa dibaca bila kebijakan akses memperbolehkan.

### 8D. Penghentian naskah setelah diterima

63. Sebagai EIC, saya ingin menghentikan naskah yang sudah diterima (`in_copyediting`, `in_production`, `scheduled`) dengan alasan wajib, supaya kasus bermasalah tidak terbit.
64. Sebagai Admin Jurnal, saya ingin juga bisa menghentikan naskah dengan alasan, walau tidak melihat isinya.
65. Sebagai EIC, saya ingin naskah yang dihentikan menjadi `withdrawn`, dikeluarkan dari edisi `draft` atau `scheduled`, dan tugas copyediting ditutup.
66. Sebagai EIC, saya tidak boleh menghentikan artikel yang sudah `published` lewat fitur ini (retraksi di luar lingkup).
67. Sebagai author, saya ingin notifikasi bahwa naskah saya dihentikan beserta alasannya.
68. Sebagai pemilik jurnal, saya ingin penghentian tercatat di `submission_logs` dengan pelaku dan alasan.

### Lintas peran

69. Sebagai pengguna di jurnal lain, saya tidak boleh mengakses naskah, edisi, atau galley jurnal yang bukan milik saya (isolasi antarjurnal).
70. Sebagai EIC yang juga penulis naskah, saya tidak boleh menerbitkan atau mengatur edisi untuk naskah saya sendiri, seperti aturan keputusan.
71. Sebagai pengguna, saya ingin tindakan ganda (klik ganda, dua tab) tidak membuat transisi atau data ganda.

## Implementation Decisions

Pembagian peran (peran tetap tujuh, tanpa peran baru):

- **Copy Editor** (peran yang sudah ada di jurnal) melakukan penyuntingan. **Section Editor** yang ditugaskan menugaskan Copy Editor, menjalankan production (galley dan metadata), dan menutup copyediting. **EIC** juga boleh menugaskan Copy Editor, menyusun edisi, menjadwalkan, menerbitkan, dan mengelola Crossref. Tidak ada peran Layout Editor; production dipegang SE.
- Admin Jurnal dan Admin Sistem tetap tanpa akses isi naskah. Admin Jurnal hanya boleh menghentikan naskah (8D) dan mengelola pengaturan, tanpa membuka isi. Alasan penghentian wajib diisi, masuk log, dan author selalu diberi tahu, sebagai pengaman karena pelaku tidak melihat isi naskah.

Alur status (memperluas `SubmissionStatus` yang ada; tidak ada status baru):

- `in_copyediting` (otomatis saat EIC menerima) → `in_production` (SE menutup copyediting) → `scheduled` (edisi dijadwalkan) → `published` (edisi diterbitkan). Naskah di `in_copyediting`, `in_production`, dan `scheduled` bisa `withdrawn` lewat penghentian EIC atau Admin Jurnal (8D); `published` tidak.
- Tahap naskah (`current_stage`) mengikuti: `copyediting`, `production`, `published`.

Copyediting (8A):

- Tabel `copyediting` yang sudah ada dipakai: satu baris per naskah, status `assigned | in_progress | completed`, dengan `copyeditor_id`, `assigned_by`, `due_date`, `notes`. Tambahan kolom lewat migration baru untuk menyimpan: catatan Copy Editor untuk author, waktu kirim ke author, jawaban author (`approved | changes_requested`), catatan jawaban, dan penanda kiriman perbaikan. Detailnya diputuskan di tiket skema; dokumentasikan di `docs/schema.sql` sebagai versi berikutnya.
- Berkas hasil sunting disimpan di `submission_files` dengan `file_stage = copyedit` dan `file_type = copyedited` (nilai ini sudah ada di skema). Path S3 mengikuti pola `journals/{id}/submissions/...` dan unduhan lewat controller + Policy.
- Satu putaran author: Copy Editor kirim ke author → author menyetujui atau meminta perbaikan → bila perbaikan, Copy Editor mengunggah dan mengirim sekali ke SE → SE menutup. Tidak ada putaran lanjutan.
- Aturan penutupan: SE hanya bisa menutup bila author sudah menjawab. Penutupan memindahkan naskah ke `in_production` dan mengisi `completed_at`.
- Penugasan dan penggantian Copy Editor memakai service bertransaksi + `lockForUpdate`. Penggantian tidak boleh bila sudah ada berkas hasil sunting.
- Tenggat copyediting memakai `DeadlineStage` yang sudah ada dan `StageDueDate`. Penegakan, pengingat, dan perpanjangan tetap di Fase 9.
- Notifikasi in-app lewat `SubmissionNotifier`: `copyedit_assigned` (sudah ada di daftar tipe), dan tipe baru untuk hasil siap diperiksa author, jawaban author, serta copyediting selesai. Penambahan tipe hanya komentar kolom VARCHAR (pola Fase 5–7). Aksi log baru ditambahkan ke daftar putih.

Production dan metadata (8B):

- Galley memakai tabel `production_files` yang ada (tipe `pdf`; `html`, `xml`, `epub` ditunda). `is_public` menandai galley yang boleh diunduh publik; baru bernilai efektif setelah artikel terbit. Validasi berkas mengikuti berkas naskah (tipe dari isi, batas ukuran) dan hanya PDF.
- Metadata artikel memakai `article_metadata` (satu per naskah). Halaman awal dan akhir ada di `issue_articles`.
- "Siap dijadwalkan" turunan dari data: minimal satu galley PDF, metadata wajib (bahasa, lisensi) terisi, **dan pemeriksaan galley oleh author tuntas**. Bukan status baru.
- Edisi memakai tabel `issues` dan `issue_articles` yang ada. Status edisi `draft | scheduled | published | archived`. Satu artikel satu edisi (sudah dijaga unique). Edisi `published` tidak bisa diubah isinya selain koreksi halaman; mengeluarkan artikel dari edisi terbit di luar lingkup.
- Penerbitan edisi mengubah status edisi dan semua artikelnya dalam satu transaksi. Penjadwalan dengan tanggal mendatang hanya mengubah status ke `scheduled`; perpindahan otomatis ke `published` saat tanggalnya tiba memerlukan scheduler (Fase 9). Sampai itu ada, EIC menerbitkan manual dan tombolnya aktif untuk edisi `scheduled` maupun `draft`.
- **Pemeriksaan galley oleh author (proof, ditambahkan setelah 8B selesai):** tabel baru `production_proofs` (satu per naskah: `sent_by`, `sent_notes`, `sent_at`, `response` `approved|changes_requested`, `response_notes`, `responded_at`, `revised_at`). SE bertugas atau EIC mengirim sekali saat naskah `in_production` dan galley PDF sudah ada (`ProductionProofManager::send`, ability `sendProof`). Author pemilik naskah mengunduh galley (`viewProof`) dan menjawab sekali, final (`answerProof`, `respond`); catatan wajib bila meminta perbaikan. Tidak ada putaran kedua ke author dan tidak ada peran baru.
- **Penguncian galley:** selagi author belum menjawab dan setelah disetujui, tambah, ganti, dan hapus galley ditolak (`ProductionManager`). Bila author meminta perbaikan, galley terbuka; saat SE menambah atau mengganti galley, `revised_at` terisi dan pemeriksaan dianggap tuntas (`ProductionProof::isResolved()`: disetujui, atau diminta perbaikan dan sudah dikerjakan). Author tidak mengunggah berkas sendiri.
- **Gerbang kesiapan:** `ProductionPanel::readiness()` dan scope `Submission::readyToSchedule()` menambah syarat "Galley sudah diperiksa author"; `IssuePublisher` memakai definisi yang sama sehingga edisi tidak terbit bila ada artikel yang belum tuntas diperiksa.
- Notifikasi baru `proof_sent` (ke author) dan `proof_responded` (ke SE naskah; EIC bila tanpa SE). Aksi log baru `production_proof_sent` dan `production_proof_responded`.

Crossref (8B):

- Pendaftaran DOI ke Crossref lewat deposit XML (`doi_batch`) dengan metadata artikel dan URL halaman artikel publik sebagai resource. Memakai HTTP client Laravel bawaan, tanpa paket baru (aturan: dependensi tidak diubah tanpa persetujuan).
- `journals.doi_prefix` yang sudah ada dipakai. Kredensial Crossref (username, password) dan mode (`test` atau `production`) disimpan per jurnal dalam bentuk terenkripsi (cast `encrypted`); skema menambah kolom lewat migration baru. Password tidak pernah dikirim ke view atau log.
- Pola DOI: `{prefix}/{singkatan}.{tahun}.{nomor urut per jurnal}` (contoh `10.12345/jti.2026.0042`). Sufiks bersifat opaque dan stabil: tidak memakai ID naskah internal supaya tidak membocorkan jumlah naskah, dan nomor urut dihitung per jurnal secara aman dari race condition. Dibuat saat artikel masuk edisi atau siap dijadwalkan; boleh diubah manual sebelum terbit; setelah `registered` tidak boleh diubah.
- Status DOI per artikel (kolom baru di `article_metadata`): `none | pending | registered | failed`, `doi_deposited_at`, dan `doi_last_error`. Deposit dijalankan oleh job antrean (`QUEUE_CONNECTION=redis`) yang idempoten; kegagalan menyimpan galat dan tidak membatalkan penerbitan; EIC bisa mencoba ulang dari UI.
- Bila prefix atau kredensial kosong, DOI dilewati dan tidak dianggap galat. Registrasi DOI di mode `test` memakai endpoint uji Crossref.
- Konfirmasi hasil deposit asinkron Crossref (email/laporan batch) tidak dipoll; status `registered` berarti deposit diterima. Pengecekan hasil akhir dicatat sebagai backlog.

Halaman publik (8C):

- Rute publik di bawah `/j/{slug}` untuk beranda, arsip edisi, edisi, dan artikel; rute pencarian portal yang sudah ada diperluas dari hanya jurnal ke artikel dan penulis. Memakai `<x-layouts.public>`, komponen kartu artikel dari `docs/UI.md` (baris atas nama jurnal dan tanggal terbit, judul, penerbit, tautan edisi, cuplikan abstrak, DOI, tombol Unduh PDF dan Kutip).
- Artikel hanya tampil bila naskah `published`, edisinya `published`, dan jurnal `active`. Query publik dikapsulkan di satu tempat supaya aturan ini tidak tersebar.
- Unduh PDF lewat controller yang memeriksa aturan di atas lalu mengalirkan berkas S3; path S3 tidak pernah dibuka ke publik. Unduhan dihitung bila mudah ditambahkan, bukan syarat.
- Kutip: sitasi APA sebagai teks yang bisa disalin, serta unduhan BibTeX dan RIS yang dibangun dari metadata. Satu kelas pembentuk sitasi dengan tiga format.
- Pencarian artikel: judul, abstrak, dan kata kunci memakai query database (LIKE/FULLTEXT sesuai yang sudah ada di pencarian jurnal); pencarian penulis berdasarkan nama pada `submission_authors` untuk artikel terbit. Mesin pencari eksternal tidak dipakai.
- Metadata kepala halaman untuk mesin pencari ilmiah (mis. tag Highwire/Dublin Core) ditambahkan di halaman artikel bila sederhana; lengkapnya dicatat sebagai backlog.

Penghentian (8D):

- Memperluas `SubmissionWithdrawer` atau service sejajar untuk aktor EIC dan Admin Jurnal. Alasan wajib. Menutup tugas copyediting, mengeluarkan dari edisi `draft`/`scheduled`, mengubah status ke `withdrawn`, mencatat log, dan menotifikasi author. Diblokir untuk `published`.
- `SubmissionStatus::allowedNext()` dan komentar di enum diperbarui; keputusan 14 dan 16 di `docs/Progress.md` diperbarui.

Dasbor dan navigasi:

- Dasbor Copy Editor yang sudah ada diberi tautan ke halaman tugas. Dasbor SE dan EIC diberi kartu baru. Sidebar tiap peran menampilkan menu baru (Copyediting, Production, Edisi) dengan jumlah yang sama persis dengan daftarnya.

Data demo:

- `DemoDataSeeder` (idempoten) diperluas dengan naskah demo di tiap tahap Fase 8: copyediting berjalan, menunggu persetujuan author, production, edisi draft, edisi terbit dengan artikel dan galley, dan satu naskah dihentikan. Berkas demo yang butuh S3 mengikuti catatan backlog Fase 7.

## Testing Decisions

- **Seam tunggal: tes HTTP Feature (Pest)** yang menembus route → controller → service → database, seperti Fase 4–7. Tidak ada seam baru. Satu pengecualian terkendali: Crossref dipanggil lewat HTTP client Laravel dan diuji dengan `Http::fake()` serta `Queue::fake()`, jadi tetap di seam yang sama (batas jaringan, bukan kelas internal). Tes menguji perilaku eksternal (status, redirect, isi halaman, baris database, notifikasi, log, isi XML yang dikirim), bukan detail implementasi.
- Cakupan:
  - **8A:** penugasan (hanya Copy Editor aktif jurnal ini, ganti sebelum ada berkas), unggah hasil sunting, kirim ke author, jawaban author (satu putaran, final), kiriman perbaikan, penutupan hanya setelah author menjawab, transisi `in_production`, ganda-klik, otorisasi dan isolasi jurnal, dasbor Copy Editor sama persis dengan daftar.
  - **8B:** galley (hanya PDF, hapus/ganti sebelum terbit), syarat siap dijadwalkan, CRUD edisi dan unik kombinasi, tambah/keluarkan artikel dan urutan, jadwal, terbitkan (semua artikel ikut berubah, edisi kosong atau tanpa galley ditolak), Crossref (job dikirim, XML berisi metadata benar, sukses jadi `registered`, gagal jadi `failed` tanpa menggagalkan terbit, coba lagi, tanpa prefix atau kredensial dilewati, kredensial terenkripsi dan tidak bocor ke respons), EIC penulis tidak boleh menerbitkan naskahnya sendiri.
  - **8C:** hanya artikel terbit dari edisi terbit di jurnal aktif yang tampil di beranda, arsip, edisi, artikel, dan pencarian (tes negatif untuk draft, terjadwal, ditarik, jurnal arsip, jurnal lain); Unduh PDF dari artikel tak terbit mengembalikan 404; format APA/BibTeX/RIS; pencarian artikel dan penulis dengan paginasi dan pembatasan jurnal.
  - **8D:** EIC dan Admin Jurnal bisa menghentikan, author/SE/Copy Editor tidak; `published` ditolak; efek samping (tugas copyediting, edisi, log, notifikasi); alasan wajib.
  - **Skema:** tes di `tests/Feature/Schema` untuk migration baru.
- Tes yang baik di proyek ini: menyatakan hasil yang terlihat pengguna atau tersimpan, tidak mengunci nama method internal; menyertakan kasus negatif otorisasi dan kebocoran data (mis. author tak melihat berkas milik orang lain, publik tak melihat draf).
- Prior art: `tests/Feature/Editorial` (screening, keputusan, revisi), `tests/Feature/Reviewer`, `tests/Feature/Submissions`, `tests/Feature/Dashboard`, `tests/Feature/Schema`, dan `tests/Feature/HomeTest.php` untuk halaman publik. Pakai factory yang ada; cek state khusus sebelum menyusun data manual.
- Uji konkurensi sungguhan tetap backlog; `lockForUpdate` diuji berurutan.
- Jalankan `vendor/bin/pint --dirty --format agent` dan tes terarah per tiket; seluruh suite di tiket penutup tiap sub-fase.

## Out of Scope

- Scheduler (penerbitan otomatis edisi terjadwal, pengingat, penegakan dan perpanjangan tenggat, pembatalan otomatis), email: Fase 9.
- Galley HTML, XML, EPUB; tata letak otomatis.
- Retraksi atau koreksi artikel yang sudah terbit; mengeluarkan artikel dari edisi terbit.
- Polling hasil akhir deposit Crossref; DOI ke registrar lain (DataCite dll); pembaruan metadata DOI setelah terdaftar.
- Peran Layout Editor atau Proofreader terpisah; putaran copyediting lebih dari satu.
- Metrik unduhan dan sitasi; mesin pencari eksternal (Meilisearch dll); OAI-PMH; RSS.
- Kebijakan akses `delayed_open_access` dan `subscription` untuk unduhan (semua jurnal diperlakukan terbuka sampai ada keputusan).
- Halaman statis jurnal di luar Halaman Jurnal yang sudah ada, dan menu Kategori.
- Penggantian Section Editor setelah ditugaskan (Fase 9).

## Further Notes

- **Keputusan yang sudah dikonfirmasi pengguna:** production dipegang SE (peran Layout Editor bisa ditambah kelak tanpa ubah tabel); Admin Jurnal boleh menghentikan naskah tanpa akses isi; kebijakan akses non-open-access ditunda (kolom `access_policy` sudah ada, cukup tambah pengecekan di controller unduhan); pola sufiks DOI opaque per jurnal.
- Kredensial Crossref sensitif: jangan masuk log, seeder demo, atau `.env.example` dengan nilai asli. Mode uji dipakai sampai pengguna mengganti ke produksi.
- Antrean memakai Redis; deploy (Fase 10) harus menjalankan worker. Selama pengembangan, `docker compose` perlu menjalankan `queue:work` atau memakai driver `sync` untuk uji manual.
- Keputusan desain baru dalam `docs/Progress.md` dimulai dari nomor 48. Tiket penutup tiap sub-fase memperbarui `docs/Progress.md` (status fase, keputusan, backlog, jumlah tes) dan `docs/schema.sql` (versi baru).
- **Penempatan UI copyediting:** tidak ada halaman detail copyediting terpisah. Di sisi editorial, bagian "Copyediting" tampil di halaman detail naskah (di bawah progress tracker) menggantikan "Proses review" saat naskah `in_copyediting`, dengan "Riwayat review" sebagai tab kedua. "Ruang diskusi" berupa utas terstruktur (penugasan, hasil sunting + catatan Copy Editor, jawaban author, perbaikan), bukan chat bebas. Hal yang sama berlaku di detail Naskah Saya author. Copy Editor memakai halaman tugasnya sendiri karena tidak punya akses ke halaman detail naskah.
- Urutan tiket yang disarankan: 8A skema copyediting → penugasan → unggah dan kirim ke author → jawaban author → penutupan; 8B galley dan metadata → edisi → jadwal dan terbit → Crossref → dasbor; 8C beranda dan arsip → halaman artikel dan unduh → Kutip → pencarian; 8D penghentian; lalu data demo dan tutup docs.
