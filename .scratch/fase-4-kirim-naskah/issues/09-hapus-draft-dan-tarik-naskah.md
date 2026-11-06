# 09: Hapus draft dan tarik naskah

**What to build:** Author menghapus draft beserta semua berkasnya, dan menarik naskah yang sudah dikirim selama statusnya mengizinkan, dengan konfirmasi dan alasan opsional. Penarikan tercatat di riwayat. Status final dan naskah yang sudah diterima tidak punya aksi.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q10; story 48–52).

**Blocked by:** 07, 08

**Status:** ready-for-agent

- [ ] Hapus hanya untuk `draft`: baris, penulis, berkas (cascade), dan objek S3 terhapus; naskah terkirim tidak bisa dihapus.
- [ ] Tarik tersedia bila `SubmissionStatus::allowedNext()` mengizinkan `Withdrawn` (Submitted, InReview, AwaitingDecision, RevisionRequired, RevisionSubmitted); status lain, termasuk InCopyediting dan seterusnya, ditolak.
- [ ] Penarikan: konfirmasi, alasan opsional, `status=withdrawn`, `current_stage` dan `due_at` dikosongkan, satu `submission_logs` (`withdrawn`) berisi alasan.
- [ ] Tombol Tarik dan Hapus hanya muncul bila diizinkan oleh status.
- [ ] Tes withdraw yang dijanjikan di spec 3D dipindah/ditambahkan di seam HTTP ini; tes unit `SubmissionStatus` tetap sebagai pengaman aturan transisi.
- [ ] Tes HTTP: hapus draft menghapus objek S3, hapus terkirim ditolak, tarik pada tiap status yang diizinkan dan ditolak, log dan alasan, pemilik vs orang lain, penarikan ganda tidak membuat log kedua.

## Comments
