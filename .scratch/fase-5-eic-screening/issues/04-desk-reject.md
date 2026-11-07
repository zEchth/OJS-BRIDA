# 04: Desk reject dan keputusan terlihat author

**What to build:** EIC menolak naskah dengan alasan wajib untuk author dan catatan internal opsional, dengan konfirmasi. Naskah menjadi `desk_rejected` (final). Author melihat blok "Keputusan" berisi alasan di detail Naskah Saya; catatan internal dan identitas EIC tidak pernah terlihat.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 23–29, 52; keputusan Desk reject dan alasan untuk author).

**Blocked by:** 03

**Status:** resolved

- [x] Alasan untuk author wajib; catatan internal opsional; konfirmasi sebelum kirim.
- [x] `status=desk_rejected`, `current_stage` dan `due_at` NULL; satu `editorial_decisions` (`desk_reject`) dan satu log; tidak ada pembatalan.
- [x] Memakai service keputusan yang sama dengan tiket 03: aturan konflik kepentingan, `lockForUpdate`, dan idempotensi berlaku (aksi kedua tidak membuat keputusan/log kedua).
- [x] Author melihat alasan di detail Naskah Saya; `internal_notes` dan pelaku tidak muncul; naskah ditolak tidak bisa ditarik.
- [x] Desk reject tetap bisa walau seksi tanpa Section Editor.
- [x] Tes HTTP: validasi alasan, final, tampilan author tanpa kebocoran, konflik kepentingan, idempotensi; Pint bersih.

## Comments

- Route `POST journal.editorial.submissions.desk-reject` (`Editorial\SubmissionController@deskReject`); service `ScreeningDecider::deskReject` memakai penjaga EIC, `lockForUpdate`, dan idempotensi yang sama dengan `sendToReview`. Form tolak (konfirmasi `confirm()`) berdampingan dengan form teruskan di panel "Keputusan screening"; form tolak tetap ada walau seksi tanpa Section Editor.
- Alasan untuk author: wajib, 10–5000 karakter. Catatan internal memakai nama field `reject_notes` agar id tidak bentrok dengan form teruskan.
- Alasan **tidak** disimpan di `submission_logs.description`, hanya di `editorial_decisions.comments_to_author`. Detail Naskah Saya (`MySubmissionController@show`) menampilkan blok "Keputusan editor" khusus naskah `desk_rejected`; `internal_notes` dan pelaku tidak pernah dikirim ke view. Naskah `desk_rejected` tidak bisa ditarik (403).
- Tes baru: `tests/Feature/Editorial/DeskRejectTest.php` (25). Total 490 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
