# 11: Perbaikan frontend halaman detail naskah dan format waktu WITA

**What to build:** Penataan ulang tampilan Fase 5-7 setelah dicoba pengguna: alur review per ronde dengan ruang diskusi, modal untuk aksi utama, pelacak progres naskah, dan semua waktu dalam WITA. Rinci di `docs/frontend.md`.

**Blocked by:** 09

**Status:** resolved

- [x] Halaman editorial: tab per ronde (Reviewer, Ruang diskusi, Revisi naskah), pesan ringkas dengan "Lihat detail", revisi dibedakan dari diskusi. Backend: `App\Support\ReviewTimeline`.
- [x] Aksi dalam modal dua sesi dengan dropdown dan konfirmasi: putuskan naskah (EIC), kirim rekomendasi dan periksa revisi (SE), kirim/ubah review (reviewer), kirim revisi dan tarik naskah (author). Kartu Periksa revisi menampilkan balasan dan berkas revisi.
- [x] Pelacak progres `<x-progress-tracker>` (`App\Support\SubmissionProgress`): tahap selesai, berjalan, dan tahap yang ditinggalkan saat alur mundur (garis putus-putus).
- [x] Waktu kejadian ditampilkan dalam WITA lewat `App\Support\Wita`; basis data tetap UTC. Tenggat berbasis tanggal tidak dikonversi.
- [x] Berkas revisi ikut tampil di panel Berkas editorial; halaman author memakai kartu keputusan yang bisa dilipat.
- [x] Tes: `WitaTest`, `SubmissionProgressTest`, tambahan di `EicReviewAccessTest`; seluruh suite hijau; Pint bersih.

## Comments

- Tampilan belum diperiksa di browser oleh pengembang; periksa garis penghubung pelacak progres, modal, dan tampilan ponsel. `docker compose restart node` bila CSS tidak terbentuk.
- Halaman reviewer dan author belum memakai tab ronde/ruang diskusi (hanya WITA, kartu lipat, dan modal).
