# 12: Deposit DOI ke Crossref

**What to build:** Saat artikel terbit, job antrean mengirim deposit XML `doi_batch` ke Crossref (endpoint uji bila mode uji). Status DOI `pending` → `registered` atau `failed` dengan pesan galat. Kegagalan tidak membatalkan penerbitan. Jurnal tanpa prefix atau kredensial dilewati tanpa galat. EIC melihat status dan punya tombol coba lagi.

**Blocked by:** 10, 11.

**Status:** wontfix

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Job dikirim saat terbit; XML berisi metadata dan URL artikel yang benar (diuji `Http::fake()` + `Queue::fake()`).
- [x] Sukses → `registered`; gagal → `failed` + galat, penerbitan tetap berhasil.
- [x] Tanpa prefix/kredensial → dilewati.
- [x] Coba lagi bekerja dan idempoten; DOI `registered` tidak didaftarkan ulang.
- [x] Kredensial tidak muncul di log; tes lulus.

## Comments

- `CrossrefDepositor` (`queue`, `retry`, `deposit`), `CrossrefXml` (`doi_batch` 5.3.1 lewat DOM, teks otomatis di-escape), job `DepositArticleDoi` (`tries = 1`; galat disimpan, tidak dilempar). `IssuePublisher::publish` memanggil `queue()` per artikel di dalam transaksi; job dikirim `afterCommit`, jadi hanya jalan bila penerbitan berhasil.
- Dilewati tanpa galat bila prefix/username/kata sandi kosong atau artikel tanpa DOI (status tetap `none`); bila jurnal belum dikonfigurasi, flash `warning` tampil setelah menerbitkan.
- Idempoten: job hanya mengirim DOI berstatus `pending` (dikunci `lockForUpdate`), jadi `registered` tidak pernah dikirim ulang. `registered` berarti deposit diterima (HTTP 2xx); hasil akhir asinkron Crossref tidak dipoll (backlog).
- Pesan galat hanya memuat status HTTP atau nama kelas pengecualian, tanpa kredensial. Log baru: `doi_registered`, `doi_failed`, `doi_retry`.
- Coba lagi: `POST production/{submission}/doi/retry` (`SubmissionPolicy::retryDoi`, hanya EIC, artikel terbit); tombol dan pesan galat di tab Produksi.
- URL resource: `ArticleUrl::for()` = `/j/{slug}/artikel/{id}`. **Tiket 15 harus memakai pola ini** untuk rute halaman artikel.
- Endpoint di `config/services.php` (`crossref.test_url`/`production_url`). Tes: `tests/Feature/Crossref/CrossrefDepositTest.php`.


## Dicabut

- Deposit DOI ke Crossref dibatalkan atas keputusan pengguna: proyek ini tidak memakai layanan pihak ketiga (Crossref). Kode dan tesnya dihapus; versi lama ada di riwayat git (commit tiket 11 `14491f2` dan tiket 12 `6dac855`).
- Yang tersisa: kolom `article_metadata.doi` (unik, opsional) diisi manual di tab Produksi dan boleh diubah kapan saja.
