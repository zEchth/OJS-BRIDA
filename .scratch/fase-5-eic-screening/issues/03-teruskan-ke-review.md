# 03: Teruskan ke review dan tugaskan Section Editor

**What to build:** Dari detail naskah, EIC memilih Section Editor lalu menekan **Teruskan ke review** dalam satu aksi. Naskah menjadi `in_review` tahap `editor_assignment`, SE tercatat, tenggat terisi, keputusan `send_to_review` tersimpan di `editorial_decisions` dan satu log. Aksi dijalankan oleh service bertransaksi dengan `lockForUpdate` dan memuat penjaga konflik kepentingan serta keputusan ganda.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 16–22, 30–37; keputusan aksi atomik, kandidat SE, konflik kepentingan).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Kandidat SE = terdaftar di seksi naskah **dan** peran SE aktif di jurnal; di luar itu (seksi lain, nonaktif, jurnal lain) ditolak di server.
- [ ] Seksi tanpa kandidat: aksi lolos diblokir dengan pesan "minta Admin Jurnal menambah Section Editor".
- [ ] `status=in_review`, `current_stage=editor_assignment`, `stage_entered_at`, `section_editor_id`, `section_editor_assigned_at`; `due_at` mengikuti aturan tenggat (aktif → now+durasi, tidak ada → bawaan, nonaktif → NULL).
- [ ] Satu `editorial_decisions` (`decision_stage=screening`, `decision=send_to_review`, `editor_id`, `internal_notes` opsional) dan satu `submission_logs`.
- [ ] EIC yang pengirim atau co-author (akun tertaut) tidak boleh; EIC lain boleh; tanpa jalan pintas bagi satu-satunya EIC.
- [ ] Otorisasi sebelum validasi (403 sebelum pesan validasi). Permintaan kedua/EIC kedua: pesan "sudah diputuskan", tanpa perubahan dan tanpa log kedua.
- [ ] Tes HTTP: kandidat valid/invalid, seksi kosong, tiga skenario `due_at`, konflik kepentingan, idempotensi, dua EIC berurutan; Pint bersih.
