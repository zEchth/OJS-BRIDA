# 07: Tolak pengarsipan jurnal yang masih punya naskah berjalan

**What to build:** Admin Sistem yang mencoba mengarsipkan jurnal yang masih punya naskah dalam proses akan mendapat penolakan beserta jumlah naskah berjalannya, supaya editor dan reviewer tidak terkunci di tengah proses. Aturan ini berlaku di halaman ubah status maupun aksi massal Direktori Jurnal. Jurnal yang hanya punya draft atau naskah berstatus akhir tetap bisa diarsipkan.

Lihat spec: `.scratch/3d-hardening/spec.md` (Implementation Decisions → Pengarsipan jurnal).

**Blocked by:** 01 (Fondasi tes)

**Status:** resolved

- [x] Aturan "ada naskah berstatus `SubmissionStatus::active()` → tidak boleh diarsipkan" berada di satu tempat dan dipanggil dari jalur ubah status satuan maupun jalur massal.
- [x] Pada aksi massal, jurnal yang lolos tetap diarsipkan dan jurnal yang ditolak dilaporkan namanya beserta jumlah naskahnya. Alternatifnya, seluruh aksi ditolak. Pilih salah satu dan konsisten dengan pola aksi massal yang sudah ada.
- [x] Tes: jurnal dengan naskah `in_review` gagal diarsipkan lewat jalur satuan, pesan error menyebut jumlah naskah, dan status jurnal tidak berubah.
- [x] Tes: perilaku yang sama lewat aksi massal.
- [x] Tes: jurnal yang hanya punya naskah `draft`, `published`, `rejected`, atau `withdrawn` berhasil diarsipkan.

## Comments

- Aturan tinggal di satu tempat, yaitu `Journal::archiveBlocker()`. Method ini menghitung naskah berstatus `SubmissionStatus::active()` dan mengembalikan pesan berisi jumlahnya, atau null.
- Ternyata ada **tiga** jalur pengarsipan, bukan dua: `updateStatus`, aksi massal, dan **form edit jurnal** (`JournalRequest` punya field `status`). Ketiganya kini memanggil aturan yang sama. Pengecekan hanya berjalan bila jurnal *baru akan* diarsipkan.
- Aksi massal: jurnal yang lolos tetap diarsipkan. Jurnal yang ditolak dilaporkan lewat error `general`, yang tampil sebagai alert merah di layout, di samping pesan sukses. Sebelumnya aksi massal tidak punya pola penolakan, jadi pilihan ini tidak bertentangan dengan pola mana pun.
- Helper tes `insertSubmission` dipindah ke `tests/Pest.php` dan kini membuat seksi dan jenis naskah sendiri bila tidak diberikan.
- Tes: `tests/Feature/Admin/JournalArchiveTest.php` (7). Suite penuh: 108 passed.
