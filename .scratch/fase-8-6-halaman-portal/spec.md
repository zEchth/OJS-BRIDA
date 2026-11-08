# Spec: Fase 8.6 — Halaman Portal (Tentang, Legalitas, Akreditasi)

Status: ready-for-agent

Dikerjakan setelah Fase 8.5 (sudah di `main`) dan sebelum Fase 9. Memakai fondasi Fase 8.5: komponen editor teks kaya `<x-rich-editor>`, `App\Support\RichText` (sanitasi HTML), unggah gambar lewat controller terotorisasi, kelas tipografi `.rich-content`, pola aksi hapus di kolom Aksi, dan layout publik `components/layouts/public`. Pola area Admin Sistem mengikuti `Admin\*Controller` dan menu `Navigation` peran `system_admin`.

## Problem Statement

Navbar portal (beranda, pencarian) memuat menu **Tentang**, **Legalitas**, dan **Akreditasi**, tetapi ketiganya masih berisi `#` dan tidak membuka halaman apa pun. Admin Sistem juga belum punya tempat untuk mengisi isi halaman-halaman itu, dan informasi akreditasi jurnal (kolom `journals.accreditation`, mis. SINTA 2) belum tampil rapi di tingkat portal.

## Solution

Tiga halaman publik tingkat portal yang isinya diisi **Admin Sistem** lewat editor teks kaya:

- **Tentang:** profil portal dan penyelenggara.
- **Legalitas:** dasar hukum, kebijakan, dan dokumen legal (teks kaya, termasuk tabel dan gambar).
- **Akreditasi:** pengantar teks kaya ditambah **daftar jurnal ber-akreditasi** yang dibuat otomatis dari data jurnal aktif (nama jurnal, peringkat akreditasi, ISSN/e-ISSN, tautan ke halaman jurnal).

Menu navbar portal menuju halaman-halaman ini dan menyala saat aktif. Halaman yang belum diisi tetap bisa dibuka dengan pesan ramah, bukan 404.

## User Stories

### Pengelolaan (Admin Sistem)

1. Sebagai Admin Sistem, saya ingin menu **Halaman Portal** di area admin, supaya saya mengelola ketiga halaman di satu tempat.
2. Sebagai Admin Sistem, saya ingin mengubah judul dan isi tiap halaman dengan editor teks kaya (tebal, miring, judul, daftar, tautan, tabel, gambar), supaya tampilannya menarik tanpa menulis kode.
3. Sebagai Admin Sistem, saya ingin menyisipkan gambar (JPG, PNG, WEBP, maksimal 5 MB) di isi halaman, supaya dokumen legal atau logo bisa ditampilkan.
4. Sebagai Admin Sistem, saya ingin mengaktifkan atau menonaktifkan tiap halaman, supaya halaman yang belum siap tidak tampil isinya.
5. Sebagai Admin Sistem, saya ingin ketiga halaman tersedia otomatis tanpa membuatnya manual, supaya tidak ada langkah penyiapan tambahan.
6. Sebagai Admin Sistem, saya ingin melihat status tiap halaman (terisi atau kosong, aktif atau nonaktif) dan tautan lihat publik, supaya saya tahu mana yang perlu dilengkapi.
7. Sebagai Admin Sistem, saya ingin pengantar Akreditasi diedit terpisah dari daftar jurnal otomatis, supaya daftar selalu mengikuti data jurnal terbaru.
8. Sebagai pengguna selain Admin Sistem (Admin Jurnal, EIC, author, dan lainnya) dan tamu, saya tidak boleh mengubah halaman portal, supaya isi resmi portal terjaga.

### Halaman publik

9. Sebagai pengunjung, saya ingin menu Tentang membuka halaman profil portal, supaya saya memahami siapa penyelenggaranya.
10. Sebagai pengunjung, saya ingin menu Legalitas membuka halaman dasar hukum dan kebijakan, supaya saya yakin portal ini sah.
11. Sebagai pengunjung, saya ingin menu Akreditasi membuka halaman dengan daftar jurnal beserta peringkat akreditasinya, supaya saya menilai mutu jurnal.
12. Sebagai pengunjung, saya ingin daftar akreditasi hanya memuat jurnal aktif yang punya peringkat, supaya data yang tampil relevan.
13. Sebagai pengunjung, saya ingin setiap jurnal di daftar akreditasi menaut ke halaman jurnalnya, supaya saya bisa langsung mengunjunginya.
14. Sebagai pengunjung, saya ingin isi halaman tampil dengan tipografi seragam (judul, daftar, tabel, kutipan, gambar responsif) di HP maupun desktop, supaya nyaman dibaca.
15. Sebagai pengunjung, saya ingin pesan ramah "Halaman ini belum diisi" bila halaman masih kosong atau nonaktif, supaya saya tidak mengira situs rusak.
16. Sebagai pengunjung, saya ingin menu aktif di navbar menyala sesuai halaman yang sedang dibuka, supaya saya tahu posisi saya.
17. Sebagai pengunjung, saya ingin judul tab browser memuat nama halaman, supaya mudah dikenali.

### Keamanan dan data

18. Sebagai pemilik sistem, saya ingin HTML isi halaman dibersihkan di server dengan sanitizer yang sama seperti konten jurnal, supaya tidak ada celah XSS dari isian admin.
19. Sebagai pemilik sistem, saya ingin unggah gambar halaman portal hanya untuk Admin Sistem dengan validasi tipe dan ukuran, supaya penyimpanan tidak disalahgunakan.
20. Sebagai Admin Sistem, saya ingin data demo mengisi ketiga halaman, supaya tampilan bisa langsung dicek.

## Implementation Decisions

- **Penyimpanan:** satu tabel halaman portal (slug unik: `tentang`, `legalitas`, `akreditasi`; judul; isi HTML ter-sanitasi; status aktif; urutan). Tidak terikat ke jurnal. Ketiga baris dibuat otomatis (migration data atau seeder idempoten) dan tidak bisa dihapus, hanya diubah dan dinonaktifkan (jumlah halaman tetap tiga).
- **Pemakaian ulang fondasi 8.5:** komponen editor teks kaya, `RichText::sanitize` saat simpan dan `RichText::render` saat tampil, kelas `.rich-content`, dan tipe gambar/ukuran 5 MB. Unggah gambar memakai endpoint baru khusus Admin Sistem dengan penyimpanan di folder portal (bukan folder jurnal) dan rute publik penyaji gambar.
- **Akreditasi:** pengantar teks kaya ditambah daftar otomatis dari jurnal berstatus aktif yang kolom akreditasinya terisi, diurutkan menurut peringkat lalu nama. Satu pintu query publik mengikuti pola `PublicCatalog` agar jurnal arsip atau belum aktif tidak pernah tampil.
- **Rute publik:** `/tentang`, `/legalitas`, `/akreditasi` (tingkat portal, bukan `/j/{slug}`), memakai layout publik tanpa konteks jurnal sehingga navbar portal tampil.
- **Navbar portal:** tiga tujuan `#` diganti rute nyata dengan penanda aktif. Menu Kontak tetap menuju footer.
- **Area admin:** menu baru "Halaman Portal" di sidebar Admin Sistem; daftar tiga halaman dengan status dan aksi ubah; halaman ubah memakai editor teks kaya. Tanpa aksi hapus.
- **Otorisasi:** hanya `system_admin`, mengikuti middleware area Admin Sistem yang sudah ada. Pola aksi di kolom Aksi mengikuti halaman kelola lain.
- **Data demo:** `DemoDataSeeder` mengisi ketiga halaman dengan konten contoh.
- **Dokumentasi:** `docs/Progress.md` dan `docs/schema.sql` (naik versi) diperbarui saat fase ditutup.

## Testing Decisions

- **Seam tunggal:** tes fitur Pest di tingkat HTTP (route, respons, basis data), mengikuti pola fase sebelumnya. Tidak ada seam baru.
- Tes yang baik menguji perilaku yang terlihat: siapa boleh mengakses, apa yang tampil di publik, apa yang tersimpan atau ditolak.
- Cakupan: sanitasi (script, event handler, tautan `javascript:`); otorisasi (hanya Admin Sistem; Admin Jurnal, author, dan tamu ditolak); ketiga halaman tersedia otomatis dan tidak bisa dihapus; halaman nonaktif atau kosong menampilkan pesan ramah, bukan 404; daftar akreditasi hanya jurnal aktif berperingkat, berurutan, dengan tautan benar; unggah gambar (tipe, 5 MB, otorisasi); navbar menuju rute benar dengan penanda aktif.
- **Prior art:** `RichPageTest`, tes Tim Editorial dan Pengumuman (Fase 8.5), tes area Admin Sistem, tes halaman jurnal publik.

## Out of Scope

- Halaman portal tambahan di luar tiga halaman ini (mis. Kebijakan Privasi, FAQ) dan pembuat halaman kustom tingkat portal.
- Mengubah label atau urutan menu navbar portal oleh admin.
- Terjemahan multi-bahasa dan riwayat versi konten.
- Pengaturan akreditasi per jurnal (tetap lewat kolom akreditasi yang sudah ada di pengaturan jurnal).
- Footer dinamis dan menu Kontak.

## Further Notes

Asumsi yang belum dikonfirmasi pengguna (tandai bila ingin diubah):

- Yang boleh mengisi hanya **Admin Sistem**, bukan Admin Jurnal, karena halaman ini milik portal.
- Akreditasi memakai **daftar otomatis dari data jurnal**, bukan tabel yang diketik manual.
- Jumlah halaman **tetap tiga** dan tidak bisa dihapus.
- Navbar portal memakai label bahasa Indonesia seperti sekarang (Tentang, Legalitas, Akreditasi).
