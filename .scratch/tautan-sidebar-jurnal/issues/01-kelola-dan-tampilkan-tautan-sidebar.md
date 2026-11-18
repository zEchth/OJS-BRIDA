# 01: Kelola dan tampilkan tautan sidebar

**What to build:** Tab Atur Jurnal "Sidebar" untuk mengelola logo bertautan "Diindeks oleh" dan "Tools", lalu
menampilkannya di sidebar publik jurnal menggantikan placeholder Tools.

**Blocked by:** None (can start immediately)

**Status:** done

Spec induk: `.scratch/tautan-sidebar-jurnal/spec.md`.

- [x] Migration `create_journal_links_table`, model `JournalLink`, factory, relasi `Journal::links()`
- [x] `Manage\JournalLinkController` dan rute `journal.manage.links.*`; tab "Sidebar" di `x-content-tabs`
- [x] View `manage/links` (dua panel kelompok, panel samping tambah/ubah, unggah logo, naik/turun, hapus)
- [x] `Site\FileController@link` dan rute `journal.link.image`
- [x] Komponen `x-journal-link-group` di `x-journal-sidebar`; placeholder Tools dihapus
- [x] Data demo tautan tanpa logo
- [x] Tes di `tests/Feature/Manage/JournalLinkTest.php`
