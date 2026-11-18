# 01: Kebijakan Privasi dan persetujuan pengguna

**What to build:** Halaman portal Kebijakan Privasi (draf nonaktif), centang persetujuan wajib di registrasi,
persetujuan sekali untuk pengguna lama, dan persetujuan ulang saat kebijakan diubah secara penting.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/kebijakan-privasi/spec.md`.

- [x] Migration `add_privacy_policy_consent` (`site_pages.effective_at`, `users.privacy_accepted_at`, baris draf)
- [x] `SitePage::PRIVACY`, `activePrivacyPolicy()`, `isPrivacyPolicy()`; `User::needsPrivacyConsent()`
- [x] Middleware `privacy` di semua grup rute login; `PrivacyConsentController` dan view `auth/privacy-consent`
- [x] Centang persetujuan di `RegisterController` dan view registrasi
- [x] Admin Sistem: pemberlakuan saat aktif pertama, centang persetujuan ulang, tanggal berlaku dan jumlah persetujuan
- [x] Publik: rute `site.privacy`, "Berlaku sejak", tautan footer selama aktif
- [x] Tes di `tests/Feature/Auth/PrivacyConsentTest.php`

## Comments

Sisa pekerjaan non-kode: BRIDA melengkapi teks dalam [kurung siku], memeriksa seluruh draf, lalu Admin Sistem
mengaktifkan halaman Kebijakan Privasi.
