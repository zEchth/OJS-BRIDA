Status: done

# Spec: Tautan sidebar jurnal ("Diindeks oleh" dan "Tools")

## Problem Statement

Sidebar publik jurnal punya bagian **Tools** yang hanya berisi teks placeholder. Jurnal tidak bisa menampilkan logo
layanan pengindeks (Google Scholar, Garuda, SINTA, Crossref, DOAJ) yang biasa dicari pengunjung dan asesor
akreditasi, maupun alat bantu penulis (Mendeley, Zotero, Turnitin), dan Admin Jurnal tidak punya tempat untuk
mengaturnya.

## Solution

- Menu baru **Atur Jurnal → Sidebar** untuk Admin Jurnal, dengan dua kelompok: **Diindeks oleh** dan
  **Tools**. Tiap tautan punya nama, alamat https, logo opsional, status tampil, dan urutan.
- Sidebar publik menampilkan logo dalam grid dua kolom berkotak seragam; tautan dibuka di tab baru. Tanpa logo, item
  tampil sebagai tombol teks. Kelompok tanpa tautan aktif disembunyikan, dan teks placeholder dihapus.
- "Diindeks oleh" tampil tepat di bawah Akreditasi; "Tools" di bagian paling bawah sidebar.

## User Stories

1. Sebagai Admin Jurnal, saya ingin menambah logo bertautan ke kelompok "Diindeks oleh" atau "Tools".
2. Sebagai Admin Jurnal, saya ingin mengubah, mengganti atau menghapus logo, memindah kelompok, menyembunyikan
   sementara, menghapus, dan mengatur urutan tautan.
3. Sebagai Admin Jurnal, saya ingin tautan tanpa logo tetap bisa tampil sebagai tombol teks.
4. Sebagai pengunjung, saya ingin melihat di mana jurnal terindeks dan membuka profilnya di tab baru.
5. Sebagai pengguna pembaca layar, saya ingin setiap logo punya teks alternatif berupa nama layanan.

## Implementation Decisions

- **Skema (v3.20):** tabel baru `journal_links` (`journal_id` FK cascade, `group` `indexing` | `tools`, `name`,
  `url`, `image_path`, `is_active`, `sort_order`). Model `JournalLink`, relasi `Journal::links()`.
- **Pengelolaan:** `Manage\JournalLinkController` (index, store, update, move, destroy) di grup rute `manage` (Admin
  Jurnal dan Admin Sistem), parameter `{link}` ter-*scope* ke jurnal di URL. Pola UI dan unggah mengikuti Tim
  Editorial (panel samping, `x-file-upload`, tombol naik/turun per kelompok, urutan dinormalkan saat ditukar).
- **Validasi:** nama wajib (maks. 100), tautan wajib `https://` (maks. 500; `http:` dan `javascript:` ditolak), logo
  JPG/PNG/WEBP maks. 1 MB (SVG ditolak karena bisa memuat skrip), maks. 20 tautan per kelompok.
- **Berkas:** logo di S3 `journals/{id}/links/{uuid}.{ext}`, disajikan `Site\FileController@link`
  (`journal.link.image`, cache 1 hari, ETag nama berkas); logo lama dihapus saat diganti, dihapus, atau tautannya
  dihapus.
- **Tampilan publik:** komponen `x-journal-link-group` di `x-journal-sidebar`; relasi jurnal dipasang ke tiap tautan
  untuk menghindari N+1.
- **Data demo:** jurnal demo berisi empat tautan "Diindeks oleh" dan dua "Tools" tanpa logo.

## Testing Decisions

- Tes fitur Pest: `tests/Feature/Manage/JournalLinkTest.php`.
- Cakupan: tab tampil; tambah dengan logo dan urutan akhir; tanpa logo; validasi (kelompok, nama, https, javascript,
  SVG, ukuran); batas per kelompok; ganti dan hapus logo; pindah kelompok; tukar urutan per kelompok; hapus beserta
  logo; otorisasi dan isolasi antarjurnal; sidebar menampilkan yang aktif dengan alt dan tab baru; kelompok kosong
  tersembunyi; logo disajikan controller dan 404 untuk jurnal lain atau tanpa logo.
- **Prior art:** `EditorialTeamTest`, `TemplateTest`, `CoverTest`.

## Out of Scope

- Pustaka logo bawaan (Admin Jurnal mengunggah sendiri; logo layanan pihak ketiga tunduk pada pedoman merek
  masing-masing).
- Kelompok lain (sponsor, mitra) dan tautan di tingkat portal.
- Pembersihan berkas S3 saat jurnal dihapus (jurnal hanya bisa diarsipkan; sama dengan catatan backlog berkas S3).
