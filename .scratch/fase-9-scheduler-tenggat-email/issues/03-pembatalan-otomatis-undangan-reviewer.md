# 03: Pembatalan otomatis undangan reviewer

**What to build:** Perintah terjadwal membatalkan undangan reviewer berstatus `invited` yang lewat `response_due_at`, memakai jalur pembatalan yang sama dengan pembatalan manual SE, atas nama "Sistem". SE dan reviewer diberi tahu (in-app dan email) dan aksi tercatat di log. Tahap naskah tidak mundur ke `reviewer_response`.

**Blocked by:** 01

**Status:** done

- [x] Hanya undangan `invited` yang lewat `response_due_at` dibatalkan; yang sudah dijawab atau belum jatuh tempo tidak tersentuh
- [x] SE dan reviewer mendapat notifikasi dan email; log mencatat pelaku "Sistem"
- [x] Log tidak terlihat author (daftar putih log Fase 4)
- [x] Menjalankan dua kali idempoten
- [x] Tahap naskah tidak berubah
- [x] Tes Feature Pest hijau; Pint dijalankan

## Comments

- `ReviewInvitationManager::cancelExpired()` (perintah `reviews:cancel-expired-invitations`, tiap jam, tanpa tumpang tindih) membatalkan undangan `invited` yang lewat `response_due_at` pada ronde terbuka di naskah `in_review` jurnal aktif. Tiap undangan diproses dalam transaksi dengan baris terkunci dan dicek ulang sehingga idempoten.
- Log memakai aksi baru `reviewer_invitation_expired` (pelaku NULL, tampil "Sistem"), bukan `reviewer_cancelled`, agar editor bisa membedakannya dari pembatalan manual. Tidak ada di daftar putih author.
- Notifikasi jenis baru `invitation_expired` (in-app dan email) ke reviewer dan Section Editor (EIC bila tanpa SE). Tahap naskah tidak berubah.
