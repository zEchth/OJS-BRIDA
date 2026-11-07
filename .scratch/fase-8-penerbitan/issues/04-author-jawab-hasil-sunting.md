# 04: Author menjawab hasil sunting

**What to build:** Di detail Naskah Saya muncul blok Copyediting: unduh hasil sunting dan catatan Copy Editor, lalu tombol setuju atau minta perbaikan (catatan wajib untuk perbaikan). Hanya satu putaran; jawaban final. Notifikasi ke Copy Editor dan SE.

**Blocked by:** 03.

**Status:** ready-for-agent

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [ ] Hanya author naskah itu yang bisa menjawab, dan hanya setelah Copy Editor mengirim.
- [ ] Jawaban `changes_requested` mewajibkan catatan.
- [ ] Jawaban final dan tidak bisa diubah; dua tab tidak membuat jawaban ganda.
- [ ] Author tidak melihat berkas copyedit sebelum dikirim ke dia.
- [ ] Notifikasi dan log tercatat; tes lulus.

## Catatan desain (dari tiket 02)

- Blok Copyediting di detail Naskah Saya author berada di bawah progress tracker, menggantikan blok review/keputusan sebagai fokus saat status `in_copyediting`.
