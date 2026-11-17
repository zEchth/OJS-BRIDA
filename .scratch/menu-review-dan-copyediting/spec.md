Status: done

# Spec: Menu Review (Reviewer) dan Copyediting (Copy Editor) dengan tab, tanpa dasbor

Perubahan lanjutan setelah `.scratch/menu-naskah-admin-jurnal/spec.md`, `.scratch/menu-naskah-eic/spec.md`, dan `.scratch/menu-naskah-section-editor/spec.md`, dengan pola yang sama. Author tidak diubah.

## Problem Statement

Hanya Reviewer dan Copy Editor yang masih punya halaman Dasbor sendiri; peran lain sudah dialihkan ke halaman kerjanya dengan kartu ringkasan di sana. Tabel di Dasbor hanyalah gabungan isi halaman lain (Undangan dan Review Berjalan untuk Reviewer, Penugasan untuk Copy Editor), dan sidebar masing-masing memuat 3 sampai 4 item untuk satu domain.

## Solution

- **Reviewer:** satu menu sidebar **Review** dengan tab **Undangan**, **Berjalan**, **Riwayat**. Undangan dan Berjalan memuat jumlah; kartu di atas tab tinggal **Mendekati Tenggat** dan **Selesai**.
- **Copy Editor:** satu menu sidebar **Copyediting** dengan tab **Penugasan** dan **Selesai**; kartu di atas tab: **Ditugaskan**, **Dikerjakan**, **Terlambat**.
- `/dashboard` mengalihkan Reviewer ke Undangan dan Copy Editor ke Penugasan; halaman Dasbor dan layanan `DashboardData` dihapus.

## User Stories

1. Sebagai Reviewer, saya ingin undangan, review berjalan, dan riwayat ada di satu menu dengan tab, supaya sidebar ringkas.
2. Sebagai Reviewer, saya ingin jumlah undangan menunggu dan review berjalan pada tab, serta kartu tenggat dan selesai di atasnya, supaya tahu apa yang perlu perhatian.
3. Sebagai Copy Editor, saya ingin penugasan dan yang selesai di satu menu dengan tab, dengan kartu ringkasan di atasnya.
4. Sebagai pengguna Reviewer atau Copy Editor, saya ingin masuk langsung ke halaman kerja saya, bukan dasbor terpisah.
5. Sebagai Reviewer, saya tidak boleh melihat data author (double-blind) di mana pun di menu ini.

## Implementation Decisions

- **Komponen** `x-reviewer-tabs` (props `journal`, `active`: `invitations`, `active`, `history`, `stats` opsional) dan `x-copy-editor-tabs` (props `journal`, `active`: `tasks`, `completed`, `stats` opsional). Masing-masing merender kartu lalu tab, dan hanya untuk pengguna berperan terkait di jurnal itu. Halaman landing (Undangan, Penugasan) mengirim kartunya dari controller agar tidak ada query ganda; halaman lain menghitung sendiri.
- **Kelas dukung:** `ReviewerStats`, `ReviewerQueueCounts` (undangan dan berjalan), dan `CopyEditorStats`, memakai definisi yang sama dengan halaman yang ditaut (`Review::liveFor`, filter Penugasan). Logika diambil dari `DashboardData`.
- **Kartu yang dihapus karena sudah menjadi tab:** Reviewer: Undangan Menunggu dan Review Berjalan (jumlahnya di tab). Copy Editor: Selesai (tab).
- **Navigasi:** Reviewer: satu item "Review" (aktif untuk `journal.review.*`, termasuk detail review). Copy Editor: satu item "Copyediting" (aktif untuk `journal.copyediting.*`). Cabang khusus `journal.copyediting.index` di `Navigation` (item berfilter "Selesai") dihapus.
- **Dasbor dihapus:** `DashboardController` mengalihkan semua peran; hanya pengguna tanpa peran aktif yang melihat `dashboard.no-role`. View `dashboard.reviewer`, `dashboard.copy-editor`, dan `App\Services\DashboardData` dihapus.
- **Judul halaman:** "Review" untuk tiga halaman Reviewer, "Copyediting" untuk dua halaman Copy Editor; judul dokumen tiap halaman tetap.
- Rute, controller (selain mengirim `stats`), filter, dan aksi tidak berubah. Tanpa migrasi, tanpa dependensi baru.

## Testing Decisions

- **Seam tunggal:** tes HTTP Feature (Pest). Tes dasbor lama untuk dua peran ini dipindahkan ke halaman baru: kartu dibaca dari halaman Undangan atau Penugasan, jumlah tab lewat `ReviewerQueueCounts`, pengalihan `/dashboard` diuji, sidebar diuji (satu item, aktif di semua tab), jumlah di tab diuji, dan tidak ada nama author di halaman Reviewer. Tes tahap aktif, akun nonaktif, dan pemilih peran memakai halaman tujuan alih-alih dasbor.

## Out of Scope

- Author (sidebar Kirim Naskah dan Naskah sudah ringkas dan berkartu).
- Tabel gabungan "undangan dan review aktif" yang diurutkan menurut tenggat; perannya digantikan kartu Mendekati Tenggat dan penanda tenggat di tiap daftar.
- Halaman pendaratan yang memilih tab berdasarkan isi (Reviewer selalu mendarat di Undangan).

## Further Notes

Tampilan belum dilihat di browser. Suite penuh hijau (1773 tes).
