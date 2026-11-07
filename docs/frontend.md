# Perbaikan Frontend: Halaman Detail Naskah (Editorial) dan Waktu WITA

Dikerjakan sebelum melanjutkan Fase 8. Cakupan: halaman detail naskah untuk EIC (`journal.editorial.submissions.show`) dan Section Editor (`journal.editorial.assigned.show`), plus format waktu di seluruh aplikasi.

## Masalah

- Reviewer, rekomendasi SE, keputusan EIC, dan revisi author ditumpuk sebagai panel terpisah di atas halaman. Urutannya tidak jelas, dan ronde 2 dan seterusnya bercampur dengan ronde 1.
- Diskusi (komentar) dan revisi (berkas dan balasan author) tampil dengan gaya yang sama.
- Panel hampir tanpa ikon sehingga sulit dipindai.
- Waktu tampil dalam UTC tanpa keterangan zona.

## Struktur halaman baru

Urutan dari atas ke bawah:

1. **Header**: ID, status, judul, lalu **Progres naskah** (lihat bagian di bawah).
2. **Perlu tindakan Anda** (hanya bila ada, tanpa ikon): form rekomendasi (SE), periksa revisi (SE), dan kartu **Putuskan naskah** (EIC). Keputusan screening tetap di panel sendiri.
3. **Proses review**: tab per ronde (`Ronde 1`, `Ronde 2`, ...).
   - Tab ronde berjalan aktif secara bawaan. `#ronde-N` di URL membuka tab tertentu.
   - Lencana tab menampilkan jumlah review masuk dari jumlah undangan (`2/3`) dan tanda "Berjalan".
   - Isi di bawah tab mengikuti ronde yang aktif:
     - **Ringkasan ronde**: waktu mulai, waktu tutup, dan revisi pemicu (untuk ronde ulang).
     - **Reviewer** (ikon users): daftar undangan beserta status. Form undang dan batalkan hanya muncul di ronde berjalan, untuk SE.
     - **Ruang diskusi** (ikon messages-square): percakapan berurutan waktu. Tiap pesan punya ikon, warna, dan label peran:
       | Pesan | Ikon | Warna | Catatan |
       |---|---|---|---|
       | Review reviewer | message-square | navy | komentar untuk author dan blok **Rahasia: hanya untuk editor** (ikon gembok), lampiran, riwayat versi |
       | Rekomendasi Section Editor | flag | emas | masukan untuk EIC |
       | Keputusan EIC | scale | hijau/biru/kuning/merah menurut keputusan | surat untuk author, blok catatan internal. Hanya tampil di halaman EIC |
     - **Revisi naskah** (ikon file-pen): kartu bergaris putus-putus berwarna info, terpisah dari diskusi. Isinya berkas revisi, balasan author, dan hasil pemeriksaan. Muncul di ronde yang keputusannya memicu revisi itu.
   - Belum ada ronde: SE melihat panel Reviewer dengan form undang. Undangan pertama memulai ronde 1.
4. **Detail naskah** (Metadata, Penulis, Berkas, Persyaratan) dan sidebar **Ringkasan** dan **Riwayat**, kini berikon.

## Putuskan naskah (modal)

Tombol **Putuskan naskah** membuka modal dua sesi. Modal terbuka lagi otomatis bila validasi gagal.

1. **Keputusan untuk author**: dropdown keputusan, tenggat revisi (hanya untuk revisi), surat untuk author, dan teruskan review ke author. Bila belum ada rekomendasi SE, peringatan dan centang konfirmasi muncul di sesi ini.
2. **Catatan internal** (ikon gembok, tidak terlihat author).

## Pesan di ruang diskusi

Tiap pesan tampil ringkas: pengirim, peran, "menulis review"/"merekomendasikan"/"memutuskan", status atau rekomendasi, serta tanggal dan waktu WITA. Tombol **Lihat detail** membuka komentar, lampiran, dan riwayat versi; **Sembunyikan** menutupnya lagi.

## Progres naskah

Komponen `<x-progress-tracker :submission>` (juga dipasang di halaman author) menampilkan tujuh tahap: Dikirim, Review, Keputusan, Revisi, Copyediting, Produksi, Terbit.

- Ringkas, tanpa judul, hanya garis bawah. Selesai: bulat navy berisi centang, garis penuh. Berjalan: emas bercincin. Akan datang: abu-abu.
- Ronde ke-2 dan seterusnya ditulis di bawah tahap Review ("Ronde 2"). Tahap Revisi menampilkan "Perlu revisi" atau "Revisi dikirim".
- **Alur mundur** (mis. revisi major memicu review ulang): tahap yang ditinggalkan digambar pudar dengan tepi putus-putus dan label "dilewati". Panah menuju tahap itu menjadi titik-titik. Di bawahnya ada tanda kurung titik-titik bertuliskan "Kembali ke Review dari Keputusan".
- Naskah ditolak atau ditarik: tahap terakhir yang dicapai berwarna merah dan lencana "Berakhir: ..." muncul di kanan atas.
- Tahap diturunkan dari kolom `from_status` dan `to_status` di `submission_logs` oleh `App\Support\SubmissionProgress`. Perpindahan status yang tidak dicatat di log tidak terlihat sebagai langkah tersendiri.

## Waktu WITA

- Basis data dan `config/app.php` tetap UTC. Konversi hanya saat ditampilkan, lewat `App\Support\Wita` (zona `Asia/Makassar`, UTC+8).
- `Wita::format($waktu, 'j M Y H.i')` menghasilkan mis. `8 Nov 2026 00.30 WITA`. Format yang memuat jam otomatis diberi akhiran "WITA". `Wita::date()` untuk tanggal saja. Nilai kosong menghasilkan `null`.
- Semua tampilan cap waktu kejadian (dikirim, diputuskan, riwayat, login terakhir, ditugaskan, dll.) memakainya. Perhatikan bahwa tanggal yang dekat tengah malam UTC bisa bergeser sehari.
- **Tidak dikonversi**: tenggat berbasis tanggal (`due_date` revisi, `due_at`, komponen `due-badge`). Itu tanggal kalender, bukan saat kejadian; mengonversinya bisa menggeser hari tenggat.

## Backend yang disesuaikan

- `App\Support\ReviewTimeline::build($submission, $reviews, $includeDecisions)`: mengelompokkan reviewer, percakapan, dan revisi per ronde. Keputusan EIC hanya dimuat bila `$includeDecisions` (halaman EIC), sehingga SE tetap tidak melihat catatan internal EIC seperti sebelumnya.
- Kedua controller (`SubmissionController::show`, `AssignedSubmissionController::show`) menambahkan variabel `rounds`. Variabel lama tetap dipertahankan.
- Konstanta label dan nada rekomendasi dipusatkan di `ReviewTimeline::RECOMMENDATION_LABELS` dan `ReviewTimeline::TONES`.

## Berkas

Baru: `app/Support/Wita.php`, `app/Support/ReviewTimeline.php`, `resources/views/editorial/partials/{round-tabs,round-reviewers,reviewer-invite,thread-review,thread-recommendation,thread-decision,round-revision,recommendation-form,revision-check-form,decision-form}.blade.php`.

Dihapus (digantikan): `reviewers-panel`, `recommendation-panel`, `revisions-panel`, `decision-panel`.

Ikon baru di `x-icon`: message-square, messages-square, scale, flag, lock, paperclip, file-pen, history, info, refresh-cw, zap, calendar, eye-off.

Tes: `tests/Unit/WitaTest.php`, `tests/Feature/Editorial/SubmissionProgressTest.php`, dan satu kasus baru di `EicReviewAccessTest`.

Baru juga: `app/Support/SubmissionProgress.php`, `resources/views/components/progress-tracker.blade.php`.

## Belum dikerjakan

- Halaman author (`author/submission-show`) baru mendapat format WITA; struktur tab dan ruang diskusi belum diterapkan di sana. Author hanya melihat surat keputusan dan revisinya sendiri, jadi manfaatnya lebih kecil.
- Tampilan belum dilihat di browser; periksa tab, kontras blok rahasia, dan tampilan ponsel. Bila CSS tidak terbentuk: `docker compose restart node`.
- Halaman reviewer (`reviewer/show`) belum disentuh selain format waktu.

## Tracked changes pada revisi

Author dapat mengunggah satu berkas opsional **Naskah dengan tanda perubahan** (`file_type = tracked_changes`) di form revisi. Berkas ini terlihat oleh reviewer ronde ulang dan tampil berlabel di panel Revisi, kartu Periksa revisi, dan panel Berkas. Tiket: `.scratch/fase-7-keputusan/issues/10-berkas-tracked-changes.md`.
