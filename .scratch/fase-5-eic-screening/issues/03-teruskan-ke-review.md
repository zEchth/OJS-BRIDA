# 03: Teruskan ke review dan tugaskan Section Editor

**What to build:** Dari detail naskah, EIC memilih Section Editor lalu menekan **Teruskan ke review** dalam satu aksi. Naskah menjadi `in_review` tahap `editor_assignment`, SE tercatat, tenggat terisi, keputusan `send_to_review` tersimpan di `editorial_decisions` dan satu log. Aksi dijalankan oleh service bertransaksi dengan `lockForUpdate` dan memuat penjaga konflik kepentingan serta keputusan ganda.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 16–22, 30–37; keputusan aksi atomik, kandidat SE, konflik kepentingan).

**Blocked by:** 02

**Status:** resolved

- [x] Kandidat SE = terdaftar di seksi naskah **dan** peran SE aktif di jurnal; di luar itu (seksi lain, nonaktif, jurnal lain) ditolak di server.
- [x] Seksi tanpa kandidat: aksi lolos diblokir dengan pesan "minta Admin Jurnal menambah Section Editor".
- [x] `status=in_review`, `current_stage=editor_assignment`, `stage_entered_at`, `section_editor_id`, `section_editor_assigned_at`; `due_at` mengikuti aturan tenggat (aktif → now+durasi, tidak ada → bawaan, nonaktif → NULL).
- [x] Satu `editorial_decisions` (`decision_stage=screening`, `decision=send_to_review`, `editor_id`, `internal_notes` opsional) dan satu `submission_logs`.
- [x] EIC yang pengirim atau co-author (akun tertaut) tidak boleh; EIC lain boleh; tanpa jalan pintas bagi satu-satunya EIC.
- [x] Otorisasi sebelum validasi (403 sebelum pesan validasi). Permintaan kedua/EIC kedua: pesan "sudah diputuskan", tanpa perubahan dan tanpa log kedua.
- [x] Tes HTTP: kandidat valid/invalid, seksi kosong, tiga skenario `due_at`, konflik kepentingan, idempotensi, dua EIC berurutan; Pint bersih.

## Comments

- Route `POST journal.editorial.submissions.send-to-review`, aksi di `Editorial\SubmissionController@sendToReview`; form di halaman detail (hanya bila `submitted`, Policy `screen` mengizinkan, dan ada kandidat SE).
- `App\Services\ScreeningDecider::sendToReview` (transaksi + `lockForUpdate`; cek ulang status, peran EIC, konflik kepentingan, kandidat SE). Mengembalikan `false` bila sudah diputuskan → pesan "sudah diputuskan oleh EIC lain". Penolakan lain lewat `ScreeningBlockedException` (pesan aman tampil). Tiket 04 menambah `deskReject` di service yang sama.
- Prefactor: perhitungan tenggat tahap dipindah ke `App\Services\StageDueDate::for()` dan dipakai juga oleh `SubmissionSubmitter` (perilaku sama, tes Fase 4 tetap lulus).
- `Section::assignableEditors()` = terdaftar di seksi + akun aktif + peran SE aktif di jurnal seksi. `Submission::isWrittenBy()` = pengirim atau co-author dengan akun tertaut.
- `SubmissionPolicy::screen` = `viewAsEditor` dan bukan penulis; status sengaja tidak dicek di Policy (EIC kedua mendapat pesan, bukan 403).
- Log baru `sent_to_review` ("Diteruskan ke review") masuk daftar putih author; `meta` berisi `section_editor_id` dan tidak tampil ke author. Model `EditorialDecision` + factory baru.
- Tes baru: `tests/Feature/Editorial/SendToReviewTest.php` (28). Total 465 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
