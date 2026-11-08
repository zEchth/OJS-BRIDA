# Spec: Fase 8.5 — Halaman Jurnal Dinamis (Editorial Team, Announcements, About, Alur Publikasi, Editor Teks)

Status: ready-for-agent

Dikerjakan setelah Fase 8 (sudah di `main`) dan sebelum Fase 9. Memakai pola yang sudah ada: scoped bindings `j/{journal:slug}`, controller di area `manage` dengan otorisasi sebelum validasi, `JournalProvisioner` untuk data awal jurnal, tampilan mengikuti `docs/UI.md`, unggah berkas ke disk jurnal lewat controller + Policy.

## Problem Statement

Navbar halaman publik jurnal sekarang memuat menu **Home, Editorial Team, Issue, Announcements, About**, tetapi tiga menu terakhir belum punya halaman (`#`). Admin Jurnal juga belum bisa mengisinya sendiri. Selain itu:

- Konten halaman jurnal ditulis di `textarea` Markdown tanpa tombol format (bold, miring, judul, daftar, tautan, gambar), sehingga sulit dipakai non-teknis dan hasilnya kurang menarik.
- Diagram alur publikasi di beranda jurnal berupa empat langkah statis yang tertulis di kode, sama untuk semua jurnal dan tidak bisa diubah.

## Solution

Admin Jurnal mengisi semua halaman publik jurnalnya sendiri lewat area manage:

- **Editor teks kaya (WYSIWYG)** dipakai di semua isian konten panjang: halaman jurnal, pengantar Editorial Team, dan isi pengumuman. Hasilnya HTML yang dibersihkan di server.
- **Editorial Team** berupa daftar anggota terstruktur (nama, peran, afiliasi, foto, ORCID, email opsional, urutan) yang tampil per peran dalam kartu rapi, dengan pengantar teks kaya di atasnya.
- **Announcements** berupa pengumuman dengan judul, isi, gambar sampul opsional, tanggal terbit, tanggal kedaluwarsa opsional, status draf/terbit, dan sematan (*pinned*), tampil sebagai daftar berpaginasi dan halaman detail.
- **About** menjadi halaman standar baru di sistem halaman jurnal yang sudah ada.
- **Alur publikasi** menjadi daftar langkah yang bisa diatur admin (judul, deskripsi singkat, ikon, warna, urutan; 1–8 langkah) dan tampil sebagai timeline animatif yang responsif.

Menu navbar jurnal Editorial Team, Announcements, dan About mengarah ke halaman-halaman ini.

## User Stories

### Editor teks kaya

1. Sebagai Admin Jurnal, saya ingin editor dengan tombol **B** (tebal), *miring*, garis bawah, dan coretan, supaya saya memformat teks tanpa menulis kode.
2. Sebagai Admin Jurnal, saya ingin memilih tingkat judul (H2, H3, H4) dan paragraf biasa, supaya struktur halaman rapi.
3. Sebagai Admin Jurnal, saya ingin daftar berpoin dan bernomor, kutipan, dan garis pemisah, supaya isi mudah dibaca.
4. Sebagai Admin Jurnal, saya ingin membuat dan menghapus tautan (URL atau email), supaya pembaca bisa menuju sumber lain.
5. Sebagai Admin Jurnal, saya ingin mengatur rata teks (kiri, tengah, kanan), supaya tampilan sesuai kebutuhan.
6. Sebagai Admin Jurnal, saya ingin menyisipkan tabel sederhana, supaya data seperti biaya atau jadwal bisa ditampilkan.
7. Sebagai Admin Jurnal, saya ingin menyisipkan gambar dengan mengunggah berkas JPG, PNG, atau WEBP maksimal 5 MB, supaya halaman lebih menarik.
8. Sebagai Admin Jurnal, saya ingin undo dan redo di editor, supaya salah ketik mudah dibatalkan.
9. Sebagai Admin Jurnal, saya ingin menempel (paste) teks dari Word atau web tanpa merusak tampilan halaman, supaya penyalinan tidak menyisakan gaya liar.
10. Sebagai Admin Jurnal, saya ingin editor berfungsi baik di layar HP dan toolbar tidak keluar layar, supaya saya bisa menyunting dari mana saja.
11. Sebagai pembaca, saya ingin konten tampil dengan tipografi seragam (judul, daftar, tabel, kutipan, gambar responsif), supaya semua halaman jurnal terlihat profesional.
12. Sebagai pemilik sistem, saya ingin HTML dibersihkan di server (hanya tag dan atribut aman, tanpa script dan event handler), supaya tidak ada celah XSS dari isian admin.
13. Sebagai Admin Jurnal, saya ingin halaman jurnal lama (Markdown) tetap utuh dan terbuka di editor baru, supaya konten sebelumnya tidak hilang.

### Editorial Team

14. Sebagai Admin Jurnal, saya ingin menambah anggota tim editorial dengan nama, peran, afiliasi, ORCID, email opsional, dan foto opsional, supaya tim jurnal terdaftar lengkap.
15. Sebagai Admin Jurnal, saya ingin memilih peran dari daftar yang bisa saya perluas (Editor in Chief, Managing Editor, Section Editor, Editorial Board, Reviewer, Copy Editor), supaya pengelompokan sesuai jurnal saya.
16. Sebagai Admin Jurnal, saya ingin mengatur urutan peran dan urutan anggota di dalam peran, supaya Editor in Chief tampil paling atas.
17. Sebagai Admin Jurnal, saya ingin mengubah dan menghapus anggota, supaya data selalu mutakhir.
18. Sebagai Admin Jurnal, saya ingin mengunggah foto anggota (JPG, PNG, WEBP, maksimal 5 MB) dan memakai avatar inisial bila tidak ada foto, supaya kartu tidak pernah kosong.
19. Sebagai Admin Jurnal, saya ingin menulis pengantar (editor teks kaya) di atas daftar anggota, supaya bisa menyampaikan profil dewan redaksi.
20. Sebagai Admin Jurnal, saya ingin menyembunyikan email anggota dari publik secara bawaan, supaya privasi terjaga kecuali saya memilih menampilkannya.
21. Sebagai pembaca, saya ingin halaman Editorial Team yang mengelompokkan anggota per peran dalam kartu dengan foto, nama, afiliasi, dan tautan ORCID, supaya saya mengenal redaksi.
22. Sebagai pembaca, saya ingin tautan ORCID membuka profil di tab baru, supaya saya bisa menelusuri rekam jejak editor.
23. Sebagai pembaca, saya ingin halaman tetap rapi di HP (kartu menumpuk satu kolom), supaya nyaman dibaca.
24. Sebagai pembaca, saya ingin melihat pesan "Tim editorial belum diisi" yang ramah bila daftar masih kosong, supaya tidak mengira halaman rusak.

### Announcements

25. Sebagai Admin Jurnal, saya ingin membuat pengumuman dengan judul dan isi teks kaya, supaya informasi call for papers atau jadwal terbit tersampaikan.
26. Sebagai Admin Jurnal, saya ingin menyimpannya sebagai draf lalu menerbitkannya, supaya saya bisa menyiapkan tanpa langsung tampil.
27. Sebagai Admin Jurnal, saya ingin menentukan tanggal terbit (termasuk terjadwal di masa depan), supaya pengumuman muncul sesuai waktu.
28. Sebagai Admin Jurnal, saya ingin menentukan tanggal kedaluwarsa opsional, supaya pengumuman usang tidak tampil lagi di daftar aktif.
29. Sebagai Admin Jurnal, saya ingin menyematkan pengumuman penting di paling atas, supaya tidak tertimbun.
30. Sebagai Admin Jurnal, saya ingin menambah gambar sampul opsional pada pengumuman, supaya daftar lebih menarik.
31. Sebagai Admin Jurnal, saya ingin mengubah dan menghapus pengumuman, supaya isi tetap benar.
32. Sebagai Admin Jurnal, saya ingin melihat daftar semua pengumuman beserta statusnya (draf, terjadwal, terbit, kedaluwarsa), supaya saya mengelolanya mudah.
33. Sebagai pembaca, saya ingin daftar pengumuman terbaru dulu dengan paginasi, judul, tanggal, dan cuplikan, supaya saya menemukan yang relevan.
34. Sebagai pembaca, saya ingin membuka halaman detail pengumuman dengan alamat tetap yang bisa dibagikan, supaya bisa dikirim ke orang lain.
35. Sebagai pembaca, saya tidak boleh melihat draf, pengumuman terjadwal yang belum tiba waktunya, atau yang sudah kedaluwarsa dari daftar, supaya hanya informasi berlaku yang tampil.
36. Sebagai pembaca, saya ingin pesan "Belum ada pengumuman" saat kosong, supaya jelas.

### About

37. Sebagai Admin Jurnal, saya ingin halaman About tersedia otomatis bersama halaman standar lain, supaya saya tinggal mengisinya.
38. Sebagai Admin Jurnal, saya ingin mengisi About dengan editor teks kaya dan mengaktifkannya, supaya profil jurnal tampil di menu About.
39. Sebagai Admin Jurnal, saya ingin jurnal lama yang belum punya halaman About mendapatkannya lewat tombol "Buat halaman standar" yang sudah ada, supaya tidak perlu migrasi manual.
40. Sebagai pembaca, saya ingin menu About membuka halaman profil jurnal, supaya saya memahami tujuan dan penerbitnya.

### Alur publikasi dinamis

41. Sebagai Admin Jurnal, saya ingin melihat alur publikasi bawaan (Pengajuan, Review, Revisi, Publikasi) langsung terisi, supaya tidak mulai dari nol.
42. Sebagai Admin Jurnal, saya ingin menambah, mengubah, dan menghapus langkah, minimal 1 dan maksimal 8, supaya alur sesuai proses jurnal saya.
43. Sebagai Admin Jurnal, saya ingin mengisi judul, deskripsi singkat, ikon (dari daftar ikon tersedia), dan warna aksen tiap langkah, supaya diagram terlihat hidup.
44. Sebagai Admin Jurnal, saya ingin mengurutkan langkah dengan tarik-lepas atau tombol naik/turun, supaya urutan mudah diubah.
45. Sebagai Admin Jurnal, saya ingin pratinjau langsung diagram saat mengedit, supaya hasilnya terlihat sebelum disimpan.
46. Sebagai Admin Jurnal, saya ingin mengembalikan ke alur bawaan, supaya kesalahan besar bisa diulang dari awal.
47. Sebagai Admin Jurnal, saya ingin menyembunyikan seluruh bagian alur publikasi, supaya jurnal yang tidak membutuhkannya tidak menampilkannya.
48. Sebagai pembaca, saya ingin diagram berupa timeline bernomor dengan ikon, garis penghubung, dan animasi masuk halus, supaya alurnya mudah dipahami.
49. Sebagai pembaca, saya ingin diagram horizontal di desktop dan vertikal di HP, supaya selalu terbaca.
50. Sebagai pembaca dengan preferensi gerak berkurang, saya ingin animasi dimatikan, supaya nyaman.

### Navigasi dan umum

51. Sebagai pembaca, saya ingin menu Editorial Team, Announcements, dan About di navbar jurnal membuka halaman masing-masing dan menyala (aktif) saat saya berada di sana, supaya saya tahu posisi.
52. Sebagai pembaca, saya ingin tetap bisa membuka halaman-halaman ini walau konten masih kosong dan melihat pesan ramah, bukan galat 404.
53. Sebagai Admin Jurnal, saya ingin menu pengelolaan baru (Tim Editorial, Pengumuman, Alur Publikasi) di area manage jurnal, supaya semuanya ada dalam satu tempat.
54. Sebagai Admin Jurnal, saya hanya bisa mengelola konten jurnal saya sendiri, supaya tidak mengubah jurnal lain.
55. Sebagai pengguna selain Admin Jurnal (author, reviewer, dan sebagainya), saya tidak boleh mengubah konten ini, supaya integritas halaman terjaga.
56. Sebagai Admin Sistem, saya ingin data demo mengisi tim editorial, pengumuman, About, dan alur publikasi untuk jurnal demo, supaya tampilan bisa langsung dicek.

## Implementation Decisions

- **Editor teks:** memakai Tiptap (disetujui pengguna sebagai dependensi baru), dibungkus sebagai komponen Blade tunggal yang dipakai semua isian teks kaya. Komponen mengirim HTML lewat input tersembunyi pada formulir biasa.
- **Format penyimpanan konten:** HTML yang dibersihkan di server lewat satu modul sanitasi bersama (daftar putih tag dan atribut, tautan eksternal otomatis `rel="noopener noreferrer"`). Konten tidak pernah dirender mentah dari input pengguna. Halaman publik hanya merender hasil sanitasi.
- **Migrasi konten lama:** konten Markdown pada halaman jurnal yang ada dikonversi ke HTML sekali lewat migrasi data. Tampilan publik tidak lagi merender Markdown.
- **Gambar di editor:** diunggah ke disk jurnal lewat endpoint terotorisasi (hanya Admin Jurnal jurnal itu), validasi JPG/PNG/WEBP maksimal 5 MB, mengembalikan URL yang dimasukkan editor. Gambar tersaji lewat route publik atau URL disk yang sudah dipakai sampul.
- **About:** halaman standar baru dengan slug `about` ditambahkan ke daftar halaman standar jurnal. Jurnal baru mendapatkannya lewat provisioning, jurnal lama lewat "Buat halaman standar". Route publik halaman memakai route halaman jurnal yang ada.
- **Editorial Team:** tabel baru anggota tim editorial per jurnal (nama, peran, afiliasi, ORCID, email, tampilkan email, foto, urutan). Peran dikelola sebagai daftar peran per jurnal dengan urutan sendiri, sehingga admin dapat menambah peran. Pengantar disimpan sebagai halaman standar `editorial-board` yang sudah ada (menghindari tabel tambahan). Halaman publik baru khusus Editorial Team merender pengantar lalu kartu per peran.
- **Announcements:** tabel baru pengumuman per jurnal (judul, slug unik per jurnal, isi HTML, gambar sampul, tanggal terbit, tanggal kedaluwarsa, status draf/terbit, sematan). Aturan "tampil di publik" satu definisi bersama: terbit, tanggal terbit sudah tiba, belum kedaluwarsa. Daftar publik berurutan: tersemat dulu, lalu terbit terbaru. Paginasi 10 per halaman. Halaman detail memakai slug.
- **Alur publikasi:** tabel baru langkah alur per jurnal (judul, deskripsi, ikon, warna, urutan), batas 1–8 langkah dan validasi di server. Tombol bawaan memulihkan empat langkah awal. Saklar tampil/sembunyi bagian ini disimpan sebagai pengaturan jurnal. Jurnal yang belum punya langkah memakai empat langkah bawaan saat render, tanpa perlu migrasi massal.
- **Diagram:** komponen Blade timeline (horizontal di `lg`, vertikal di bawahnya), ikon dari set ikon yang sudah ada, warna dari token palet proyek (bukan warna bebas), animasi masuk dengan CSS dan menghormati `prefers-reduced-motion`.
- **Navbar jurnal:** tiga tujuan `#` diganti route Editorial Team, Announcements (daftar), dan About (halaman), dengan penanda aktif untuk halaman daftar dan detail.
- **Otorisasi:** seluruh pengelolaan (halaman, tim, pengumuman, alur, unggah gambar) hanya untuk Admin Jurnal jurnal tersebut, mengikuti pola area manage yang ada. Admin Sistem mengikuti aturan yang sudah berlaku untuk area manage.
- **Area manage:** tiga entri baru (Tim Editorial, Pengumuman, Alur Publikasi) di bawah pengelolaan jurnal. Editor halaman yang ada memakai komponen editor baru.
- **Data demo:** seeder demo mengisi anggota tim, beberapa pengumuman (satu tersemat, satu draf, satu kedaluwarsa), halaman About, dan alur publikasi.
- **Dokumentasi:** `docs/Progress.md` dan `docs/schema.sql` (naik versi) diperbarui saat fase ditutup; keputusan yang mengubah perilaku lama (Markdown menjadi HTML) dicatat di daftar keputusan.

## Testing Decisions

- **Seam tunggal:** tes fitur Pest di tingkat HTTP (request ke route, periksa respons dan basis data). Ini mengikuti pola tes fase-fase sebelumnya. Tidak ada seam baru.
- Tes yang baik menguji perilaku yang terlihat pengguna: siapa boleh mengakses, apa yang tampil di halaman publik, apa yang tersimpan, apa yang ditolak. Tes tidak menyentuh implementasi internal (nama kelas atau urutan pemanggilan).
- Cakupan:
  - Sanitasi: input berisi `<script>`, atribut `onerror`, `javascript:` pada tautan tidak muncul di halaman publik; tag aman tetap utuh.
  - Otorisasi: Admin Jurnal berhasil; peran lain, pengguna jurnal lain, dan tamu ditolak untuk semua aksi kelola dan unggah.
  - Editorial Team: tambah, ubah, hapus, urutan, pengelompokan per peran, email tersembunyi bawaan, halaman kosong ramah.
  - Announcements: aturan tampil (draf, terjadwal, kedaluwarsa, tersemat), paginasi, detail via slug, slug unik per jurnal.
  - About: tersedia lewat provisioning dan "Buat halaman standar", tampil di publik hanya bila aktif.
  - Alur publikasi: batas 1–8 langkah, urutan, pemulihan bawaan, saklar sembunyi, fallback empat langkah untuk jurnal tanpa data.
  - Migrasi Markdown ke HTML: konten lama tampil benar di halaman publik.
  - Unggah gambar: tipe dan ukuran (5 MB) ditegakkan.
  - Navbar: tiga menu menuju route benar dan penanda aktif tepat.
- **Prior art:** tes halaman jurnal dan Quick Menu, tes sampul jurnal (validasi unggah dan penyimpanan), tes beranda dan arsip publik Fase 8, tes area manage.

## Out of Scope

- Halaman statis tingkat portal (Tentang, Legalitas, Akreditasi) yang masih `#` di navbar portal.
- Kanvas diagram bebas (kotak dan panah yang diseret); fase ini hanya daftar langkah terurut.
- Notifikasi atau langganan email untuk pengumuman, serta RSS/Atom.
- Menautkan anggota tim ke akun pengguna sistem secara otomatis (data tim berdiri sendiri).
- Komentar atau reaksi pada pengumuman.
- Terjemahan multi-bahasa konten.
- Pengeditan kolaboratif beberapa admin sekaligus dan riwayat versi konten.
- Mengubah label menu navbar jurnal oleh admin (label tetap Home, Editorial Team, Issue, Announcements, About).

## Further Notes

Asumsi yang belum dikonfirmasi pengguna (tandai bila ingin diubah):

- Yang boleh mengisi hanya **Admin Jurnal**; EIC tidak ikut mengelola konten ini.
- Menu navbar selalu tampil walau kontennya kosong (halaman menampilkan pesan ramah).
- Batas 8 langkah alur publikasi dan 10 pengumuman per halaman.
- Peran tim editorial tidak otomatis mengikuti peran akun sistem.

Perubahan perilaku yang perlu diperhatikan: konten halaman jurnal berpindah dari Markdown ke HTML, dan petunjuk "Mendukung Markdown" di formulir halaman dihapus.
