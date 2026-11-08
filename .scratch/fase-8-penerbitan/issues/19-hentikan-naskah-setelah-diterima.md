# 19: Hentikan naskah setelah diterima

**What to build:** EIC dan Admin Jurnal dapat menghentikan naskah `in_copyediting`, `in_production`, atau `scheduled` dengan alasan wajib. Hasil: `withdrawn`, tugas copyediting ditutup, artikel dikeluarkan dari edisi `draft`/`scheduled`, log dan notifikasi ke author. `published` ditolak. Admin Jurnal tetap tanpa akses isi naskah. `allowedNext()` serta keputusan 14 dan 16 di `docs/Progress.md` diperbarui.

**Blocked by:** 05, 09.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Hanya EIC dan Admin Jurnal jurnal itu yang bisa; SE, Copy Editor, author, dan jurnal lain ditolak.
- [x] Alasan wajib dan tercatat di log; author mendapat notifikasi.
- [x] Efek samping benar: tugas copyediting, keluar dari edisi.
- [x] `published` ditolak.
- [x] Tes lulus.

## Comments

- `SubmissionStatus`: `allowedNext()` kini memuat `Withdrawn` untuk `in_copyediting`, `in_production`, dan `scheduled`. Karena itu penarikan author tidak lagi diturunkan dari `canTransitionTo(Withdrawn)`; dipisah menjadi `canBeWithdrawnByAuthor()` (dipakai `SubmissionPolicy::withdraw`, `SubmissionWithdrawer`, dan `pipeline()`) dan `canBeTerminated()`/`terminable()`. Keputusan 14 dan 16 di `docs/Progress.md` diperbarui; tes unit, policy, dan komposisi edisi yang mengunci aturan lama disesuaikan.
- `SubmissionTerminator::terminate` (satu transaksi, naskah dan tugas copyediting dan baris edisi dikunci): menolak alasan kosong, aktor bukan EIC atau Admin Jurnal jurnal itu (atau penulis naskahnya), artikel `published`, dan status lain di luar tiga status. Efek: status `withdrawn` (`current_stage` dan `due_at` dikosongkan), `Copyediting` yang belum `completed` menjadi `cancelled` (konstanta baru `STATUS_CANCELLED` dan `PHASE_CANCELLED`; kolom VARCHAR, cukup dicatat di `docs/schema.sql` saat tiket penutup), baris `issue_articles` dihapus dan urutan edisi dirapikan (edisi `scheduled` tidak berubah status), log `terminated` (alasan di `description`, meta `issue_id` dan `copyediting_id`), notifikasi `submission_terminated` ke author (dengan alasan), Section Editor, dan Copy Editor yang bertugas, selain pelaku.
- `SubmissionPolicy::terminate`: status terminable dan (EIC jurnal atau Admin Jurnal jurnal), bukan penulis naskah. Admin Sistem tidak termasuk; Admin Jurnal tetap tidak punya akses ke halaman naskah editorial (403, diuji).
- UI EIC: kartu "Hentikan naskah" dan modal alasan di halaman detail naskah (`editorial.submissions.terminate`), tampil hanya bila `canTerminate`. UI Admin Jurnal: halaman baru **Naskah Diterima** (`manage.accepted.index`, menu sidebar) berisi naskah terminable jurnal itu, dengan ID, judul, seksi, status, edisi, dan tombol Hentikan; rute `manage.accepted.terminate`. Asumsi: judul boleh tampil karena naskah sudah melewati review dan akan terbit; isi, penulis, dan berkas tetap tertutup.
- Riwayat author menampilkan "Naskah dihentikan oleh editor" tanpa alasan (alasan hanya lewat notifikasi, sesuai aturan `AUTHOR_OWN_ACTIONS`). Tautan notifikasi `submission_terminated` mengarah ke naskah author atau halaman Section Editor; Copy Editor tidak diberi tautan karena tugasnya sudah tidak terlihat.
- Tampilan baru belum dilihat di browser. Tes: `tests/Feature/Editorial/SubmissionTerminationTest.php` dan perubahan di `tests/Unit/SubmissionStatusTest.php`.
