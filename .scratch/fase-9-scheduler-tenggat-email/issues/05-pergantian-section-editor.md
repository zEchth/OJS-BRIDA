# 05: Pergantian Section Editor

**What to build:** EIC dan Admin Jurnal dapat mengganti Section Editor naskah yang belum berstatus akhir dengan pengguna aktif berperan Section Editor di jurnal itu (bukan penulis atau co-author naskah). SE lama kehilangan akses dan diberi tahu; SE baru ditugaskan dan diberi notifikasi dan email. Tahap naskah tidak berubah; undangan dan review berjalan tetap atas nama `invited_by` SE lama tetapi ditangani SE baru. Log `editor_reassigned` bersifat internal. Transaksi dengan `lockForUpdate`.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Hanya EIC dan Admin Jurnal yang dapat mengganti; SE, author, reviewer ditolak
- [ ] Kandidat divalidasi (aktif, peran SE di jurnal itu, bukan penulis/co-author); naskah berstatus akhir ditolak
- [ ] SE lama kehilangan akses; SE baru mendapat akses dan notifikasi/email
- [ ] Review dan undangan berjalan tetap utuh; tahap tidak berubah
- [ ] Log tidak terlihat author
- [ ] Isolasi antar jurnal terjaga
- [ ] Tes Feature Pest hijau; Pint dijalankan
