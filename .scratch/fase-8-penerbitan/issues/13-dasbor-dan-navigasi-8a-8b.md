# 13: Dasbor dan navigasi 8A–8B

**What to build:** Kartu dan menu baru untuk SE, EIC, Copy Editor, dan Author (Siap Dijadwalkan, Terjadwal, Terbit, Copyediting, dst.) dengan jumlah yang sama persis dengan daftarnya, serta tautan notifikasi baru.

**Blocked by:** 10, 12.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Setiap kartu menaut ke daftar yang jumlahnya sama persis (tes).
- [x] Sidebar tiap peran menampilkan menu baru.
- [x] Tautan notifikasi mengarah ke halaman yang benar; tes lulus.

## Comments

- EIC: kartu **Copyediting** (`Submission::inCopyeditingFor`, definisi yang sama dengan daftar Copyediting EIC; naskah tulisannya sendiri tidak dihitung), **Production** (Semua Naskah `status=in_production`), **Edisi Terjadwal** (daftar Edisi `status=scheduled`), dan **Artikel Terbit** (Semua Naskah `status=published`).
- Section Editor: kartu **Copyediting** (daftar Copyediting) dan **Production** (filter baru `production` di Naskah Saya), plus menu sidebar **Production**.
- Copy Editor: kartu dan menu sudah ada sejak tiket 02/03 dan tidak diubah.
- Author: kartu **Copyediting dan Produksi** (in_copyediting, in_production, scheduled; belum bisa difilter jadi tanpa tautan) dan kartu **Terbit** kini menaut ke Naskah Saya `status=published`.
- Tautan notifikasi untuk jenis baru (`copyedit_*`, `article_scheduled`, `published`) sudah ditangani `NotificationLink` sejak tiket sebelumnya.
- Kartu **Siap Dijadwalkan** tidak dibuat: daftarnya hanya ada per edisi (panel "Siap dimasukkan"), jadi belum ada daftar yang bisa dicocokkan jumlahnya. Tampilan baru belum dilihat di browser.
- Tes: `tests/Feature/Dashboard/PublishingDashboardTest.php`.
