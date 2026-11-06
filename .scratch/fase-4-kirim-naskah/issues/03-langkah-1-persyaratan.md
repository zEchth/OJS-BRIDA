# 03: Langkah 1 — Persyaratan dan snapshot

**What to build:** Author membaca checklist persyaratan pengiriman jurnal, mengunduh template yang cocok, dan mencentang butir. Lanjut hanya bila semua butir wajib dicentang. Butir yang disetujui disimpan sebagai salinan bersama waktu persetujuan, sehingga perubahan persyaratan jurnal kemudian tidak mengubah catatan lama.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q5; story 8–13).

**Blocked by:** 02

**Status:** resolved

- [x] Menampilkan butir persyaratan aktif jurnal (urut sesuai pengaturan) dan template aktif yang cocok: jenis naskah sama atau template untuk semua jenis; unduhan lewat route template publik yang sudah ada.
- [x] Lanjut ditolak di server bila ada butir wajib yang belum dicentang; butir opsional boleh dilewati; tombol lanjut nonaktif di UI sampai syarat terpenuhi.
- [x] Saat lanjut, `requirements_snapshot` (`[{content, is_required}]`) dan `requirements_agreed_at` terisi; mengedit persyaratan jurnal sesudahnya tidak mengubah snapshot.
- [x] Menyimpan ulang langkah ini pada draft yang sama membuat snapshot baru.
- [x] Langkah lain tidak bisa dilewati: meminta langkah ini sebelum langkah 0 selesai, atau langkah selanjutnya sebelum persyaratan disetujui, diarahkan ke langkah pertama yang belum lengkap.
- [x] Tes HTTP: wajib belum dicentang → ditolak; semua wajib dicentang → snapshot benar; snapshot tidak berubah setelah persyaratan jurnal diedit; template yang tampil sesuai jenis naskah; naskah milik orang lain → 404/403.

## Comments

- `GET/POST /submissions/{submission}/requirements` (`wizard.requirements`, `wizard.requirements.agree`). Snapshot = butir yang **dicentang author** (`[{content, is_required}]`): semua butir wajib + opsional yang dicentang; yang dilewati tidak tercatat (sesuai komentar skema "butir yang disetujui author"; spec dipertegas). Awalnya snapshot salah memuat semua butir aktif sehingga butir opsional yang dilewati tercentang sendiri saat langkah dibuka lagi; tertangkap oleh tes. Disimpan ulang pada draft yang sama membuat snapshot baru.
- Butir wajib dihitung di server dari data terkini (`AgreeRequirementsRequest::after`), bukan dari yang dikirim browser; butir wajib baru yang ditambah Admin Jurnal setelah halaman dimuat membuat pengiriman ditolak.
- Template: aktif dan (`manuscript_type_id` NULL atau sama dengan jenis naskah draft), diunduh lewat route publik template yang sudah ada.
- Penjagaan urutan: `wizard.upload` (kerangka, diganti tiket 04) mengarahkan kembali ke Persyaratan selama `requirements_agreed_at` kosong.
- **Perbaikan lintas-tiket:** otorisasi dipindah ke `FormRequest::authorize()` di `AgreeRequirementsRequest` dan `UpdateSubmissionRequest` (sebelumnya `Gate::authorize` di controller berjalan setelah validasi, sehingga pengguna tak berhak dengan data tidak valid mendapat 302/422, bukan 403). Tes untuk keduanya ditambahkan. Pola ini dipakai di request wizard berikutnya.
- 241 tes lulus; Pint bersih.
