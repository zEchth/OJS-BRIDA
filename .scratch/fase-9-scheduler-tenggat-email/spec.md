Status: ready-for-agent

# Fase 9: Scheduler tenggat, pengingat, perpanjangan, pergantian Section Editor, dan email

Dikerjakan setelah Fase 8.6 (sudah di `main`). Memakai fondasi yang sudah ada: `StageDueDate` dan `DeadlineStage`, `journal_stage_deadlines` (termasuk `reminder_days_before` dan `overdue_reminder_every_days`), tabel `reminder_logs` dan `deadline_extensions` (sudah di skema), tipe notifikasi `deadline_reminder`, `SubmissionNotifier`, `IssuePublisher`, `ReviewInvitationManager`, container `queue` dan `scheduler` di Docker Compose, serta Mailpit (lokal) dan AWS SES (produksi).

## Problem Statement

Tenggat tahap sudah tersimpan dan ditampilkan (label "terlambat"), tetapi tidak ada yang menjalankannya. Reviewer, author, copy editor, dan editor tidak diingatkan sebelum atau sesudah tenggat, undangan reviewer yang tidak dijawab menggantung selamanya, edisi berstatus `scheduled` tidak terbit sendiri pada tanggalnya, dan tenggat tidak bisa diperpanjang. Section Editor yang sudah ditugaskan tidak bisa diganti. Semua notifikasi hanya in-app, sehingga pengguna yang tidak membuka aplikasi tidak tahu ada yang menunggu tindakannya. Draft naskah terbengkalai menumpuk, dan Admin Jurnal tidak diberi tahu saat ada permintaan peran baru.

## Solution

Tambahkan scheduler yang berjalan berkala untuk: mengirim pengingat tenggat (sebelum dan sesudah terlambat) ke pemegang tindakan, membatalkan otomatis undangan reviewer yang lewat batas jawab, menerbitkan edisi `scheduled` yang tanggalnya tiba, dan membersihkan draft terbengkalai. Tambahkan perpanjangan tenggat oleh SE/EIC dengan alasan dan jejak audit, pergantian Section Editor oleh EIC/Admin Jurnal, dan kartu dasbor "Terlambat" untuk semua tahap. Jenis notifikasi penting dikirim juga lewat email (queue Redis), berbahasa Indonesia.

## User Stories

1. Sebagai reviewer, saya ingin diingatkan lewat notifikasi dan email beberapa hari sebelum tenggat review, agar saya tidak lupa mengirim telaah.
2. Sebagai reviewer, saya ingin diingatkan bila undangan belum saya jawab mendekati `response_due_at`, agar saya sempat menerima atau menolak.
3. Sebagai reviewer, saya ingin pengingat terlambat berulang dengan jeda yang diatur jurnal, agar saya tahu tenggat sudah lewat tanpa dibanjiri email.
4. Sebagai reviewer, saya ingin diberi tahu bila tenggat review saya diperpanjang beserta tanggal barunya, agar saya tahu batas waktu terbaru.
5. Sebagai reviewer, saya ingin diberi tahu bila undangan saya dibatalkan otomatis karena lewat batas jawab, agar saya tidak mengira masih diminta menelaah.
6. Sebagai author, saya ingin diingatkan sebelum tenggat revisi, agar revisi dikirim tepat waktu.
7. Sebagai author, saya ingin tetap bisa mengirim revisi setelah tenggat lewat, agar naskah saya tidak ditolak hanya karena terlambat.
8. Sebagai author, saya ingin diberi tahu (in-app dan email) saat keputusan EIC dibuat, saat revisi diminta, dan saat artikel terbit, agar saya tidak perlu memeriksa aplikasi terus-menerus.
9. Sebagai author, saya ingin diberi tahu bila tenggat revisi diperpanjang, agar saya tahu batas barunya.
10. Sebagai copy editor, saya ingin diingatkan sebelum dan sesudah tenggat copyediting, agar pekerjaan sunting selesai tepat waktu.
11. Sebagai copy editor, saya ingin email saat saya ditugaskan pada naskah, agar saya segera tahu.
12. Sebagai Section Editor, saya ingin email saat ditugaskan pada naskah, agar saya segera menanganinya.
13. Sebagai Section Editor, saya ingin diingatkan untuk tahap evaluasi dan production yang mendekati tenggat, agar naskah tidak mandek.
14. Sebagai Section Editor, saya ingin diberi tahu setiap pengingat terlambat milik reviewer atau copy editor di naskah saya, agar saya bisa menindaklanjuti.
15. Sebagai Section Editor, saya ingin memperpanjang tenggat review reviewer dengan tanggal baru dan alasan, agar reviewer yang butuh waktu tambahan tidak harus diganti.
16. Sebagai Section Editor, saya ingin memperpanjang tenggat copyediting dan production, agar tenggat mencerminkan kenyataan.
17. Sebagai Section Editor, saya ingin diberi tahu saat undangan reviewer dibatalkan otomatis, agar saya bisa mengundang pengganti.
18. Sebagai Section Editor, saya ingin diberi tahu saat saya digantikan pada suatu naskah, dan kehilangan akses ke naskah itu, agar tidak ada dua orang menangani naskah yang sama.
19. Sebagai EIC, saya ingin diingatkan untuk tahap screening dan keputusan yang mendekati atau melewati tenggat, agar naskah tidak menumpuk di meja saya.
20. Sebagai EIC, saya ingin memperpanjang tenggat revisi author, agar author yang punya alasan sah mendapat waktu tambahan.
21. Sebagai EIC, saya ingin mengganti Section Editor sebuah naskah yang belum berstatus akhir, agar naskah tetap jalan bila SE berhalangan.
22. Sebagai EIC, saya ingin kartu dasbor "Terlambat" mencakup semua tahap (screening, review, evaluasi, keputusan, revisi, pemeriksaan revisi, copyediting, production), agar saya melihat semua yang tertahan.
23. Sebagai EIC, saya ingin diberi tahu bila penerbitan otomatis sebuah edisi gagal beserta alasannya, agar saya memperbaikinya dan menerbitkan manual.
24. Sebagai EIC, saya ingin edisi `scheduled` terbit sendiri pada tanggalnya, agar penerbitan tepat waktu tanpa saya harus membuka aplikasi.
25. Sebagai EIC, saya ingin tombol terbit manual tetap ada, agar saya bisa menerbitkan lebih awal atau bila otomatis gagal.
26. Sebagai Admin Jurnal, saya ingin mengganti Section Editor sebuah naskah, agar pergantian staf tidak memerlukan EIC.
27. Sebagai Admin Jurnal, saya ingin diberi tahu (in-app dan email) saat ada permintaan peran baru di jurnal saya, agar saya tidak perlu memeriksa angka di dasbor.
28. Sebagai Admin Jurnal, saya ingin mengatur `reminder_days_before` dan `overdue_reminder_every_days` per tahap dan nilai 0 mematikannya, agar kebijakan pengingat sesuai jurnal saya.
29. Sebagai pengguna mana pun, saya ingin setiap pengingat untuk tenggat yang sama tidak terkirim dobel, agar kotak masuk saya tidak spam bila scheduler berjalan berulang.
30. Sebagai pengguna mana pun, saya ingin pengingat dihitung ulang dari tenggat baru setelah diperpanjang, agar saya tidak diingatkan soal tenggat lama.
31. Sebagai pengguna mana pun, saya ingin tidak menerima pengingat untuk naskah yang sudah selesai, ditarik, dihentikan, atau tahapnya sudah berganti, agar pengingat selalu relevan.
32. Sebagai pengguna dengan akun nonaktif, saya tidak menerima email atau pengingat, agar akun yang sudah ditutup tidak dihubungi.
33. Sebagai author, saya ingin draft naskah yang terbengkalai dibersihkan setelah batas waktu tertentu, agar data tidak menumpuk tanpa batas, dan saya diberi peringatan sebelum dihapus.
34. Sebagai Admin Sistem, saya ingin semua pekerjaan terjadwal berjalan idempoten dan aman bila scheduler dijalankan dua kali berdekatan, agar tidak ada efek ganda.
35. Sebagai Admin Sistem, saya ingin email diantrekan di queue dan kegagalan kirim tidak menggagalkan aksi pengguna, agar aplikasi tetap responsif.
36. Sebagai pengembang, saya ingin tabel notifikasi in-app kustom dipakai bersama channel mail tanpa bentrok dengan notifikasi bawaan Laravel, agar kedua channel dapat dipakai bersama.
37. Sebagai pembaca log naskah, saya ingin perpanjangan tenggat, pembatalan otomatis undangan, penerbitan otomatis, dan pergantian SE tercatat dengan pelaku (atau "Sistem"), agar jejak audit lengkap.
38. Sebagai author, saya tidak melihat detail internal (alasan perpanjangan internal, pergantian SE, pembatalan undangan reviewer) di log naskah saya, agar aturan anonimitas dan daftar putih log Fase 4 tetap berlaku.

## Implementation Decisions

**Lingkup (disepakati):** semua item backlog yang menyebut Fase 9 masuk. Di luar lingkup: perkiraan waktu tahap untuk author, preferensi email pengguna, balasan email.

**Email**
- Dikirim lewat queue (Redis), berbahasa Indonesia, dari alamat pengirim konfigurasi. Jenis yang diemailkan: undangan reviewer, keputusan EIC ke author, permintaan revisi, penugasan SE, penugasan copy editor, artikel terbit (ke author), pergantian SE (ke SE baru), permintaan peran baru (ke Admin Jurnal), dan semua pengingat tenggat. Notifikasi informatif lain tetap in-app saja.
- Setiap event penting menghasilkan notifikasi in-app dan email dari satu titik (perluasan `SubmissionNotifier` atau notifier setara), dalam transaksi yang sama untuk bagian in-app; email diantrekan setelah commit.
- Tidak ada pengaturan preferensi; email selalu dikirim ke akun aktif. Kegagalan kirim email tidak menggagalkan aksi pengguna.
- Tabel notifikasi in-app kustom dipertahankan, tidak memakai tabel `notifications` bawaan Laravel; channel mail memakai Notification/Mailable terpisah.

**Pengingat tenggat**
- Perintah terjadwal memindai tenggat aktif per tahap dan mengirim dua jenis pengingat: `before_due` (sejumlah `reminder_days_before` hari sebelum tenggat) dan `overdue` (berulang tiap `overdue_reminder_every_days` hari setelah tenggat). Nilai 0 mematikan jenis itu.
- Dedup lewat `reminder_logs` berkunci naskah, pengguna, tahap, dan snapshot `due_at`; perpanjangan mengubah `due_at` sehingga pengingat dihitung ulang.
- Penerima = pemegang tindakan tahap: reviewer (review dan `response_due_at`), author (revisi), copy editor (copyediting), SE (evaluasi dan production), EIC (screening dan keputusan; production bila tidak ada SE). Setiap pengingat terlambat juga dikirim ke pengelola tahap itu (SE, atau EIC bila tahap milik SE).
- Tidak ada pengingat untuk naskah berstatus akhir (ditarik, dihentikan, ditolak, diterima/terbit), tahap yang sudah berganti, penerima nonaktif, atau jurnal terarsip.
- Tenggat tahap internal yang belum punya pemegang tindakan jelas hanya memicu label terlambat dan kartu dasbor.

**Penegakan tenggat**
- Satu-satunya penegakan otomatis: undangan reviewer berstatus `invited` yang lewat `response_due_at` dibatalkan otomatis lewat jalur pembatalan yang sama dengan pembatalan manual SE, dengan pelaku "Sistem", log, dan notifikasi (in-app dan email) ke SE dan reviewer.
- Tenggat lain (review, revisi, copyediting, production) hanya memicu pengingat dan label "terlambat". Naskah tidak pernah ditolak, dibatalkan, atau dimajukan otomatis. Author tetap boleh mengirim revisi setelah tenggat (keputusan 42).
- Perubahan tahap naskah tidak mundur ke `reviewer_response` setelah pembatalan (sesuai catatan backlog).

**Perpanjangan tenggat**
- SE atau EIC dapat memperpanjang: tenggat review reviewer, tenggat revisi author, serta tenggat copyediting dan production. Tidak ada perpanjangan `response_due_at` undangan.
- Wajib tanggal baru yang lebih lambat dari tenggat saat ini (diakhiri 23.59 WITA hari itu, sejalan dengan tenggat revisi) dan alasan. Dicatat di `deadline_extensions`, log `deadline_extended`, dan pihak terkait diberi tahu (in-app dan email).
- Alasan hanya terlihat staf editorial; author melihat tanggal baru dan notifikasinya saja.
- Otorisasi lewat Policy sebelum validasi; terisolasi per jurnal.

**Pergantian Section Editor**
- EIC dan Admin Jurnal dapat mengganti SE naskah yang belum berstatus akhir, dengan memilih pengguna aktif berperan Section Editor di jurnal itu, bukan penulis atau co-author naskah tersebut.
- SE lama kehilangan akses naskah itu; SE baru ditugaskan, diberi notifikasi in-app dan email, dan SE lama diberi tahu. Tahap naskah tidak berubah. Undangan dan review yang berjalan tetap atas nama undangan SE lama (`invited_by`) tetapi ditangani SE baru. Log `editor_reassigned` (internal, tidak terlihat author).
- Transaksi dengan `lockForUpdate` seperti penugasan awal.

**Penerbitan otomatis edisi**
- Perintah terjadwal berjalan tiap jam, memilih edisi `scheduled` yang tanggal jadwalnya (00.00 WITA) sudah lewat, dan menerbitkannya lewat `IssuePublisher` yang sama dengan tombol manual. Pelaku log: "Sistem".
- Bila syarat gagal (mis. artikel kehilangan galley), edisi tetap `scheduled`, EIC diberi tahu sekali (dedup), dan tidak dicoba berulang tanpa perubahan. Tombol manual tetap tersedia untuk `draft` dan `scheduled`.
- Deposit Crossref tetap mengikuti alur penerbitan yang ada.

**Dasbor**
- Kartu "Terlambat" EIC diperluas ke semua tahap berbatas waktu, mengikuti aturan terlambat `due_at < sekarang` dan daftar yang sama persis dengan hitungan kartu (prinsip dasbor yang sudah ada). SE melihat kartu serupa untuk naskahnya.

**Pembersihan draft**
- Perintah terjadwal harian menghapus draft yang tidak disentuh melebihi batas waktu konfigurasi (nilai awal diputuskan saat implementasi dan dapat diubah lewat konfigurasi), beserta berkas S3-nya, setelah mengirim peringatan ke author (in-app dan email) sejumlah hari sebelumnya. Naskah yang sudah dikirim tidak pernah disentuh.

**Notifikasi permintaan peran**
- Permintaan peran baru (status pending) memberi notifikasi in-app dan email ke Admin Jurnal aktif jurnal itu.

**Skema**
- Sebagian besar sudah ada (`reminder_logs`, `deadline_extensions`, `journal_stage_deadlines` kolom pengingat, tipe notifikasi `deadline_reminder`). Migration baru hanya bila perlu: tipe notifikasi dan aksi log baru (`deadline_extended`, `editor_reassigned`, serta sejenisnya), kolom pelacak penerbitan otomatis gagal, dan kolom pelacak pengingat draft. Skema dan `docs/schema.sql` diperbarui bersama (versi berikutnya); `docs/Progress.md` diperbarui di tiket penutup.

**Penjadwalan**
- Perintah didaftarkan di jadwal Laravel dan dijalankan container `scheduler` yang sudah ada; masing-masing mencegah tumpang tindih. Setiap perintah idempoten.

## Testing Decisions

- **Seam tunggal: tes HTTP Feature (Pest)**, seperti Fase 4–8, ditambah satu pintu masuk setara untuk pekerjaan terjadwal: memanggil perintah Artisan terjadwal dari tes Feature (`$this->artisan(...)`) dengan waktu dibekukan (`travel`/`Carbon::setTestNow`). Itu entry point eksternal yang sama dengan scheduler produksi, bukan kelas internal; tidak ada seam baru. Email diuji dengan `Mail::fake()`/`Notification::fake()` dan `Queue::fake()` di batas yang sama; deposit Crossref tetap `Http::fake()`.
- Tes yang baik di proyek ini: menyatakan hasil yang terlihat pengguna atau tersimpan (status, notifikasi, email terkirim ke siapa, log, halaman), tidak mengunci nama method internal; menyertakan kasus negatif otorisasi dan kebocoran data (mis. author tidak melihat alasan perpanjangan, SE lama kehilangan akses, jurnal lain terisolasi).
- Cakupan:
  - **Pengingat:** terkirim sebelum tenggat sesuai `reminder_days_before`, berulang terlambat sesuai interval, nilai 0 mematikan, tidak dobel saat dijalankan dua kali, dihitung ulang setelah perpanjangan, penerima benar per tahap, tidak terkirim untuk naskah berstatus akhir / tahap berganti / akun nonaktif / jurnal terarsip, pengelola ikut diberi tahu saat terlambat.
  - **Pembatalan otomatis undangan:** hanya `invited` yang lewat `response_due_at`; yang sudah dijawab tidak tersentuh; notifikasi dan log "Sistem"; idempoten.
  - **Perpanjangan:** SE/EIC saja, tanggal harus lebih baru, alasan wajib, catatan `deadline_extensions`, log, notifikasi, otorisasi dan isolasi jurnal, alasan tidak terlihat author.
  - **Pergantian SE:** EIC dan Admin Jurnal saja, kandidat valid (aktif, peran SE, bukan penulis), akses SE lama dicabut, SE baru dapat akses, review berjalan tetap utuh, naskah berstatus akhir ditolak, notifikasi dan email.
  - **Penerbitan otomatis:** edisi jatuh tempo terbit dengan semua artikelnya, belum jatuh tempo tidak, gagal syarat tetap `scheduled` dan EIC diberi tahu sekali, idempoten, tombol manual tetap bekerja.
  - **Email:** jenis yang disepakati terkirim ke penerima benar lewat queue, jenis informatif tidak mengirim email, kegagalan kirim tidak menggagalkan aksi.
  - **Dasbor:** kartu "Terlambat" dan daftarnya konsisten untuk semua tahap.
  - **Pembersihan draft:** peringatan dahulu lalu hapus, naskah terkirim tidak tersentuh, berkas S3 ikut dibersihkan.
  - **Notifikasi permintaan peran:** Admin Jurnal jurnal terkait saja.
  - **Skema:** tes di `tests/Feature/Schema` untuk migration baru.
- Prior art: `tests/Feature/Editorial`, `tests/Feature/Reviewer`, `tests/Feature/Submissions`, `tests/Feature/CopyEditor`, `tests/Feature/Dashboard`, `tests/Feature/Notifications`, `tests/Feature/Schema`, dan tes Crossref (`Http::fake()`). Pakai factory yang ada; cek state khusus sebelum menyusun data manual.
- Uji konkurensi sungguhan tetap backlog; `lockForUpdate` diuji berurutan.
- Jalankan `vendor/bin/pint --dirty --format agent` dan tes terarah per tiket; seluruh suite di tiket penutup.

## Out of Scope

- Perkiraan waktu tahap di progres naskah author.
- Preferensi atau pengaturan email per pengguna, email balasan, rangkuman (digest) email.
- Penegakan otomatis selain pembatalan undangan (tidak ada tolak, batal, atau majukan naskah otomatis).
- Perpanjangan `response_due_at` undangan reviewer.
- Undangan reviewer lewat email untuk akun baru, status "draf undangan", pengembalian rekomendasi ke SE, pembatalan keputusan EIC.
- Retraksi, koreksi artikel terbit, polling hasil akhir Crossref, kebijakan akses `delayed_open_access`/`subscription`.
- Uji konkurensi sungguhan.

## Further Notes

- Zona waktu tenggat dan jadwal tetap WITA (00.00 untuk jadwal edisi, 23.59 untuk tenggat input tanggal).
- Seam tes yang dipilih (HTTP Feature + perintah Artisan terjadwal) belum dikonfirmasi eksplisit oleh pengguna; ubah bila tidak sesuai.
- Pemecahan tiket yang disarankan: (1) fondasi email dan notifier + notifikasi permintaan peran; (2) pengingat tenggat; (3) pembatalan otomatis undangan; (4) perpanjangan tenggat; (5) pergantian SE; (6) penerbitan otomatis edisi; (7) kartu "Terlambat" semua tahap; (8) pembersihan draft; (9) data demo dan penutupan fase (`docs/Progress.md`, `docs/schema.sql`).
