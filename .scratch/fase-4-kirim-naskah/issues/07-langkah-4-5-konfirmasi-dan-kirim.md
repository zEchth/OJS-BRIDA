# 07: Langkah 4–5 — Konfirmasi dan kirim naskah

**What to build:** Author melihat ringkasan lengkap dengan badge "Siap dikirim" bila semua syarat terpenuhi, lalu menekan Finish Submission. Naskah berpindah ke status Submitted, tahap Screening dengan tenggat dari pengaturan jurnal, tercatat di riwayat, dan layar sukses menampilkan `BR-{id}`. Pengiriman ganda tidak membuat transisi atau log kedua.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q9; story 33–39).

**Blocked by:** 03, 04, 05, 06

**Status:** resolved

- [x] Ringkasan menampilkan jurnal, seksi, jenis, berkas, metadata, penulis, dan persyaratan yang disetujui; badge "Siap dikirim" hanya bila semua syarat terpenuhi, bila tidak, daftar yang kurang dengan tautan ke langkahnya.
- [x] Finish memvalidasi ulang di server: persyaratan wajib disetujui, naskah utama ada, judul, abstrak, 3–8 kata kunci, penulis dengan tepat satu korespondensi, jurnal masih aktif, peran Author masih aktif.
- [x] Dalam satu transaksi dengan penguncian baris: status draft → submitted (lewat `canTransitionTo`), `current_stage=screening`, `stage_entered_at` dan `submitted_at` = sekarang, `due_at` = sekarang + durasi tahap Screening jurnal, dan satu `submission_logs` (`submitted`, dari draft ke submitted).
- [x] Bila baris tenggat Screening jurnal tidak ada, dipakai durasi bawaan `DeadlineStage::Screening`; bila ada tetapi nonaktif, `due_at` NULL (naskah tidak pernah dianggap terlambat). Konfigurasi tenggat tidak pernah memblokir pengiriman. Tes mencakup ketiga kasus (aktif, nonaktif, tidak ada).
- [x] Kirim pada naskah yang bukan draft ditolak tanpa mengubah data atau menambah log.
- [x] Layar sukses: `BR-{id}`, "Apa yang terjadi selanjutnya?", tombol "Ke Naskah Saya". Tidak ada notifikasi (menunggu Fase 9).
- [x] Setelah terkirim, langkah wizard tidak bisa dibuka untuk diedit.
- [x] Tes HTTP: kirim lengkap (semua kolom status/tahap/tenggat dan log benar), tiap syarat yang kurang menolak, kirim dua kali, jurnal dinonaktifkan atau peran dicabut di tengah jalan, naskah orang lain → 404/403.

## Comments

- `App\Services\SubmissionSubmitter`: `blockers()` (daftar penghalang + langkah untuk memperbaikinya) dan `submit()` (transaksi, baris naskah `lockForUpdate`, pemeriksaan ulang penghalang di dalam kunci, `canTransitionTo`). `SubmissionNotReadyException` membawa daftar penghalang.
- Route: `GET confirm`, `POST submit`, `GET done` di grup `wizard.`. `confirm` kini menampilkan ringkasan lengkap + badge Siap dikirim/Belum lengkap dengan tautan "Perbaiki" (bukan lagi mengarahkan balik bila judul kosong; tes tiket 05 disesuaikan).
- Penghalang yang diperiksa (semua di server): jurnal aktif; peran Author masih aktif (`Journal::openToAuthor`); seksi dan jenis naskah masih aktif; persyaratan disetujui; naskah utama ada; judul; abstrak; kata kunci 3–8; ada penulis dan tepat satu korespondensi. Dua yang terakhir (seksi/jenis aktif) ditambahkan di luar daftar spec karena draft bisa lama tertinggal. Persyaratan wajib yang ditambah Admin Jurnal *setelah* author menyetujui tidak memblokir (yang berlaku adalah yang disetujui saat itu, snapshot tetap).
- `due_at`: ada & aktif → `now + duration_days`; **tidak ada → durasi bawaan 3 hari**; **ada tapi nonaktif → NULL** (tetap `current_stage=screening`). Konfigurasi tenggat tidak pernah memblokir (ketiganya diuji dengan waktu dibekukan).
- Kirim ganda oleh pemilik pada naskah yang sudah terkirim → diarahkan ke layar sukses tanpa mengubah data/log (diuji: satu log, `submitted_at` tidak berubah). Kirim serentak dilindungi `lockForUpdate`; tidak ada tes konkurensi sungguhan (sama dengan catatan backlog 3D).
- Layar sukses (`done`): `BR-{id}`, judul, "Apa yang terjadi selanjutnya?" (menyebut batas screening bila ada `due_at`). Tombol memakai `submissions.index` bila route itu ada ("Ke Naskah Saya"), jika belum "Ke Dasbor"; **tiket 08 cukup mendaftarkan route `submissions.index`** dan tombol berganti sendiri.
- Tidak ada notifikasi (Fase 9). Setelah terkirim, semua langkah wizard menjawab 403 (diuji).
- 350 tes lulus (+26); Pint bersih.
