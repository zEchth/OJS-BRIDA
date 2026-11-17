Status: done

# Spec: Lisensi dan hak cipta artikel ditetapkan jurnal dan disetujui author

Memperbarui keputusan lisensi Fase 8 (`.scratch/fase-8-penerbitan/spec.md`, user story 30): lisensi tidak lagi
dipilih bebas oleh Section Editor di tahap production.

## Problem Statement

Hak cipta artikel milik penulis. Lisensi Creative Commons yang tampil di halaman artikel adalah izin dari pemilik hak
cipta kepada pembaca. Selama ini lisensi dipilih SE lewat dropdown di tahap production, dan author tidak pernah
ditanya. Akibatnya lisensi yang terbit bisa berbeda dari yang dikehendaki penulis (mis. author menginginkan
CC BY-NC, yang terbit CC BY). Ini masalah legal, bukan hanya tampilan. Author juga tidak bisa tahu lisensi jurnal
sebelum mengirim naskah.

## Solution

- Admin Jurnal menetapkan **satu lisensi artikel** untuk jurnalnya di Atur Jurnal (panel Kebijakan).
- Di langkah Persyaratan wizard Kirim Naskah, author wajib mencentang pernyataan "Saya setuju bila naskah ini
  diterbitkan, artikelnya dirilis di bawah lisensi ...", lengkap dengan tautan ke ketentuan lisensinya. Lisensi yang
  disetujui disimpan pada naskah.
- Author yang tidak setuju tidak bisa melanjutkan; draf tetap tersimpan. Lisensi adalah syarat jurnal, sama seperti
  butir persyaratan wajib lain.
- Di tahap production, lisensi naskah tampil sebagai teks "Disetujui author saat mengirim naskah" dan tidak bisa
  diganti. Server selalu memakai lisensi tersetujui saat metadata disimpan.
- Beranda publik jurnal menampilkan "Lisensi: ..." supaya author tahu sebelum mendaftar dan mengirim.
- Admin Jurnal juga menetapkan **pemegang hak cipta** (Penulis atau Jurnal; bawaan Penulis). Pernyataan di wizard
  menyebut jurnal bila jurnal yang memegang hak cipta, dan pilihan ini disimpan pada naskah bersama lisensinya.
- Halaman artikel menampilkan "© {tahun terbit} {penulis atau nama jurnal}" dan "Artikel ini diterbitkan di bawah
  lisensi ...".
- Deposit Crossref memuat lisensi artikel dan penanda bebas dibaca (AccessIndicators), supaya layanan seperti
  Unpaywall dan mesin pencari mengenali artikel sebagai open access.
- Jurnal yang belum menetapkan lisensi berperilaku seperti sebelumnya: tidak ada pernyataan di wizard, dan SE memilih
  lisensi di production.

## User Stories

1. Sebagai Admin Jurnal, saya ingin menetapkan lisensi artikel jurnal saya dari daftar lisensi CC, supaya semua
   artikel terbit dengan lisensi yang sama dan jelas.
2. Sebagai Admin Jurnal, saya ingin penjelasan bahwa mengganti lisensi tidak mengubah naskah yang sudah dikirim.
3. Sebagai Author, saya ingin melihat dan menyetujui lisensi jurnal sebelum mengirim naskah, beserta tautan ke
   ketentuannya, supaya saya tahu izin apa yang saya berikan kepada pembaca.
4. Sebagai Author, saya tidak bisa melanjutkan wizard tanpa menyetujui lisensi; draf saya tetap tersimpan.
5. Sebagai Author yang draf-nya sudah menyetujui lisensi lama, saya diminta menyetujui ulang bila jurnal mengganti
   lisensinya sebelum saya mengirim.
6. Sebagai Section Editor, saya ingin lisensi naskah sudah terisi dari persetujuan author, supaya saya tidak perlu
   (dan tidak bisa) memilih lisensi yang tidak disetujui penulis.
7. Sebagai pengunjung, saya ingin melihat lisensi jurnal di beranda jurnal.
8. Sebagai Admin Jurnal, saya ingin memilih apakah hak cipta artikel dipegang penulis atau jurnal.
9. Sebagai Author, saya ingin tahu siapa pemegang hak cipta sebelum menyetujui, dan diminta menyetujui ulang bila
   jurnal menggantinya sebelum naskah saya kirim.
10. Sebagai pembaca, saya ingin melihat pemegang hak cipta dan tahunnya bersama lisensi di halaman artikel.
11. Sebagai pengelola jurnal, saya ingin lisensi ikut terdaftar di Crossref.
12. Sebagai Admin Sistem, saya ingin menetapkan lisensi dan pemegang hak cipta saat membuat atau mengubah jurnal.

## Implementation Decisions

- **Skema (v3.18):** `journals.license_url` (lisensi jurnal, nullable), `journals.copyright_holder` (`author` |
  `journal`, bawaan `author`), `submissions.license_url` dan `submissions.copyright_holder` (yang disetujui author,
  nullable). Satu migration `add_license_and_copyright_to_journals_and_submissions`. `article_metadata.license_url` tetap sumber lisensi artikel terbit; syarat kesiapan
  dan halaman publik tidak berubah.
- **Daftar lisensi:** tetap `App\Support\ArticleOptions::licenses()`; validasi di `JournalSettingsRequest`.
  `Journal::licenseName()` memberi nama lisensi atau null. Aturan validasi ada di `JournalRequest`, sehingga berlaku
  di Atur Jurnal dan form jurnal Admin Sistem; isian dan tampilannya dipakai bersama lewat komponen
  `x-journal-license-fields` dan `x-journal-license-info`. Jurnal baru dari Admin Sistem bawaannya hak cipta pada
  penulis.
- **Persetujuan:** `AgreeRequirementsRequest` mewajibkan `agree_license` (accepted) hanya bila jurnal punya lisensi.
  `SubmissionWizardController::agreeRequirements` menyimpan lisensi jurnal saat itu ke `submissions.license_url`
  (null bila jurnal belum menetapkan).
- **Pengiriman:** `SubmissionSubmitter::blockers()` menolak bila jurnal punya lisensi yang berbeda dari lisensi yang
  disetujui naskah (lisensi ditetapkan atau diganti setelah persetujuan), dengan arahan ke langkah Persyaratan.
- **Production:** `ProductionManager::saveMetadata` memakai `submissions.license_url` bila terisi dan mengabaikan
  isian; isian SE hanya berlaku untuk naskah tanpa lisensi tersetujui. Panel production menampilkan teks, bukan
  dropdown.
- **Naskah lama:** naskah yang dikirim sebelum fitur ini (`license_url` kosong) tetap memakai dropdown SE. Tidak ada
  pengisian balik otomatis.
- **Hak cipta:** pilihan di `ArticleOptions::copyrightHolders()`, konstanta `Journal::COPYRIGHT_AUTHOR` dan
  `COPYRIGHT_JOURNAL`. `agreeRequirements` menyalin pemegang hak cipta jurnal ke naskah; penghalang kirim dan tanda
  "sudah disetujui" juga membandingkannya. `Submission::copyrightNotice()` memakai pemegang tersimpan (naskah lama:
  pengaturan jurnal saat ini), nama penulis berurutan atau nama jurnal, dan tahun terbit dalam WITA (cadangan: tahun
  terbit atau tahun edisi). Ditampilkan di tab Lisensi halaman artikel.
- **Crossref:** `CrossrefXml` menulis `<ai:program name="AccessIndicators">` berisi `ai:free_to_read` dan
  `ai:license_ref applies_to="vor"` (dengan `start_date` = tanggal terbit edisi) setelah `pages` dan sebelum
  `doi_data`; dilewati bila lisensi artikel kosong. Sudah divalidasi terhadap `crossref5.3.1.xsd` resmi.
- **Data demo:** jurnal demo memakai CC BY 4.0 dengan hak cipta pada penulis, dan naskah demo yang sudah dikirim
  dianggap telah menyetujuinya.

## Testing Decisions

- Tes fitur Pest tingkat HTTP dan basis data: `tests/Feature/Submissions/ArticleLicenseTest.php`.
- Cakupan: simpan dan hapus lisensi jurnal; tolak lisensi di luar daftar; penanda beranda publik; pernyataan tampil
  atau tidak di wizard; tolak tanpa persetujuan tanpa menyimpan; simpan lisensi tersetujui; jurnal tanpa lisensi
  tidak mewajibkan; penghalang kirim bila lisensi jurnal berubah; production memaksa lisensi tersetujui dan
  menampilkannya sebagai teks; naskah tanpa lisensi tersetujui tetap memakai pilihan SE; pemegang hak cipta (bawaan,
  simpan, tolak nilai asing, pernyataan wizard, penghalang kirim, keterangan di halaman artikel tidak ikut berubah
  bila pengaturan jurnal diganti); XML Crossref memuat AccessIndicators sebelum `doi_data` dan melewatinya bila
  lisensi kosong.
- **Prior art:** `WizardRequirementsTest`, `WizardSubmitTest`, `AcceptingSubmissionsTest`, `ProductionTest`.

## Out of Scope

- Author memilih dari beberapa lisensi yang diizinkan jurnal (diputuskan: satu lisensi per jurnal).
- Pengecualian lisensi per naskah oleh SE/EIC dengan alasan dan riwayat (ditambahkan bila ada jurnal yang butuh;
  saat ini pengecualian diselesaikan di luar sistem).
- Formulir tertulis bertanda tangan (*License to Publish* / *Copyright Transfer Agreement*).
- Lisensi di halaman kebijakan jurnal (Admin Jurnal bisa menulisnya di Halaman Jurnal).
- Pemegang hak cipta per naskah yang berbeda dari pengaturan jurnal, dan pernyataan hak cipta di `article-meta`
  (`DC.Rights` tetap berisi URL lisensi).

## Further Notes

Keputusan pengguna (18 November 2026): satu lisensi per jurnal, author hanya menyetujui; author yang tidak setuju
tidak bisa mengirim naskah. Lanjutan di hari yang sama: lisensi dikirim ke Crossref dan pemegang hak cipta per jurnal
(bawaan penulis), lalu pilihan yang sama di form jurnal Admin Sistem. Pengecualian per naskah dan formulir bertanda tangan dicatat di backlog, bukan dikerjakan.
