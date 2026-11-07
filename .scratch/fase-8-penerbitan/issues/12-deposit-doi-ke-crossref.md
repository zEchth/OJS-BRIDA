# 12: Deposit DOI ke Crossref

**What to build:** Saat artikel terbit, job antrean mengirim deposit XML `doi_batch` ke Crossref (endpoint uji bila mode uji). Status DOI `pending` → `registered` atau `failed` dengan pesan galat. Kegagalan tidak membatalkan penerbitan. Jurnal tanpa prefix atau kredensial dilewati tanpa galat. EIC melihat status dan punya tombol coba lagi.

**Blocked by:** 10, 11.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Job dikirim saat terbit; XML berisi metadata dan URL artikel yang benar (diuji `Http::fake()` + `Queue::fake()`).
- [ ] Sukses → `registered`; gagal → `failed` + galat, penerbitan tetap berhasil.
- [ ] Tanpa prefix/kredensial → dilewati.
- [ ] Coba lagi bekerja dan idempoten; DOI `registered` tidak didaftarkan ulang.
- [ ] Kredensial tidak muncul di log; tes lulus.
