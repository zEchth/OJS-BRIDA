# 01: Data akreditasi SINTA terstruktur dan form pengelola

**What to build:** Tabel `journal_accreditations` menggantikan kolom teks `journals.accreditation` (data lama dipindah oleh migration). Admin Jurnal (Atur Jurnal) dan Admin Sistem (form jurnal) mengisi peringkat 1–6, nomor SK, masa berlaku, dan tautan profil SINTA lewat satu komponen form. Peringkat mewajibkan SK dan tanggal berakhir; tautan hanya domain SINTA berskema https. Perubahan peringkat atau SK menambah baris riwayat, selain itu memperbarui catatan terbaru; peringkat kosong menghapus catatan terbaru. Form menampilkan peringatan bila akreditasi sudah berakhir atau berakhir dalam 90 hari. Daftar jurnal Admin Sistem menyaring dan mengekspor peringkat yang sedang berlaku.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Migration membuat tabel, memindahkan "SINTA n" lama, lalu menghapus kolom lama (down memulihkan)
- [x] Atur Jurnal dan form Admin Sistem memakai komponen yang sama; nilai tersimpan dimuat ulang
- [x] Validasi: peringkat 1–6, SK dan tanggal berakhir wajib bersama peringkat, tanggal berakhir tidak sebelum tanggal mulai, tautan hanya SINTA https
- [x] Riwayat: SK dan peringkat sama memperbarui; berubah menambah baris; kosong menghapus catatan terbaru; field tak dikirim tidak menyentuh data
- [x] Peringatan form untuk akreditasi berakhir dan segera berakhir; tidak muncul bila masih lama
- [x] Filter daftar jurnal menurut peringkat yang sedang berlaku; ekspor CSV memuat label berlaku
- [x] Tes fitur Pest hijau; Pint dijalankan

## Comments

Selesai. Model `JournalAccreditation` (`scopeCurrent`, `isExpired`, `isExpiringSoon`), `JournalAccreditationRecorder`, accessor `Journal::accreditation` agar tampilan lama tetap jalan. Migration `create_journal_accreditations_table` belum dijalankan di database dev (`ojs`); jalankan `php artisan migrate`.
