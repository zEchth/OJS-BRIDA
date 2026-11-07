# 07: SE mengunggah galley PDF dan melengkapi metadata

**What to build:** Halaman Production per naskah `in_production` untuk SE yang ditugaskan: unggah, hapus, dan ganti galley PDF (dengan label), form metadata (kata kunci, bahasa, lisensi, daftar pustaka, DOI), dan penanda turunan "siap dijadwalkan" (minimal satu galley PDF dan metadata wajib terisi).

**Blocked by:** 06.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Hanya PDF (tipe dari isi) dan batas ukuran dipatuhi; berkas di S3 lewat controller + Policy.
- [ ] Hapus/ganti galley hanya sebelum terbit.
- [ ] Metadata tersimpan dan divalidasi (DOI unik).
- [ ] "Siap dijadwalkan" turunan dari data, bukan status baru.
- [ ] Hanya SE yang ditugaskan (dan EIC) yang bisa; tes otorisasi dan isolasi jurnal.
