# 05: Semua Naskah (daftar baca-saja untuk EIC)

**What to build:** Menu **Semua Naskah** menampilkan seluruh naskah jurnal selain draft, dengan filter status, seksi, pencarian, dan paginasi; tiap baris menaut ke detail editorial. Aksi keputusan hanya muncul bila status mengizinkan.

Lihat spec: `.scratch/fase-5-eic-screening/spec.md` (story 43–46).

**Blocked by:** 02

**Status:** resolved

- [x] Daftar tidak memuat draft; semua status lain dari jurnal di URL saja.
- [x] Filter status/seksi, pencarian judul/ID, paginasi; menu sidebar EIC aktif.
- [x] Detail dari daftar: naskah non-`submitted` tidak menampilkan aksi screening.
- [x] Hanya EIC aktif (403 untuk peran lain); isolasi jurnal.
- [x] Tes HTTP; Pint bersih.

## Comments

- Route `journal.editorial.submissions.index` (`Editorial\SubmissionController@index`, grup `role:eic`); menu sidebar "Semua Naskah" aktif hanya di halaman daftar.
- Daftar: semua status selain draft, urut `updated_at` terbaru, kolom ID/judul/author/seksi/Section Editor/status/tenggat; filter status (`draft` dan nilai tak dikenal diabaikan), seksi, pencarian; paginasi 10.
- Prefactor kecil: pencarian judul/ID dipindah ke `Submission::scopeMatchingSearch` dan dipakai juga oleh antrean Screening.
- Aksi screening di detail hanya muncul bila `submitted` (diuji).
- Tes baru: `tests/Feature/Editorial/AllSubmissionsTest.php` (15). Total 505 tes lulus; Pint bersih. Tampilan belum dilihat di browser.
