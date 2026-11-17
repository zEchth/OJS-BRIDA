# 02: Status email tertunda di halaman Profil

**What to build:** Halaman Profil menampilkan email yang menunggu konfirmasi, dengan tombol Kirim ulang (dibatasi
throttle) dan Batalkan.

**Blocked by:** 01

**Status:** done

Spec induk: `.scratch/verifikasi-ganti-email/spec.md`.

- [x] Peringatan "Email baru menunggu konfirmasi" dengan alamat baru dan masa berlaku link
- [x] Aksi Kirim ulang (`throttle:3,10`) dan Batalkan (mengosongkan `pending_email`)
- [x] Pesan status setelah menyimpan: "Buka link yang kami kirim ke alamat@baru untuk mengganti email."
- [x] Tes Feature untuk tampilan, kirim ulang, dan batalkan
