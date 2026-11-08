# 09: Data demo dan penutupan Fase 9

**What to build:** `DemoDataSeeder` diperluas dengan tenggat mendekati dan lewat, undangan reviewer kedaluwarsa, dan edisi terjadwal jatuh tempo agar fitur Fase 9 terlihat. `docs/Progress.md` diperbarui (status fase, ringkasan, keputusan desain, backlog yang selesai dicoret, sisa ditunda), `docs/schema.sql` ke versi berikutnya, seluruh suite dijalankan.

**Blocked by:** 02, 03, 04, 05, 06, 07, 08

**Status:** done

- [x] Data demo memperlihatkan pengingat, undangan kedaluwarsa, perpanjangan, dan edisi jatuh tempo
- [x] `docs/Progress.md` dan `docs/schema.sql` diperbarui sesuai
- [x] Seluruh suite Pest hijau; Pint dijalankan

## Comments

- `DemoDataSeeder` menambah: undangan reviewer kedaluwarsa, review diterima yang terlambat, contoh `deadline_extensions` + log pada naskah review berjalan, edisi terjadwal yang sudah jatuh tempo (dengan artikel siap terbit), dan draft idle 80 hari. Tes `DemoDataSeederTest` menjalankan keempat perintah terjadwal terhadap data itu.
- `docs/Progress.md`: Fase 9 selesai, ringkasan, keputusan desain 57–63, backlog yang selesai dicoret, sisa ditunda ditulis, perintah harian ditambah. `docs/schema.sql` v3.12.
