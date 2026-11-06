# 07: Langkah 4–5 — Konfirmasi dan kirim naskah

**What to build:** Author melihat ringkasan lengkap dengan badge "Siap dikirim" bila semua syarat terpenuhi, lalu menekan Finish Submission. Naskah berpindah ke status Submitted, tahap Screening dengan tenggat dari pengaturan jurnal, tercatat di riwayat, dan layar sukses menampilkan `BR-{id}`. Pengiriman ganda tidak membuat transisi atau log kedua.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q9; story 33–39).

**Blocked by:** 03, 04, 05, 06

**Status:** ready-for-agent

- [ ] Ringkasan menampilkan jurnal, seksi, jenis, berkas, metadata, penulis, dan persyaratan yang disetujui; badge "Siap dikirim" hanya bila semua syarat terpenuhi, bila tidak, daftar yang kurang dengan tautan ke langkahnya.
- [ ] Finish memvalidasi ulang di server: persyaratan wajib disetujui, naskah utama ada, judul, abstrak, 3–8 kata kunci, penulis dengan tepat satu korespondensi, jurnal masih aktif, peran Author masih aktif.
- [ ] Dalam satu transaksi dengan penguncian baris: status draft → submitted (lewat `canTransitionTo`), `current_stage=screening`, `stage_entered_at` dan `submitted_at` = sekarang, `due_at` = sekarang + durasi tahap Screening jurnal, dan satu `submission_logs` (`submitted`, dari draft ke submitted).
- [ ] Bila baris tenggat Screening jurnal tidak ada, dipakai durasi bawaan `DeadlineStage::Screening`; bila ada tetapi nonaktif, `due_at` NULL (naskah tidak pernah dianggap terlambat). Konfigurasi tenggat tidak pernah memblokir pengiriman. Tes mencakup ketiga kasus (aktif, nonaktif, tidak ada).
- [ ] Kirim pada naskah yang bukan draft ditolak tanpa mengubah data atau menambah log.
- [ ] Layar sukses: `BR-{id}`, "Apa yang terjadi selanjutnya?", tombol "Ke Naskah Saya". Tidak ada notifikasi (menunggu Fase 9).
- [ ] Setelah terkirim, langkah wizard tidak bisa dibuka untuk diedit.
- [ ] Tes HTTP: kirim lengkap (semua kolom status/tahap/tenggat dan log benar), tiap syarat yang kurang menolak, kirim dua kali, jurnal dinonaktifkan atau peran dicabut di tengah jalan, naskah orang lain → 404/403.

## Comments
