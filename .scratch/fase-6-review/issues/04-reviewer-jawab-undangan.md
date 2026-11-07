# 04: Reviewer menjawab undangan

**What to build:** Reviewer punya menu (Dasbor, Undangan, Review Berjalan, Riwayat), melihat halaman **Undangan** (judul, abstrak, seksi, batas menjawab), lalu menerima atau menolak. Terima mengisi `responded_at` dan `deadline` (= `responded_at` + durasi tahap `review`); tolak wajib beralasan. Story 18–23, 31–32, 39.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] Reviewer hanya melihat undangan miliknya; undangan orang lain/jurnal lain 403/404.
- [ ] Terima: status `accepted`, `deadline` benar; tolak: alasan wajib, status `declined`; jawaban kedua pada undangan yang sudah dijawab/dibatalkan ditolak (idempotensi).
- [ ] Halaman Review Berjalan memuat review berstatus `accepted` dengan sisa waktu dan penanda mendekati tenggat.
- [ ] Notifikasi `review_accepted` / `review_declined` ke SE dan satu `submission_logs` per jawaban.
- [ ] Tes HTTP: jawab, validasi, idempotensi, otorisasi, isolasi; Pint bersih.
