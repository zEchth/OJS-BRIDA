# 14: Query publik, beranda jurnal, dan arsip edisi

**What to build:** Satu kelas query yang menjamin aturan tampil publik (naskah `published`, edisi `published`, jurnal `active`). Beranda `/j/{slug}` (deskripsi, fokus dan ruang lingkup, edisi dan artikel terbaru, Quick Menu), daftar arsip edisi, dan halaman edisi dengan daftar artikel berurutan.

**Blocked by:** 10.

**Status:** resolved

Spec induk: `.scratch/fase-8-penerbitan/spec.md`.

- [x] Draft, terjadwal, ditarik, jurnal `archived` (di pencarian umum), dan jurnal lain tidak tampil (tes negatif).
- [x] Beranda, arsip, dan halaman edisi memakai `<x-layouts.public>` dan responsif.
- [x] Urutan artikel dan halaman sesuai edisi.
- [x] Tes lulus.

## Comments

- `App\Services\PublicCatalog` adalah satu-satunya pintu query publik: naskah `published` + edisi `published` + jurnal `active` (`articles`, `latestArticles`, `issues`, `latestIssue`, `isVisible`, `issueArticles`, `articleCounts`). Beranda portal (`HomeController`) dialihkan ke kelas ini, jadi artikel dari edisi yang belum terbit tidak lagi tampil di sana.
- Rute: `/j/{slug}/arsip` (`journal.archive`, grid edisi 12 per halaman) dan `/j/{slug}/edisi/{issue}` (`journal.issue`; edisi belum terbit atau milik jurnal lain → 404), keduanya di `JournalArchiveController`.
- Tampilan mengikuti mockup di `d:/1.Kuliah/sem7/Proyek RPL/UI/` (Rilisan terbaru dalam jurnal, Setelah klik satu jurnal unggulan). Beranda jurnal bertab **Tentang Jurnal** / **Rilisan Terbaru** (Current Issue + artikel edisi terbaru + "Lihat Semua Rilisan"), panel Fokus jurnal di hero, dan diagram alur publikasi (empat langkah, teks statis). Komponen baru: `x-journal-banner`, `x-journal-sidebar` (Acreditation, Quick Menu, Template Manuskrip, Tools), `x-issue-cover`, `x-article-card` (varian `in-journal`).
- **Sampul edisi digenerate otomatis** dari nama jurnal (tanpa kolom atau unggahan baru); unggah sampul per edisi menjadi backlog. Diagram alur publikasi sengaja statis.
- Belum ada: tombol "Lihat Semua Artikel" (butuh halaman daftar artikel, tiket 17) dan navbar mockup (Editorial Team, Issue, Announcements) yang tetap memakai navbar lama. Tampilan baru belum dilihat di browser (`docker compose restart node` bila CSS tidak terbentuk).
- Tes: `tests/Feature/Public/JournalArchiveTest.php` (negatif: draf, terjadwal, ditarik, jurnal arsip, jurnal lain; urutan dan halaman; edisi terbaru saja di beranda).
