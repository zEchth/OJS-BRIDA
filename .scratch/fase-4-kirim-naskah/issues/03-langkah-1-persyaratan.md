# 03: Langkah 1 — Persyaratan dan snapshot

**What to build:** Author membaca checklist persyaratan pengiriman jurnal, mengunduh template yang cocok, dan mencentang butir. Lanjut hanya bila semua butir wajib dicentang. Butir yang disetujui disimpan sebagai salinan bersama waktu persetujuan, sehingga perubahan persyaratan jurnal kemudian tidak mengubah catatan lama.

Lihat spec: `.scratch/fase-4-kirim-naskah/spec.md` (Q5; story 8–13).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Menampilkan butir persyaratan aktif jurnal (urut sesuai pengaturan) dan template aktif yang cocok: jenis naskah sama atau template untuk semua jenis; unduhan lewat route template publik yang sudah ada.
- [ ] Lanjut ditolak di server bila ada butir wajib yang belum dicentang; butir opsional boleh dilewati; tombol lanjut nonaktif di UI sampai syarat terpenuhi.
- [ ] Saat lanjut, `requirements_snapshot` (`[{content, is_required}]`) dan `requirements_agreed_at` terisi; mengedit persyaratan jurnal sesudahnya tidak mengubah snapshot.
- [ ] Menyimpan ulang langkah ini pada draft yang sama membuat snapshot baru.
- [ ] Langkah lain tidak bisa dilewati: meminta langkah ini sebelum langkah 0 selesai, atau langkah selanjutnya sebelum persyaratan disetujui, diarahkan ke langkah pertama yang belum lengkap.
- [ ] Tes HTTP: wajib belum dicentang → ditolak; semua wajib dicentang → snapshot benar; snapshot tidak berubah setelah persyaratan jurnal diedit; template yang tampil sesuai jenis naskah; naskah milik orang lain → 404/403.

## Comments
