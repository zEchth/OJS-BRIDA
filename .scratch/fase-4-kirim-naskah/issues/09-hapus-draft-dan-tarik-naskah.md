# 09: Hapus draft dan tarik naskah

**What to build:** Author menghapus draft beserta semua berkasnya, dan menarik naskah yang sudah dikirim selama statusnya mengizinkan, dengan konfirmasi dan alasan opsional. Penarikan tercatat di riwayat. Status final dan naskah yang sudah diterima tidak punya aksi.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q10; story 48–52).

**Blocked by:** 07, 08

**Status:** resolved

- [x] Hapus hanya untuk `draft`: baris, penulis, berkas (cascade), dan objek S3 terhapus; naskah terkirim tidak bisa dihapus.
- [x] Tarik tersedia bila `SubmissionStatus::allowedNext()` mengizinkan `Withdrawn` (Submitted, InReview, AwaitingDecision, RevisionRequired, RevisionSubmitted); status lain, termasuk InCopyediting dan seterusnya, ditolak.
- [x] Penarikan: konfirmasi, alasan opsional, `status=withdrawn`, `current_stage` dan `due_at` dikosongkan, satu `submission_logs` (`withdrawn`) berisi alasan.
- [x] Tombol Tarik dan Hapus hanya muncul bila diizinkan oleh status.
- [x] Tes withdraw yang dijanjikan di spec 3D dipindah/ditambahkan di seam HTTP ini; tes unit `SubmissionStatus` tetap sebagai pengaman aturan transisi.
- [x] Tes HTTP: hapus draft menghapus objek S3, hapus terkirim ditolak, tarik pada tiap status yang diizinkan dan ditolak, log dan alasan, pemilik vs orang lain, penarikan ganda tidak membuat log kedua.

## Comments

- Route: `DELETE /submissions/{submission}` (`submissions.destroy`) dan `POST /submissions/{submission}/withdraw` (`submissions.withdraw`), keduanya di `MySubmissionController`. Tombol di halaman detail memakai `@can('delete'|'withdraw')`, jadi hanya muncul bila Policy mengizinkan (diuji per status).
- Hapus draft: `Gate::authorize('delete')` (pemilik + draft). Baris dihapus lebih dulu (penulis, berkas, log ikut lewat cascade), objek S3 dihapus sesudahnya; berkas naskah lain tidak tersentuh (diuji). Naskah terkirim/ditarik/terbit → 403, berkasnya utuh.
- Tarik naskah: `App\Services\SubmissionWithdrawer` (transaksi + `lockForUpdate`, cek ulang `canTransitionTo(Withdrawn)` dan bukan draft). Mengosongkan `current_stage` dan `due_at`; `stage_entered_at` dibiarkan. Satu log `withdrawn` (pelaku, dari/ke status, alasan opsional ≤ 1000 karakter di `description`). Berkas tidak dihapus.
- Otorisasi dijalankan sebelum validasi (pengguna tak berhak dengan data tak valid tetap 403). Penarikan kedua oleh pemilik pada naskah yang sudah ditarik diarahkan ke detail tanpa mengubah apa pun (satu log).
- Tes withdraw yang dijanjikan di spec 3D kini juga ada di seam HTTP (`DeleteAndWithdrawTest`); tes unit `SubmissionStatus` dan `SubmissionPolicyTest` tetap sebagai pengaman aturan transisi.
- 400 tes lulus (+31); Pint bersih. Tombol/Alpine di detail belum dilihat di browser.
