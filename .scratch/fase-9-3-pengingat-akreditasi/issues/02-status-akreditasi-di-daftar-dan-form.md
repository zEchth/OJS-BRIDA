# 02: Status akreditasi di daftar jurnal dan Atur Jurnal

**What to build:** Logika status akreditasi dipusatkan di model `JournalAccreditation` (`valid`, `expiring` ≤ 90 hari, `expired`, `incomplete` bila tanpa SK atau tanpa tanggal berakhir) dan dipakai bersama oleh form, daftar, dan perintah tiket 01. Daftar jurnal Admin Sistem menampilkan penanda status pada kolom akreditasi dan filter baru `accreditation_status` (segera berakhir, berakhir, perlu dilengkapi), termasuk chip filter aktif. Atur Jurnal menampilkan peringatan di atas halaman (bukan hanya di dalam isian akreditasi) bila akreditasi segera berakhir, berakhir, atau perlu dilengkapi, dengan tautan ke isiannya. Akreditasi hasil migrasi lama ditandai "Perlu dilengkapi".

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Status akreditasi dihitung di satu tempat di `JournalAccreditation` dan dipakai form, daftar, serta tiket 01 (peringatan form Fase 9.2 dialihkan ke sini)
- [x] Kolom akreditasi daftar jurnal Admin Sistem menampilkan penanda "Segera berakhir", "Berakhir", dan "Perlu dilengkapi"
- [x] Filter `accreditation_status` bekerja bersama filter lain, tampil sebagai chip, dan ikut ekspor CSV yang sudah difilter
- [x] Atur Jurnal menampilkan peringatan di atas halaman untuk ketiga kondisi dengan tautan ke isian akreditasi; tidak muncul bila akreditasi sehat atau jurnal belum terakreditasi
- [x] Akreditasi hasil migrasi lama (tanpa SK dan tanggal berakhir) ditandai "Perlu dilengkapi"
- [x] Tes Feature Pest hijau; Pint dijalankan

## Comments

Selesai. Status dipusatkan di `JournalAccreditation::status()`; scope `latestPerJournal` dan `withStatus` dipakai filter daftar. Komponen baru `x-accreditation-alert` menggantikan peringatan di dalam `x-accreditation-fields` (jadi tampil di atas halaman). Catatan: ekspor CSV belum menambah kolom status akreditasi; filter `accreditation_status` ikut terbawa ke ekspor karena memakai query yang sama.
