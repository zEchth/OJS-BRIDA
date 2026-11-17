# 03: Pemegang hak cipta dan lisensi di Crossref

**What to build:** Admin Jurnal memilih pemegang hak cipta (Penulis atau Jurnal) yang ikut disetujui author dan
tampil di halaman artikel sebagai "© tahun pemegang"; deposit Crossref memuat lisensi artikel (AccessIndicators).

**Blocked by:** 01

**Status:** done

Spec induk: `.scratch/lisensi-artikel-jurnal/spec.md`.

- [x] Kolom `journals.copyright_holder` (bawaan `author`) dan `submissions.copyright_holder`, digabung ke migration
      tiket 01 (belum pernah dirilis)
- [x] Pilihan "Pemegang hak cipta" di Atur Jurnal (form dan panel Kebijakan); `ArticleOptions::copyrightHolders()`
- [x] Pernyataan wizard menyebut jurnal bila jurnal memegang hak cipta; pemegang disalin ke naskah saat setuju; dicek
      ulang saat kirim
- [x] `Submission::copyrightNotice()` dan baris hak cipta di tab Lisensi halaman artikel
- [x] `CrossrefXml`: `ai:program` (free_to_read + license_ref vor) sebelum `doi_data`; divalidasi terhadap XSD resmi
- [x] Tes di `tests/Feature/Submissions/ArticleLicenseTest.php`
