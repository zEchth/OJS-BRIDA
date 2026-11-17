# 02: Status email tertunda di halaman Profil

**What to build:** Halaman Profil menampilkan email yang menunggu konfirmasi, dengan tombol Kirim ulang (dibatasi
throttle) dan Batalkan.

**Blocked by:** 01

**Status:** needs-triage

Spec induk: `.scratch/verifikasi-ganti-email/spec.md`.

- [ ] Baris "Menunggu konfirmasi: alamat@baru" di detail profil
- [ ] Aksi Kirim ulang (throttle) dan Batalkan (mengosongkan `pending_email`)
- [ ] Pesan status setelah menyimpan: "Link konfirmasi dikirim ke alamat@baru"
- [ ] Tes Feature untuk tampilan, kirim ulang, dan batalkan
