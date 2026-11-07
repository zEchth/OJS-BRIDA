# 04: Reviewer menjawab undangan

**What to build:** Reviewer punya menu (Dasbor, Undangan, Review Berjalan, Riwayat), melihat halaman **Undangan** (judul, abstrak, seksi, batas menjawab), lalu menerima atau menolak. Terima mengisi `responded_at` dan `deadline` (= `responded_at` + durasi tahap `review`); tolak wajib beralasan. Story 18–23, 31–32, 39.

Lihat spec: `.scratch/fase-6-review/spec.md`.

**Blocked by:** 03

**Status:** resolved

- [x] Reviewer hanya melihat undangan miliknya; undangan orang lain/jurnal lain 403/404.
- [x] Terima: status `accepted`, `deadline` benar; tolak: alasan wajib, status `declined`; jawaban kedua pada undangan yang sudah dijawab/dibatalkan ditolak (idempotensi).
- [x] Halaman Review Berjalan memuat review berstatus `accepted` dengan sisa waktu dan penanda mendekati tenggat.
- [x] Notifikasi `review_accepted` / `review_declined` ke SE dan satu `submission_logs` per jawaban.
- [x] Tes HTTP: jawab, validasi, idempotensi, otorisasi, isolasi; Pint bersih.

## Comments

- Service `ReviewResponder` (`accept`, `decline`): transaksi, kunci naskah + review, penjaga (milik reviewer, peran Reviewer masih aktif, status `invited`, naskah `in_review`, ronde `open`). Jawaban kedua mendapat `ReviewBlockedException` (pesan lewat error `invitation`).
- Keputusan tahap: penerimaan pertama memindahkan `reviewer_response` → `review` dan `due_at` naskah = `deadline` review pertama itu; penerimaan berikutnya tidak mengubah tahap. Penolakan tidak mengubah tahap.
- Route di grup `role:reviewer`: `journal.review.invitations` (daftar), `.invitations.accept`/`.decline` (POST, `withoutScopedBindings` karena tidak ada naskah di URL; kepemilikan dan jurnal diperiksa manual, hasilnya 404), `journal.review.active`. Menu Reviewer: Undangan dan Review Berjalan aktif; Riwayat menunggu tiket 06.
- View reviewer memilih kolom naskah secara eksplisit (`id, journal_id, section_id, title, abstract`), jadi data author tidak pernah sampai ke view. Alasan menolak min 5 karakter, maks 2000.
- Log baru `reviewer_accepted`, `reviewer_declined`; notifikasi `review_accepted`/`review_declined` ke SE naskah.
- Tes baru: `tests/Feature/Reviewer/InvitationsTest.php` (31). Total lulus; Pint bersih. Tampilan belum dilihat di browser.
