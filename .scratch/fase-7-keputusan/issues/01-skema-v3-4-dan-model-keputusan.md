# 01: Skema v3.4 dan model keputusan

**What to build:** Fondasi data Fase 7. Rekomendasi SE dan keputusan EIC memakai nilai `accept | minor_revision | major_revision | reject` (keputusan screening `send_to_review | desk_reject` tetap). `request_revision` dihapus karena belum ada data. Skema juga menyimpan pilihan EIC tentang review mana yang komentarnya diteruskan ke author. Enum, model, dan relasi (rekomendasi, keputusan, revisi) diselaraskan.

**Blocked by:** None (can start immediately).

**Status:** resolved

- [x] Migration dan `docs/schema.sql` diperbarui ke v3.4 (header riwayat versi ikut diperbarui).
- [x] Nilai `request_revision` hilang dari komentar kolom, enum, dan kode; tes yang merujuknya disesuaikan.
- [x] Penyimpanan pilihan review yang diteruskan ke author tersedia (kolom penanda atau pivot), dengan relasi di model.
- [x] Relasi `EditorRecommendation`, `EditorialDecision`, `SubmissionRevision` ke naskah, ronde, dan berkas tersedia dan teruji.
- [x] Tes skema lulus; seluruh suite tetap hijau; Pint bersih.

## Comments

- Penyimpanan pilihan review yang diteruskan: kolom `reviews.forward_to_author` (boolean, default 0), migration baru `add_forward_to_author_to_reviews_table`. Komentar `request_revision` pada migration lama diganti teks komentar saja (kolom VARCHAR, tanpa perubahan struktur).
- Model baru `EditorRecommendation` dan `SubmissionRevision` (+ factory). Konstanta `EditorialDecision::{STAGE_REVIEW, ACCEPT, MINOR_REVISION, MAJOR_REVISION, REJECT, REVIEW_DECISIONS}`, `EditorRecommendation::RECOMMENDATIONS`, `SubmissionRevision::STATUS_*`. Relasi baru di `Submission` (`recommendations`, `editorialDecisions`, `revisions`), `ReviewRound::recommendations`, `EditorialDecision::{round, revision}`.
- Tes baru di `tests/Feature/Schema/ReviewSchemaTest.php`. Total 761 tes lulus; Pint bersih. Database dev perlu `migrate` untuk kolom baru.
