Status: done

# Kembalikan naskah untuk diperbaiki (screening)

## Masalah

Di tahap screening EIC hanya bisa meneruskan atau menolak (final). Bila berkas masih memuat identitas penulis, author tidak bisa mengganti berkas pada naskah yang sudah terkirim.

## Alur

```
Submitted ──Kembalikan──▶ Perlu perbaikan berkas ──Kirim ulang──▶ Submitted (antrean screening lagi)
                                   ├──Tarik (author)──▶ Withdrawn
                                   └──Tolak (EIC)────▶ Desk rejected
```

Boleh dikembalikan lebih dari sekali. Setiap kali tercatat di Riwayat.

## Data

- Status baru `SubmissionStatus::ReturnedForFix` (`returned_for_fix`), label "Perlu perbaikan berkas", warna `warn`.
- Catatan EIC disimpan di `editorial_decisions` (`decision_stage = screening`, `decision = return_for_fix`, `comments_to_author` wajib, `internal_notes` opsional).
- **Tanpa migration**: `submissions.status` dan `editorial_decisions.decision` bertipe string.
- Selama dikembalikan: `current_stage` dan `due_at` NULL (tidak terhitung terlambat, tanpa pengingat). Saat kirim ulang tahap Screening dimulai lagi dengan tenggat baru. `submitted_at` tidak berubah.

## EIC

- Tombol ketiga di kartu "Keputusan screening": **Kembalikan untuk diperbaiki**. Modal: "Apa yang harus diperbaiki" (wajib, terlihat author, maks. 5000), "Catatan internal" (opsional), dialog konfirmasi.
- Halaman Screening: bagian "Menunggu perbaikan author" agar naskah tidak hilang dari pantauan. Naskah yang kembali diberi penanda "Dikirim ulang".
- Detail naskah: catatan pengembalian sebelumnya tampil. Selama menunggu author hanya tombol Tolak yang tersedia.
- Wewenang sama dengan `screen` (EIC aktif, bukan penulis).

## Author

- Detail Naskah Saya: kartu berisi catatan EIC, panduan anonimitas (`author/partials/anonymity-guide`), kolom ganti naskah utama (`<x-file-upload submit>`), tambah dan hapus berkas pendukung, tombol **Kirim ulang**.
- Yang bisa diubah hanya berkas. Metadata, contributor, seksi, dan nomor naskah tetap.
- Naskah utama hanya bisa diganti, tidak dihapus. Berkas lama dihapus saat pengganti tersimpan (sama seperti draft).
- **Kirim ulang** aktif setelah minimal satu perubahan berkas sejak pengembalian.
- Policy baru `fixFiles`: pemilik naskah dan status `returned_for_fix`. Aturan jenis, ukuran, kuota penyimpanan, dan throttle `author-uploads` sama dengan wizard.

## Notifikasi dan riwayat

| Kejadian | Penerima | Email | Log (terlihat author) |
|---|---|---|---|
| Dikembalikan | Author | ya | `returned_for_fix` "Dikembalikan untuk diperbaiki" |
| Berkas diganti, ditambah, dihapus | tidak ada | tidak | `fix_files_changed` "Berkas diperbaiki" |
| Dikirim ulang | EIC (bukan penulis naskah) | ya | `resubmitted` "Naskah dikirim ulang" |

Identitas EIC dan catatan internal tidak pernah dikirim ke author.

## Aturan dan kasus tepi

- Semua perubahan status dalam transaksi dengan baris naskah terkunci; klik ganda atau dua EIC serentak mendapat pesan "sudah diputuskan".
- Author menarik naskah saat EIC mengembalikannya: yang kedua ditolak tanpa mengubah apa pun.
- Penghapusan berkas lama tidak boleh menyisakan baris tanpa berkas di penyimpanan.

## Yang terdampak

`SubmissionStatus` (label, tone, transisi, `canBeWithdrawnByAuthor`), `SubmissionProgress` (masuk tahap "Dikirim" dengan keterangan), `SubmissionPolicy`, `ScreeningDecider` (`returnForFix`; `deskReject` menerima status baru), `ScreeningController` dan halamannya, `editorial/submission-show`, `author/submission-show`, `MySubmissionController`, controller berkas author, `SubmissionNotifier` dan daftar jenis yang dikirim email, `SubmissionLog` (label), filter status, `docs/UI.md`, komentar status di migration dan `docs/schema.sql`. Periksa juga setiap tempat yang menganggap naskah aktif selalu punya `current_stage`.

## Tes

- Transisi sah dan tidak sah; hanya EIC berwenang; author lain ditolak.
- Author hanya bisa mengubah berkas saat status `returned_for_fix`.
- Kirim ulang ditolak tanpa perubahan berkas; setelah berhasil masuk antrean screening dengan tenggat baru.
- Tidak terhitung terlambat dan tidak mendapat pengingat selama menunggu.
- Catatan internal tidak terlihat author; riwayat dan notifikasi benar.
- Reviewer tidak pernah melihat berkas lama.

## Di luar lingkup

Mengubah metadata saat perbaikan, pengembalian setelah tahap screening (sudah ditangani keputusan revisi), deteksi nama otomatis.

## Keputusan yang menunggu

1. Perlu tenggat untuk author? Usulan: tidak.
2. EIC boleh menolak selagi menunggu author? Usulan: boleh, agar naskah yang ditinggalkan bisa ditutup.
3. Cukup berkas saja yang bisa diubah? Usulan: ya.
4. Berkas lama dihapus saat diganti? Usulan: ya, agar berkas beridentitas tidak tersimpan; akibatnya EIC tidak bisa membandingkan.

## Comments

- 2026-12-01: keempat usulan di "Keputusan yang menunggu" disetujui: tanpa tenggat untuk author; EIC boleh menolak selagi menunggu; hanya berkas yang bisa diubah; berkas lama dihapus saat diganti.
- 2026-12-01: diimplementasikan di branch `kembalikan-naskah-screening` (tes `tests/Feature/Editorial/ReturnForFixTest.php`); spec ini tidak perlu dikerjakan lagi.
