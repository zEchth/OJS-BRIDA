# 04: Author menjawab hasil sunting

**What to build:** Di detail Naskah Saya muncul blok Copyediting: unduh hasil sunting dan catatan Copy Editor, lalu tombol setuju atau minta perbaikan (catatan wajib untuk perbaikan). Hanya satu putaran; jawaban final. Notifikasi ke Copy Editor dan SE.

**Blocked by:** 03.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Hanya author naskah itu yang bisa menjawab, dan hanya setelah Copy Editor mengirim.
- [x] Jawaban `changes_requested` mewajibkan catatan.
- [x] Jawaban final dan tidak bisa diubah; dua tab tidak membuat jawaban ganda.
- [x] Author tidak melihat berkas copyedit sebelum dikirim ke dia.
- [x] Notifikasi dan log tercatat; tes lulus.

## Catatan desain (dari tiket 02)

- Blok Copyediting di detail Naskah Saya author berada di bawah progress tracker, menggantikan blok review/keputusan sebagai fokus saat status `in_copyediting`.

## Comments

- Blok "Copyediting" di detail Naskah Saya (partial `author/partials/copyediting`), tepat di bawah progress tracker dan di atas surat keputusan. Muncul hanya setelah Copy Editor mengirim (`Policy::viewCopyedit`); sebelum itu author tidak melihat apa pun, termasuk berkas.
- `Policy::answerCopyedit` (pemilik, `in_copyediting`, sudah dikirim, belum dijawab). `CopyeditAuthorResponder` (transaksi + `lockForUpdate`): jawaban `approved | changes_requested`, catatan wajib untuk perbaikan, final. Notifikasi `copyedit_author_responded` ke Copy Editor dan SE, log `copyedit_author_responded`.
- Unduh hasil sunting lewat `submissions.copyedit-files.download` (scoped binding; hanya tahap `copyedit` yang `visible_to_author`). Jawaban dan catatan author tampil di tab Copyediting sisi editorial.
- Status naskah dan tugas tidak berubah saat dijawab; penutupan oleh SE dan alur perbaikan ada di tiket 05.
- Tes: `tests/Feature/Submissions/CopyeditAuthorResponseTest.php`.
