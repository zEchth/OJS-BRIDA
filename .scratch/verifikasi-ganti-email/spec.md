Status: done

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

## Implementation Decisions

- **Kolom baru** `users.pending_email` (nullable). Satu email tertunda per akun; menyimpan email baru lain
  menggantikan yang lama.
- **Link konfirmasi:** `URL::temporarySignedRoute('settings.email.confirm', 60 menit, ['hash' =>
  sha1(pending_email)])`. Rute di balik `auth`, jadi pemilik akun harus login; akun lain yang membuka link
  ditolak karena hash tidak cocok dengan `pending_email`-nya. Hash membuat link lama tidak berlaku bila email
  tertunda diganti atau dibatalkan. Tanda tangan dicek di controller (`hasValidSignature`), bukan middleware
  `signed`, agar link kedaluwarsa menampilkan pesan di Profil, bukan halaman 403.
- **Link dibuat saat email diantrekan** dan disimpan sebagai string di Mailable, bukan dibuat ulang dari model
  saat worker mengirim. Kalau tidak, email ke alamat A bisa membawa link untuk alamat B bila pengguna mengganti
  email tertunda di sela waktu itu.
- **Saat dikonfirmasi:** cek lagi `unique` (alamat bisa sudah dipakai akun lain sejak link dikirim; bila ya,
  penggantian dibatalkan), lalu `email = pending_email`, `pending_email = null`, `email_verified_at = now()`.
  Pemberitahuan ke alamat lama diantrekan setelah transaksi.
- **Email:** dua Mailable Markdown baru, `EmailChangeConfirmationMail` dan `EmailChangedNoticeMail`
  (`ShouldQueue` + `afterCommit`, pola sama dengan `NotificationMail`).
- **Profil:** peringatan "Email baru menunggu konfirmasi" dengan tombol **Kirim ulang link** (`throttle:3,10`)
  dan **Batalkan penggantian**.
- **Ganti huruf besar-kecil saja** (mis. `Lama@Contoh.id`) tetap langsung berlaku tanpa konfirmasi, seperti
  sebelumnya.
- **Admin Sistem** yang mengubah email pengguna di menu Pengguna tidak ikut alur ini (tetap langsung berlaku,
  seperti sekarang).
- Satu migrasi, tanpa dependensi baru.

## Keputusan yang diambil

- Masa berlaku link: **60 menit**.
- Pemberitahuan ke alamat lama **tanpa tautan "bukan saya"**; isinya meminta pemilik menghubungi admin jurnal.
- Verifikasi saat pendaftaran akun baru tetap di luar spec ini.

## Testing Decisions

- Tes HTTP Feature (Pest), `Mail::fake()`: simpan email baru tidak mengubah `email` dan mengirim link ke alamat
  baru; link valid mengganti email dan mengisi `email_verified_at`; link kedaluwarsa, tanda tangan salah, hash
  lama, dan akun lain ditolak; email yang keburu dipakai akun lain ditolak saat konfirmasi; kirim ulang dan
  batalkan; alamat lama menerima pemberitahuan.

## Out of Scope

- Verifikasi email saat pendaftaran akun baru.
- Perubahan email oleh Admin Sistem.
