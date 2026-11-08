# 17: Pencarian artikel dan penulis

**What to build:** Pencarian portal diperluas ke artikel (judul, abstrak, kata kunci) dan penulis (nama), dengan paginasi dan pembatasan ke satu jurnal atau semua.

**Blocked by:** 14.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Hanya artikel terbit yang muncul.
- [x] Pembatasan jurnal bekerja; paginasi benar.
- [x] Pencarian penulis menampilkan artikel mereka.
- [x] Tes lulus.

## Comments

- `PublicCatalog` diperluas: `searchArticles` (judul, abstrak, kata kunci dari `submissions.keywords` dan `article_metadata.keywords`; filter tahun dari `published_at`), `searchByAuthor`, `matchingAuthors` (nama sama tanpa memperhatikan huruf besar dihitung satu orang, dengan afiliasi dan jumlah artikel terbit), dan `publishedYears` (pilihan filter tahun). Semuanya lewat aturan tampil publik yang sama dengan tiket 14, jadi draf, terjadwal, ditarik, edisi belum terbit, dan jurnal arsip tidak pernah muncul. Karakter `%` dan `_` dianggap teks biasa.
- `PortalController` (`/cari`): `type=artikel|penulis` dengan `q`, `sort=relevan|terbaru`, `jurnal={slug}` (slug tak dikenal atau jurnal tidak aktif berarti semua jurnal), `tahun=YYYY` (artikel saja); 10 hasil per halaman dengan `withQueryString`. "Relevan" untuk artikel menaruh judul yang cocok lebih dulu; untuk penulis menaruh nama yang persis sama lebih dulu. Keduanya kemudian terbaru.
- Tampilan mengikuti mockup (cari artikel, cari penulis): kartu penulis (inisial, nama, afiliasi, jumlah artikel) di atas daftar "Publikasi Terkait Penulis", sort dan filter Jurnal/Tahun terbit memakai `onchange` submit, "Menampilkan 1–10 dari N artikel". `x-article-card` varian default kini punya tombol Unduh PDF dan Kutip (juga dipakai beranda portal).
- Pencarian kata kunci memakai `LIKE`, belum fulltext; cukup untuk jumlah artikel Fase 8 (mesin pencari eksternal di luar cakupan). Pencarian penulis dengan data demo masih kosong karena artikel demo belum punya penulis (tiket 20). Tampilan baru belum dilihat di browser.
- Tes: `tests/Feature/Public/PortalSearchTest.php` (judul/abstrak/kata kunci, hanya artikel terbit, pembatasan jurnal, filter tahun, urutan, paginasi, penulis, pesan kosong, wildcard, tombol unduh tanpa membuka path).
