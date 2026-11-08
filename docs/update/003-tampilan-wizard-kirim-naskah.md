# 003 — Rapikan tampilan wizard Kirim Naskah

## Masalah

- Stepper (Pilih Jurnal sampai Selanjutnya) tidak rata tengah dan garis penghubung tampak menjulur melewati
  langkah terakhir. Penyebab: item terakhir `flex-none` (lebih sempit) sedangkan garis tiap item selebar
  `flex-1`, sehingga garis langkah 4 melewati titik tengah langkah 5.
- Isi halaman wizard (pilih jurnal, seksi dan jenis naskah, persyaratan, upload, metadata, konfirmasi,
  selanjutnya) terlalu besar dan melebar penuh, juga stepper-nya.

## Solusi (frontend saja)

- `components/wizard-stepper.blade.php`: semua item `flex-1` sama lebar (garis berakhir tepat di tengah langkah
  berikutnya, tidak ada garis setelah langkah terakhir). Stepper kembali selebar halaman. Ukuran
  lingkaran dan teks tidak diubah.
- `components/radio-card.blade.php`: prop `compact` (padding, teks, dan penanda radio lebih kecil). Dipakai
  untuk pilihan jurnal di `author/wizard-start.blade.php`, yang kini juga 3 kolom di layar `xl`.
- Percobaan awal (mengecilkan semua halaman wizard dengan `zoom`) dibatalkan; ukuran halaman lain tidak berubah.
