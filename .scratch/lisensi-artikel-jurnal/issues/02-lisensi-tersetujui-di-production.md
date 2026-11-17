# 02: Lisensi tersetujui dipakai di production

**What to build:** Di tab Produksi, lisensi naskah yang sudah disetujui author tampil sebagai teks dan tidak bisa
diganti SE; server selalu memakai lisensi itu saat metadata artikel disimpan.

**Blocked by:** 01

**Status:** done

Spec induk: `.scratch/lisensi-artikel-jurnal/spec.md`.

- [x] `ProductionManager::saveMetadata` memakai `submissions.license_url` bila terisi, mengabaikan isian
- [x] Panel production menampilkan "Disetujui author saat mengirim naskah" alih-alih dropdown; tampilan hanya baca ikut
      memakai lisensi tersetujui bila metadata belum disimpan
- [x] Naskah tanpa lisensi tersetujui (dikirim sebelum fitur ini, atau jurnal belum menetapkan lisensi) tetap memakai
      dropdown SE
- [x] Data demo: jurnal demo CC BY 4.0, naskah demo terkirim menyetujuinya
- [x] Tes di `tests/Feature/Submissions/ArticleLicenseTest.php`
