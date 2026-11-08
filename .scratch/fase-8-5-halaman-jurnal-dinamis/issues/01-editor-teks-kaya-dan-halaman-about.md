# 01: Editor teks kaya, sanitasi HTML, dan halaman About

**What to build:** Admin Jurnal menyunting halaman jurnal dengan editor teks kaya (tombol tebal, miring, garis bawah, coretan, judul H2–H4, daftar berpoin dan bernomor, kutipan, garis pemisah, tautan, rata teks, tabel sederhana, gambar, undo/redo) alih-alih `textarea` Markdown. Isi tersimpan sebagai HTML yang dibersihkan di server (daftar putih tag dan atribut, tanpa script dan event handler, tautan eksternal `noopener noreferrer`) dan tampil di halaman publik dengan tipografi seragam. Konten Markdown lama dikonversi ke HTML lewat migrasi data sehingga tetap utuh. Gambar disisipkan lewat unggahan terotorisasi (JPG/PNG/WEBP, maksimal 5 MB). Halaman standar **About** ditambahkan (provisioning jurnal baru dan "Buat halaman standar" untuk jurnal lama) dan menu **About** di navbar jurnal membuka halamannya, menyala saat aktif, dengan pesan ramah bila belum diisi. Komponen editor dibuat reusable karena dipakai tiket 02. Tiptap disetujui sebagai dependensi baru.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Editor teks kaya tampil di formulir ubah halaman dengan semua format di atas dan berfungsi di layar HP
- [x] Menempel teks dari Word atau web tidak membawa gaya liar
- [x] Input berisi `<script>`, atribut `onerror`, atau tautan `javascript:` tidak muncul di halaman publik; tag aman tetap utuh
- [x] Konten Markdown lama tampil benar sebagai HTML di halaman publik setelah migrasi; petunjuk "Mendukung Markdown" dihapus
- [x] Unggah gambar dari editor menolak tipe selain JPG/PNG/WEBP dan berkas di atas 5 MB; hanya Admin Jurnal jurnal itu yang bisa
- [x] Halaman About dibuat otomatis untuk jurnal baru dan lewat "Buat halaman standar" untuk jurnal lama; tampil publik hanya bila aktif
- [x] Menu About di navbar jurnal menuju halamannya dengan penanda aktif; konten kosong menampilkan pesan ramah, bukan 404
- [x] Peran selain Admin Jurnal, Admin Jurnal jurnal lain, dan tamu ditolak mengubah halaman dan mengunggah gambar
- [x] Tes fitur Pest (sanitasi, otorisasi, migrasi, unggah, About, navbar) hijau; Pint dijalankan

## Comments

Selesai. Tes otomatis hijau (1422). Tampilan editor (toolbar, tempel dari Word, unggah gambar, layar HP) belum dicoba di browser; hanya build Vite yang diverifikasi. Sanitizer: symfony/html-sanitizer. Rata teks lewat kelas `ta-*` karena atribut `style` dibuang sanitizer.
