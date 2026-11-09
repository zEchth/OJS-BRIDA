Status: ready-for-agent

# Spec: Fase 9.3 — Pengingat Akreditasi Berakhir

Dikerjakan sesudah Fase 9.2 (akreditasi SINTA terstruktur) dan memakai infrastruktur Fase 9: perintah terjadwal (`routes/console.php`), notifikasi in-app + email lewat `UserNotification::EMAIL_TYPES`, `NotificationLink`, dan data demo `DemoDataSeeder`.

## Problem Statement

Fase 9.2 menyembunyikan akreditasi yang sudah kedaluwarsa dari publik, tetapi pengelola hanya tahu bila kebetulan membuka Atur Jurnal. Akibatnya peringkat SINTA bisa hilang dari situs publik tanpa ada yang menyadari sampai pengunjung bertanya. Admin Sistem juga tidak punya gambaran jurnal mana yang akreditasinya segera atau sudah berakhir, dan akreditasi hasil migrasi data lama (tanpa SK dan tanggal berakhir) tidak ditandai sebagai perlu dilengkapi.

## Solution

Perintah terjadwal harian memberi tahu **Admin Jurnal** (in-app dan email) saat akreditasi jurnalnya mendekati dan melewati tanggal berakhir, pada ambang yang dikonfigurasi (bawaan 90, 30, dan 7 hari sebelum, serta satu pemberitahuan saat sudah berakhir). Tiap ambang dikirim sekali per masa berlaku. Admin Sistem melihat jurnal yang perlu perhatian lewat penanda dan filter di daftar jurnal, dan Admin Jurnal melihat kartu ringkasan di dasbor Atur Jurnal.

## User Stories

### Pemberitahuan

1. Sebagai Admin Jurnal, saya ingin diberi tahu 90, 30, dan 7 hari sebelum akreditasi jurnal berakhir, supaya sempat mengurus perpanjangan dan memperbarui data.
2. Sebagai Admin Jurnal, saya ingin diberi tahu sekali saat akreditasi sudah berakhir dan disembunyikan dari publik, supaya tahu mengapa peringkat hilang.
3. Sebagai Admin Jurnal, saya ingin pemberitahuan memuat peringkat, tanggal berakhir, dan tautan langsung ke Atur Jurnal, supaya bisa bertindak seketika.
4. Sebagai Admin Jurnal, saya tidak ingin menerima pengingat yang sama berulang, dan ingin hitungan ambang dimulai lagi bila saya memperbarui masa berlaku, supaya pengingat tetap relevan.
5. Sebagai pemilik sistem, saya ingin tidak ada pengingat untuk jurnal yang belum aktif atau diarsipkan, akun nonaktif, jurnal tanpa tanggal berakhir, dan akreditasi yang sudah digantikan catatan lebih baru, supaya tidak ada pemberitahuan sia-sia.
6. Sebagai pemilik sistem, saya ingin ambang hari bisa diatur lewat konfigurasi, supaya kebijakan pengingat bisa disesuaikan tanpa mengubah kode.

### Pemantauan

7. Sebagai Admin Sistem, saya ingin penanda "Segera berakhir", "Berakhir", dan "Perlu dilengkapi" pada kolom akreditasi di daftar jurnal, serta filter untuk ketiganya, supaya saya menindaklanjuti jurnal yang bermasalah.
8. Sebagai Admin Jurnal, saya ingin kartu ringkasan di atas Atur Jurnal yang menandai bila akreditasi segera atau sudah berakhir, dan menaut ke bagian isiannya.
9. Sebagai Admin Sistem, saya ingin akreditasi hasil migrasi lama (tanpa SK dan tanggal berakhir) ditandai "Perlu dilengkapi", supaya data lama dilengkapi bertahap.

## Implementation Decisions

- **Penerima:** hanya Admin Jurnal aktif pada jurnal itu. EIC dan Admin Sistem tidak dibanjiri; Admin Sistem memantau lewat daftar jurnal.
- **Sasaran:** catatan akreditasi **terbaru** per jurnal aktif yang punya `valid_until`. Catatan lama yang sudah digantikan, catatan tanpa tanggal berakhir, dan jurnal tidak aktif dilewati.
- **Ambang:** `config/accreditation.php` dengan `reminder_days` bawaan `[90, 30, 7]` (env `ACCREDITATION_REMINDER_DAYS`, daftar dipisah koma). Satu pemberitahuan tambahan jenis "berakhir" saat `valid_until` sudah lewat. Bila perintah terlewat beberapa hari, hanya ambang terdekat yang belum terkirim dan sudah terlewati yang dikirim (tidak membanjiri).
- **Dedup:** tabel baru `accreditation_reminder_logs` (`journal_accreditation_id`, `user_id`, `threshold` = hari atau `expired`, `valid_until` saat dikirim, `sent_at`) dengan indeks unik pada (accreditation, user, threshold, valid_until). Mengubah `valid_until` membuat ambang dihitung ulang.
- **Notifikasi:** dua jenis baru `accreditation_expiring` dan `accreditation_expired` di `UserNotification::EMAIL_TYPES` (email lewat jalur tiket 01 Fase 9), `user_notifications.journal_id` terisi, tautan lewat `NotificationLink` ke Atur Jurnal bila penerima masih Admin Jurnal jurnal itu. Perintah `accreditation:send-expiry-reminders` harian (pukul 03.00), `withoutOverlapping()`, mengikuti pola `drafts:cleanup`.
- **Daftar jurnal Admin Sistem:** status akreditasi diturunkan dari catatan terbaru: `valid` (sisa lebih dari 90 hari), `expiring` (≤ 90 hari), `expired`, `incomplete` (tanpa SK atau tanpa tanggal berakhir). Penanda di kolom akreditasi dan filter baru `accreditation_status`.
- **Dasbor Atur Jurnal:** satu kartu peringatan di atas pengaturan (komponen `x-alert` yang sudah ada) memakai logika status yang sama, menaut ke isian akreditasi. Tidak menambah kartu statistik.
- **Pemakaian ulang:** logika status ditaruh di model `JournalAccreditation` (menggantikan penghitungan terpisah di form Fase 9.2) agar form, daftar, dan perintah memakai satu sumber.
- **Dokumentasi:** `docs/Progress.md` dan `docs/schema.sql` v3.16.

## Testing Decisions

- **Seam tunggal:** tes fitur Pest dengan waktu dibekukan (`$this->travelTo`) pada perintah dan tingkat HTTP untuk daftar dan form, mengikuti pola tes `drafts:cleanup` dan pengingat tenggat Fase 9.
- Cakupan: tiap ambang terkirim sekali; tidak terkirim ganda saat dijalankan ulang; perubahan `valid_until` menghitung ulang; perintah terlewat beberapa hari hanya mengirim ambang terdekat; akun nonaktif, jurnal tidak aktif, tanpa tanggal berakhir, dan catatan lama dilewati; email antre; tautan notifikasi benar dan hanya untuk Admin Jurnal yang berhak; penanda dan filter daftar Admin Sistem; peringatan di Atur Jurnal.
- **Prior art:** tes `DraftCleaner`, `DeadlineReminderSender`, dan `AccreditationTest` (Fase 9.2).

## Out of Scope

- Pengambilan atau verifikasi otomatis data dari SINTA.
- Pengingat ke EIC atau Admin Sistem lewat email (hanya penanda di daftar).
- Pengingat bagi jurnal yang belum pernah terakreditasi.
- Penyesuaian ambang per jurnal lewat UI (hanya konfigurasi lingkungan).
- Halaman riwayat akreditasi di UI dan lampiran berkas SK.

## Further Notes

Asumsi yang belum dikonfirmasi pengguna (tandai bila ingin diubah):

- Penerima hanya **Admin Jurnal**.
- Ambang **90, 30, 7 hari** ditambah satu pemberitahuan saat berakhir.
- Pengingat dikirim **harian pukul 03.00**.
