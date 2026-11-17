# 04: Lisensi dan hak cipta di form jurnal Admin Sistem

**What to build:** Admin Sistem dapat menetapkan lisensi artikel dan pemegang hak cipta saat membuat atau mengubah
jurnal, dengan isian dan tampilan yang sama seperti di Atur Jurnal.

**Blocked by:** 01, 03

**Status:** done

Spec induk: `.scratch/lisensi-artikel-jurnal/spec.md`.

- [x] Aturan, pesan, dan nama isian `license_url` dan `copyright_holder` dipindah ke `JournalRequest` (diwarisi
      `JournalSettingsRequest`)
- [x] Komponen `x-journal-license-fields` (isian) dan `x-journal-license-info` (hanya baca), dipakai di Atur Jurnal,
      form jurnal Admin Sistem, dan detail jurnal Admin Sistem
- [x] Jurnal baru dari Admin Sistem bawaannya hak cipta pada penulis
- [x] Tes di `tests/Feature/Submissions/ArticleLicenseTest.php` (tampil, simpan, buat baru, tolak nilai asing)
