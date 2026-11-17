Status: needs-triage

# Spec: Verifikasi email baru saat pengguna mengganti email login

Lanjutan temuan review `docs/review/002-review-35-commit-belum-push.md` #7. Ganti email di Pengaturan > Profil
saat ini langsung berlaku setelah konfirmasi password, tanpa memastikan alamat baru milik pengguna.

## Problem Statement

Pengguna bisa mengganti email login ke alamat apa pun yang belum dipakai. Bila salah ketik (`gmial.com`) atau
alamatnya bukan miliknya, link reset password dan semua notifikasi terkirim ke alamat yang salah, dan akun bisa
tidak terpulihkan. `email_verified_at` juga tidak berubah, jadi akun tetap tampak terverifikasi untuk alamat
yang belum pernah diverifikasi.

## Solution

Email baru tidak langsung berlaku. Setelah pengguna menyimpan email baru (dengan konfirmasi password seperti
sekarang), sistem menyimpannya sebagai **email tertunda** dan mengirim link konfirmasi ke alamat baru. Email
login baru berganti saat link itu dibuka. Sampai saat itu pengguna tetap masuk dan menerima email di alamat lama.

## User Stories

1. Sebagai pengguna, saya ingin email login hanya berganti setelah saya membuka link di email baru, supaya salah
   ketik tidak mengunci akun saya.
2. Sebagai pengguna, saya ingin melihat di halaman Profil bahwa ada email yang menunggu konfirmasi, lengkap dengan
   tombol kirim ulang dan batalkan.
3. Sebagai pengguna, saya ingin alamat lama diberi tahu saat email akun diganti, supaya saya tahu bila ada orang
   lain yang mengganti email saya.
4. Sebagai pengguna, saya ingin link konfirmasi kedaluwarsa, supaya link lama yang bocor tidak bisa dipakai.

## Implementation Decisions (usulan, perlu dikonfirmasi)

- **Kolom baru** `users.pending_email` (nullable). Satu email tertunda per akun; menyimpan email baru lain
  menggantikan yang lama.
- **Link konfirmasi:** `URL::temporarySignedRoute('settings.email.confirm', 60 menit, ['user' => id, 'hash' =>
  sha1(pending_email)])`. Hash membuat link lama tidak berlaku bila email tertunda diganti. Rute di balik `auth`
  (pemilik akun harus login) dan `signed`.
- **Saat dikonfirmasi:** cek lagi `unique` (alamat bisa sudah dipakai akun lain sejak link dikirim), lalu
  `email = pending_email`, `pending_email = null`, `email_verified_at = now()`. Kirim pemberitahuan ke alamat lama.
- **Email:** memakai `NotificationMail` yang sudah ada (antre lewat queue) bila cocok, atau Mailable baru dengan
  pola yang sama.
- **Profil:** baris "Menunggu konfirmasi: alamat@baru" dengan tombol **Kirim ulang** (dibatasi throttle) dan
  **Batalkan**.
- **Admin Sistem** yang mengubah email pengguna di menu Pengguna tidak ikut alur ini (tetap langsung berlaku,
  seperti sekarang).
- Satu migrasi, tanpa dependensi baru.

## Keputusan terbuka

- Masa berlaku link: 60 menit atau 24 jam?
- Apakah pemberitahuan ke alamat lama perlu tautan "bukan saya" untuk membatalkan atau mengunci akun?
- Apakah pendaftaran akun baru juga perlu verifikasi email? Saat ini belum ada, jadi ini di luar spec ini.

## Testing Decisions

- Tes HTTP Feature (Pest), `Mail::fake()`: simpan email baru tidak mengubah `email` dan mengirim link ke alamat
  baru; link valid mengganti email dan mengisi `email_verified_at`; link kedaluwarsa, tanda tangan salah, hash
  lama, dan akun lain ditolak; email yang keburu dipakai akun lain ditolak saat konfirmasi; kirim ulang dan
  batalkan; alamat lama menerima pemberitahuan.

## Out of Scope

- Verifikasi email saat pendaftaran akun baru.
- Perubahan email oleh Admin Sistem.
