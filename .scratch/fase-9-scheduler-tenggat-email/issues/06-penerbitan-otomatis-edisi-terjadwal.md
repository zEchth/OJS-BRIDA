# 06: Penerbitan otomatis edisi terjadwal

**What to build:** Perintah terjadwal tiap jam menerbitkan edisi `scheduled` yang tanggal jadwalnya (00.00 WITA) sudah lewat, lewat `IssuePublisher` yang sama dengan tombol manual, pelaku "Sistem". Bila syarat gagal (mis. artikel kehilangan galley), edisi tetap `scheduled`, EIC diberi tahu sekali (in-app dan email), dan tidak dicoba terus tanpa perubahan. Tombol terbit manual tetap ada. Alur Crossref mengikuti penerbitan yang ada.

**Blocked by:** 01

**Status:** done

- [x] Edisi jatuh tempo terbit bersama semua artikelnya; yang belum jatuh tempo, `draft`, atau jurnal terarsip tidak tersentuh
- [x] Syarat gagal membuat edisi tetap `scheduled` dan EIC diberi tahu sekali
- [x] Menjalankan dua kali idempoten
- [x] Log mencatat pelaku "Sistem"; notifikasi author seperti terbit manual
- [x] Tombol manual tetap bekerja untuk `draft` dan `scheduled`
- [x] Tes Feature Pest dengan waktu dibekukan dan `Http::fake()` untuk Crossref hijau; Pint dijalankan

## Comments

- `IssuePublisher::publishDue()` (perintah `issues:publish-due`, tiap jam, tanpa tumpang tindih) memakai `publish()` yang sama dengan tombol manual; `$eic` kini boleh null (= Sistem): pemeriksaan peran EIC dan "naskah tulisan EIC pelaku" dilewati karena tidak ada pelaku (penjadwalnya sudah lolos pemeriksaan itu saat menjadwalkan). Log `published` tercatat tanpa pelaku ("Sistem").
- Migration baru: `issues.auto_publish_error` (alasan terakhir gagal). EIC diberi tahu (in-app + email, jenis baru `issue_publish_failed`) sekali untuk tiap alasan baru; edisi tetap `scheduled` dan dicoba lagi tiap jam sehingga terbit sendiri begitu masalahnya diperbaiki. Halaman edisi menampilkan peringatan "tertunda"; kolom dikosongkan saat edisi dijadwalkan ulang, dibatalkan jadwalnya, atau terbit.
- Jurnal terarsip dilewati.
