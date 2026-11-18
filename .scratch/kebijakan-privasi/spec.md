Status: done (kode); teks kebijakan menunggu pemeriksaan BRIDA

# Spec: Kebijakan Privasi dan persetujuan pengguna

Menindaklanjuti evaluasi hukum (`materi/05-evaluasi-hukum.md`, UU No. 27 Tahun 2022 tentang PDP): registrasi belum
menampilkan pemberitahuan privasi atau meminta persetujuan eksplisit, dan portal belum punya Kebijakan Privasi.

## Problem Statement

Aplikasi memproses data pribadi (nama, email, afiliasi, ORCID, naskah, review) dan mengirim sebagian ke Crossref di
luar negeri, tetapi pengguna tidak pernah diberi tahu dan tidak pernah menyetujuinya. Tidak ada bukti kapan seorang
pengguna menyetujui kebijakan, dan tidak ada cara meminta persetujuan ulang bila kebijakan berubah.

## Solution

- Halaman portal baru **Kebijakan Privasi** (`/kebijakan-privasi`), diisi Admin Sistem lewat Halaman Portal dengan
  editor teks kaya yang sama. Migration mengisinya dengan **draf nonaktif** yang harus dilengkapi dan disahkan BRIDA.
- Fitur persetujuan baru **menyala saat halaman itu diaktifkan**. Selama nonaktif, registrasi dan login berjalan
  seperti sebelumnya.
- Saat aktif: form registrasi mewajibkan centang "Saya telah membaca dan menyetujui Kebijakan Privasi" (bertaut ke
  halamannya), dan waktu persetujuan dicatat.
- Pengguna lama (atau yang menyetujui versi sebelumnya) diarahkan ke halaman persetujuan sekali saat membuka area
  login mana pun, lalu kembali ke halaman tujuan. Pilihan lainnya hanya "Tidak setuju, keluar".
- Admin Sistem mengubah teks kapan saja. Perbaikan kecil tidak memicu apa pun; perubahan penting memakai centang
  "Minta semua pengguna menyetujui ulang", yang memperbarui tanggal berlaku.
- Halaman publik menampilkan "Berlaku sejak ..."; footer portal menautkan kebijakan selama aktif.

## User Stories

1. Sebagai calon pengguna, saya ingin membaca Kebijakan Privasi dan menyetujuinya saat mendaftar.
2. Sebagai pengguna lama, saya ingin diberi tahu dan menyetujui kebijakan sekali, tanpa kehilangan halaman tujuan.
3. Sebagai pengguna yang tidak setuju, saya bisa keluar; akun tidak dapat dipakai tanpa persetujuan.
4. Sebagai Admin Sistem, saya ingin mengisi dan mengubah teks kebijakan tanpa bantuan pengembang.
5. Sebagai Admin Sistem, saya ingin memutuskan apakah sebuah perubahan cukup penting untuk meminta persetujuan ulang.
6. Sebagai Admin Sistem, saya ingin melihat tanggal berlaku dan berapa pengguna yang sudah menyetujui versi itu.
7. Sebagai pengunjung, saya ingin menemukan Kebijakan Privasi dari footer portal.

## Implementation Decisions

- **Skema (v3.19):** `site_pages.effective_at` (tanggal berlaku; dipakai hanya oleh Kebijakan Privasi),
  `users.privacy_accepted_at` (bukti persetujuan), dan baris `site_pages` slug `kebijakan-privasi` (draf, nonaktif,
  urutan 4). Migration `add_privacy_policy_consent`.
- **Versi kebijakan = `effective_at`.** Diisi saat halaman pertama kali diaktifkan, diperbarui saat Admin Sistem
  mencentang `require_reacceptance` (`Admin\SitePageController@update`). Pengguna perlu menyetujui bila
  `privacy_accepted_at` kosong atau lebih awal dari `effective_at` (`User::needsPrivacyConsent()`).
  `SitePage::activePrivacyPolicy()` = aktif dan punya `effective_at`.
- **Penegakan:** middleware `privacy` (`EnsurePrivacyConsent`) dipasang setelah `active` di semua grup rute login.
  GET menyimpan URL tujuan (`intended`); permintaan JSON mendapat 403. Rute `privacy.consent` dan `logout` sengaja di
  luar middleware itu.
- **Registrasi:** `privacy` wajib `accepted` hanya bila kebijakan aktif; `privacy_accepted_at` diisi saat itu.
- **Publik:** `site.privacy` memakai `Site\SitePageController@show` yang sama; draf nonaktif tidak pernah tampil.
- **Teks draf** mengacu UU PDP: pengendali dan kontak Pejabat PDP, data yang dikumpulkan, tujuan dan dasar, penerima
  (termasuk Crossref di AS dan penyedia awan/email), masa simpan, hak subjek data, keamanan dan pemberitahuan insiden
  3 × 24 jam, serta perubahan kebijakan. Bagian dalam [kurung siku] wajib dilengkapi BRIDA.

## Testing Decisions

- Tes fitur Pest: `tests/Feature/Auth/PrivacyConsentTest.php`; `SitePageTest` disesuaikan (empat halaman portal).
- Cakupan: draf nonaktif dari migration; tanpa kebijakan aktif tidak ada perubahan perilaku; draf tidak bocor ke
  publik atau footer; registrasi menampilkan, mewajibkan, dan mencatat persetujuan; pengguna lama dialihkan lalu
  kembali ke tujuan; tolak tanpa centang; tetap bisa keluar; JSON 403; pemberlakuan pertama; perbaikan kecil tidak
  mengubah tanggal; persetujuan ulang; detail admin menampilkan tanggal dan jumlah persetujuan.

## Out of Scope

- Syarat Penggunaan (bisa ditambahkan dengan pola yang sama).
- Riwayat versi teks kebijakan dan riwayat persetujuan per pengguna (hanya persetujuan terakhir yang disimpan).
- Fitur hapus atau anonimisasi akun atas permintaan, dan unduh data pribadi.
- Persetujuan co-author yang tidak punya akun (dicakup checklist persyaratan jurnal).
- Banner cookie (aplikasi hanya memakai cookie sesi yang diperlukan).
