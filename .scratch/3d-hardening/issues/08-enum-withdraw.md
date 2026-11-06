# 08: Aturan withdraw di SubmissionStatus + daftar status dari enum

**What to build:** Aturan alur naskah konsisten dengan keputusan berikut. Author boleh menarik naskah di semua status sebelum naskah diterima, termasuk saat menunggu keputusan EIC dan setelah mengirim revisi. Setelah naskah masuk copyediting, author tidak bisa lagi menarik sendiri. Daftar status "berjalan" dan "pipeline" diturunkan dari enum agar tidak pernah tertinggal saat ada status baru.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Enum SubmissionStatus).

**Blocked by:** 01 (Fondasi tes)

**Status:** resolved

- [x] `awaiting_decision` dan `revision_submitted` mengizinkan transisi ke `withdrawn`.
- [x] `in_copyediting`, `in_production`, `scheduled`, dan `published` tidak mengizinkan transisi ke `withdrawn`.
- [x] `active()` dan `pipeline()` dibangun dari case enum. Isinya tetap sama dengan sekarang, dan nilai yang dikembalikan tetap berupa string agar pemanggil yang ada (DashboardData, query) tidak perlu diubah.
- [x] Tes unit: `canTransitionTo(Withdrawn)` bernilai true untuk draft, submitted, in_review, awaiting_decision, revision_required, dan revision_submitted, serta false untuk status setelah diterima dan status akhir.
- [x] Tes unit: `active()` dan `pipeline()` mengembalikan daftar yang diharapkan.

## Comments

- `allowedNext()`: `awaiting_decision` dan `revision_submitted` sekarang bisa ditransisikan ke `Withdrawn`. Aturannya ditulis di docblock.
- `active()`: semua case kecuali `Draft` dan status akhir (`isFinal()`).
- `pipeline()`: case `active()` yang masih bisa ditarik author, yaitu yang belum diterima. Dengan begitu pipeline otomatis mengikuti aturan withdraw.
- Keduanya tetap mengembalikan `list<string>` dengan isi dan urutan yang sama seperti sebelumnya. Pemanggil tidak diubah.
- Pint merapikan perataan `tone()` yang sebelumnya meleset satu kolom.
- Tes: `tests/Unit/SubmissionStatusTest.php` (16). Suite penuh: 124 passed.
