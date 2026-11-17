# 01: Lisensi jurnal dan persetujuan author

**What to build:** Admin Jurnal menetapkan lisensi artikel di Atur Jurnal; author wajib menyetujuinya di langkah
Persyaratan wizard; lisensi yang disetujui disimpan pada naskah dan dicek ulang saat naskah dikirim.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/lisensi-artikel-jurnal/spec.md`.

- [x] Migration `add_license_url_to_journals_and_submissions` (`journals.license_url`, `submissions.license_url`)
- [x] Pilihan "Lisensi artikel" di Atur Jurnal (form dan panel Kebijakan), divalidasi `JournalSettingsRequest`
- [x] `Journal::licenseName()`
- [x] Panel "Lisensi artikel" di langkah Persyaratan, tombol lanjut nonaktif sampai dicentang; `AgreeRequirementsRequest`
      mewajibkan `agree_license` hanya bila jurnal punya lisensi
- [x] `agreeRequirements` menyimpan lisensi jurnal ke `submissions.license_url`
- [x] Penghalang di `SubmissionSubmitter::blockers()` bila lisensi jurnal berbeda dari yang disetujui
- [x] Penanda "Lisensi: ..." di beranda publik jurnal
- [x] Tes di `tests/Feature/Submissions/ArticleLicenseTest.php`
