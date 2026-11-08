# 05: Pergantian Section Editor

**What to build:** EIC dan Admin Jurnal dapat mengganti Section Editor naskah yang belum berstatus akhir dengan pengguna aktif berperan Section Editor di jurnal itu (bukan penulis atau co-author naskah). SE lama kehilangan akses dan diberi tahu; SE baru ditugaskan dan diberi notifikasi dan email. Tahap naskah tidak berubah; undangan dan review berjalan tetap atas nama `invited_by` SE lama tetapi ditangani SE baru. Log `editor_reassigned` bersifat internal. Transaksi dengan `lockForUpdate`.

**Blocked by:** 01

**Status:** done

- [x] Hanya EIC dan Admin Jurnal yang dapat mengganti; SE, author, reviewer ditolak
- [x] Kandidat divalidasi (aktif, peran SE di jurnal itu, bukan penulis/co-author); naskah berstatus akhir ditolak
- [x] SE lama kehilangan akses; SE baru mendapat akses dan notifikasi/email
- [x] Review dan undangan berjalan tetap utuh; tahap tidak berubah
- [x] Log tidak terlihat author
- [x] Isolasi antar jurnal terjaga
- [x] Tes Feature Pest hijau; Pint dijalankan

## Comments

- `SectionEditorReassigner` (transaksi + `lockForUpdate`) dan policy `reassignSectionEditor` (EIC aktif atau Admin Jurnal aktif, bukan penulis naskah; naskah punya Section Editor dan masih berjalan). Kandidat = `Section::assignableEditors()` minus editor saat ini dan penulis/co-author.
- UI EIC: baris "Section Editor" dengan tombol Ganti di kartu Ringkasan detail naskah. UI Admin Jurnal: halaman baru **Penugasan Editor** (menu sidebar, `manage/editors`) berisi daftar naskah berjalan beserta Section Editor, tanpa membuka isi naskah (pola sama dengan Naskah Diterima).
- Log `editor_reassigned` (internal, bukan daftar putih author). Notifikasi: `editor_assigned` ke SE baru, `editor_reassigned` ke SE lama (keduanya diemailkan). Review dan undangan yang berjalan tidak diubah; `invited_by` tetap SE lama dan SE baru dapat membatalkannya.
