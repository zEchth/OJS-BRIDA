---
name: ojs-brida-ui
description: Panduan UI OJS BRIDA Kota Makassar. Pakai setiap kali membuat atau mengubah halaman Blade, komponen, atau dasbor di proyek ini, supaya tampilan konsisten dengan referensi desain pengguna.
---

# UI OJS BRIDA

Arah visual sudah ditetapkan oleh pengguna lewat screenshot referensi. **Referensi selalu menang.** Dokumen ini merangkum apa yang terlihat di referensi agar halaman baru (termasuk dasbor yang belum punya referensi) terasa satu keluarga.

Karakter: resmi, tenang, ramah pembaca jurnal. Latar krem hangat, struktur navy, satu warna aksi emas. Bukan SaaS ramai: sedikit dekorasi, kejelasan di atas gaya.

---

## 1. Token

### Warna (didefinisikan di `resources/css/app.css` → `@theme`)

| Token Tailwind | Hex | Dipakai untuk |
|---|---|---|
| `cream` | `#faf8f4` | Latar halaman |
| `sand` | `#f3f0ea` | Latar bagian berseling, kolom filter, kotak info, ikon kosong |
| `line` | `#e6e1d8` | Pemisah halus di dalam panel: garis bawah header, `divide-y` tabel, tab |
| `line-strong` | `#cbc3b3` | **Tepi** panel, kartu, tombol outline, dropdown, bilah sticky (±1,75:1 di atas putih) |
| `control` | `#a69e8d` | **Tepi kontrol form**: input, select, textarea, file, checkbox, radio (±2,65:1 di atas putih; keputusan pengguna, sedikit di bawah anjuran WCAG 1.4.11 sebesar 3:1) |
| `ink` | `#0f1b33` | Teks utama dan **semua judul** (h1–h3), di dasbor maupun halaman publik |
| `ink-soft` | `ink` 80% | Teks isi sekunder: deskripsi, isi komentar, sel tabel, kepala tabel |
| `muted` | `#6b7280` | Meta dan keterangan: tanggal, ukuran berkas, petunjuk |
| `navy` / `navy-soft` | `#0f1d36` / `#1b2b4d` | Sidebar, footer, tombol utama, tab aktif |
| `gold` / `gold-dark` / `gold-soft` | `#c7811a` / `#96600e` / `#fbf1e0` | Tombol aksi dengan teks `ink`, bukan putih (putih di atas emas hanya 3,19:1), tautan, langkah aktif |
| `maroon` / `maroon-dark` / `maroon-soft` | `#7a2222` / `#661b1b` / `#faeeee` | Aksen halaman publik, senada SIGAP BRIDA (lihat aturan di bawah); pembuka beranda |
| `brand` | `#e63b2e` | Hanya logo |
| `ok`, `warn`, `bad` (+ `-soft`) | hijau, kuning, merah | Status |

Aturan border: **tepi sebuah elemen memakai `line-strong` (atau `control` bila elemen itu kontrol form), pemisah di dalam elemen memakai `line`.** `line` murni hanya ±1,3:1 sehingga hampir hilang di atas panel putih dan krem; jangan dipakai sebagai tepi. Tepi kontrol form sengaja ±2,65:1 (lebih lembut dari anjuran WCAG 1.4.11 sebesar 3:1, atas permintaan pengguna); ring fokus emas dan label yang selalu terlihat menjaga keterbacaan. Placeholder memakai `placeholder:text-muted` (jangan `muted/60` atau lebih transparan, kontrasnya di bawah 3:1). Hover input: `hover:border-ink/60`.

Aturan (dasbor): **navy untuk struktur dan aksi netral, emas untuk aksi utama yang menggerakkan alur.** Halaman publik memakai maroon sebagai pengganti keduanya (lihat aturan Halaman publik senada SIGAP BRIDA). Satu layar hanya punya satu tombol emas yang dominan. Judul tidak memakai navy; navy di teks hanya untuk tautan/tombol netral dan garis struktur (mis. `border-navy` di bawah judul widget sidebar).

Nada teks hanya tiga: `ink`, `ink-soft`, `muted`. Jangan menulis `text-ink/90`, `/80`, atau `/70`. Opasitas `ink/40` sampai `ink/60` hanya untuk ikon dekoratif dan keadaan nonaktif, bukan teks yang harus dibaca.

### Tipografi

Satu keluarga: **Inter Variable** (dibundel lewat npm, tanpa Google Fonts).

| Peran | Kelas | Catatan |
|---|---|---|
| Judul halaman publik (H1) | `text-2xl sm:text-3xl font-bold tracking-tight` | Semua halaman publik selain beranda (jurnal, arsip, edisi, artikel, pengumuman, tim editorial, pencarian, halaman portal). Sentence case, tidak pernah huruf kapital semua |
| Judul pembuka beranda | `text-4xl sm:text-5xl font-bold tracking-tight` | Rata tengah, satu-satunya judul sebesar ini |
| Judul bagian (H2) | `text-2xl font-bold tracking-tight` | |
| Judul bagian beranda | `text-2xl font-bold tracking-tight` | Rata kiri, tautan "… →" di kanan |
| Judul kartu | `text-lg font-bold` | Judul jurnal/artikel |
| Teks isi | `text-sm` atau `text-base`, `leading-relaxed` | Lebar baris maks. ±75 karakter |
| Label form | `text-sm font-semibold` | |
| Meta, keterangan | `text-xs text-muted` | |
| Judul panel (`x-panel`) | `text-base font-bold tracking-tight` | |
| Navigasi atas | `text-compact font-medium uppercase tracking-wide` | |
| Badge, kepala tabel, label kartu ringkasan | `eyebrow font-bold` | |
| Label kolom baca-saja (`dt`) | `eyebrow font-semibold text-muted` | |

Semua judul `font-bold`. Judul berukuran `text-lg` ke atas selalu `tracking-tight`.

Semua ukuran memakai skala bawaan Tailwind (root 16px, spacing 4px, `text-sm` 14px), sama di layout publik, auth, dan dasbor. Skala ×0,9 yang dulu dipakai sudah dihapus (30 Nov 2026) demi keterbacaan; pengguna yang ingin tampilan lebih rapat memakai zoom browser. Nilai di bawah adalah ukuran akhir di layar.

Skala ukuran kecil (token di `@theme`, **jangan** menulis `text-[...]`):

| Token | Ukuran | Dipakai untuk |
|---|---|---|
| `text-3xs` | 10px | Chip angka di tab, penanda kecil (Berjalan, Belum dimulai). Ukuran terkecil |
| `text-2xs` | 11px | Petunjuk input `size="sm"`, keterangan kartu ringkasan |
| `text-xs` | 12px | Meta, keterangan, pesan error |
| `text-compact` | 13px | Navigasi atas publik, isi kartu artikel, toolbar editor |
| `text-sm` | 14px | Isi panel, tabel, label form, tombol |

Utilitas `eyebrow` = `text-2xs` + huruf kapital + `tracking-wide`. Ketebalan dan warna ditulis terpisah di elemennya.

Kalimat: sentence case untuk isi dan tombol. Huruf kapital hanya untuk navigasi atas, badge, label `eyebrow`, dan judul bagian beranda seperti di referensi.

### Bentuk dan jarak

- Radius bertingkat dari luar ke dalam: `rounded-xl` (12px) panel, kartu ringkasan, kartu login → `rounded-lg` (8px) kartu di dalam panel (kartu komentar, grup berkas, alert) → `rounded-md` (6px) tombol, input, tombol ikon → `rounded` (4px) badge → `rounded-full` pil, chip angka, avatar.
- Kartu dan panel: `border border-line-strong bg-white shadow-card`.
- Tepi **setiap** kotak, termasuk kartu di dalam panel (kartu komentar, grup berkas `ul`, kotak info, kotak logo, pil tab), memakai `border-line-strong`. `border-line` hanya untuk pemisah di dalam kotak: `divide-y divide-line`, `border-b border-line` di bawah header, `border-t` di atas footer.

### Jarak (token di `@theme`)

Semua jarak memakai skala Tailwind (kelipatan 4px); **jangan** menulis `p-[..px]` atau `mt-[..]`; ukuran khusus memakai kelipatan spacing (mis. `h-4.5`), bukan `[..rem]`. Untuk tingkat panel ada token semantik:

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `p-panel` / `px-panel` | 20px | Isi `x-panel` biasa; header dan footer `x-panel` memakai `px-panel` |
| `p-panel-dense` / `px-panel-dense` | 16px | Isi panel padat di halaman naskah (Copyediting, Pemeriksaan galley, form revisi, Copy Editor, Reviewer) |
| `space-y-stack` / `mt-stack` / `mb-stack` | 24px | Jarak antarpanel atau antarbagian yang bertumpuk di satu halaman |

Pengecualian yang disengaja: tabel tepat di bawah form cari/filter memakai `mt-4` (satu kelompok, bukan tumpukan panel). Jarak di dalam panel (baris daftar `px-3 py-2`, kartu dalam `p-3`/`p-4`, `gap-2`/`gap-3` antar-elemen sebaris) tetap memakai skala biasa.

### Bayangan (token di `@theme`, **jangan** menulis `shadow-[...]`)

| Token | Dipakai untuk |
|---|---|
| `shadow-card` / `shadow-card-hover` | Panel dan kartu; versi hover untuk kartu yang bisa diklik |
| `shadow-pop` | Dropdown, dialog, panel samping |
| `shadow-header` | Header sticky publik dan dasbor saat digulir |
| `shadow-sticky` | Bilah berkas naskah yang menempel di atas |
| `shadow-cover` / `shadow-cover-hover` | Sampul jurnal, edisi, artikel |
| `shadow-btn-navy`, `-gold`, `-danger` (+ `-hover`) | Hanya di `x-button` |
| `shadow-glow-gold` | Titik penanda aktif di sidebar |
| `shadow-xs` / `shadow-sm` | Kontrol form, tombol outline, kartu login, kolom cari, toggle |
- Lebar isi halaman publik: `max-w-page` (1280px, token `--container-page`) di header, footer, banner jurnal, dan kontainer isi; dasbor tetap `max-w-7xl` (1280px).
- Jarak kiri-kanan isi halaman publik: utilitas `px-page` (24px di ponsel, 40px di `sm`, 64px di `lg`), dipakai di semua kontainer isi termasuk banner jurnal; navbar dan footer tetap `px-6` sehingga isi sedikit menjorok dari logo.
- Lebar konten publik: `max-w-7xl` (kotak luarnya sama dengan header dan footer) untuk beranda, semua halaman jurnal, dan banner jurnal; `max-w-5xl` untuk pencarian `/cari`; `max-w-3xl` sampai `max-w-4xl` untuk halaman baca tanpa sidebar (detail pengumuman, halaman portal) dan form. Halaman dalam memakai `py-10`.
- Kotak di halaman publik: `rounded-xl border border-line-strong bg-white` dengan `p-panel` (20px di ponsel), naik ke `sm:p-6` untuk kotak isi atau `sm:p-8` untuk kotak baca. Tidak ada kotak bersudut tajam.
- Judul daftar di dalam kotak (mis. "Artikel" di halaman edisi dan Rilisan terbaru): `h2 text-base font-bold tracking-tight`, bukan label berlatar.
- Aksi di halaman publik memakai `x-button` (galley PDF = `primary` atau `outline`, Kutip = `outline`, ukuran `xs` di kartu artikel). Merah (`bad`) tidak dipakai untuk unduh.
- **Halaman publik senada SIGAP BRIDA** (sigap.brida.makassarkota.go.id, sejak 30 November 2026): aksennya **maroon** (`#7a2222`, `maroon-dark` `#661b1b` untuk hover, `maroon-soft` `#faeeee` untuk latar muda), bukan emas. Judul bagian beranda `font-extrabold text-maroon`; tautan berpanah ("Cari jurnal →", "Semua artikel →", "Lihat arsip edisi →") `font-bold text-maroon hover:underline`; tautan tanpa panah (ORCID, email) wajib bergaris bawah `underline decoration-maroon/40`, karena beda maroon dengan teks `ink` hanya ±1,7:1 sehingga warna saja tidak cukup; garis dan teks menu atas yang aktif maroon; sorotan kartu `hover:border-maroon/50` dan judul kartu `group-hover:text-maroon`; tab dan tombol pilihan aktif `bg-maroon text-white`; tombol isi `x-button variant="maroon"`, tombol Masuk di header `variant="maroon-outline"`, tombol di atas latar maroon (Cari di pembuka) `variant="light"` (putih bertulisan maroon). Tautan dan kutipan di teks kaya ikut maroon lewat `.site-public .rich-content` (layout publik memasang `site-public` di `<body>`). Halaman jurnal ikut maroon: pita judul jurnal (`<x-journal-banner>`) bergradien `maroon-deep` ke `maroon` dengan siluet dan garis putih di samping sampul; kotak info di beranda jurnal menjadi kartu putih (singkatan berpil `maroon-soft`, chip ISSN/lisensi bergaris `line-strong`, "Fokus jurnal" di kotak `maroon-soft`); bilah tab halaman artikel putih dengan tab aktif `bg-maroon`; garis judul widget sidebar, tepi kiri menu cepat, tepi kiri kotak abstrak dan Kutip, label "Published:", nama edisi, dan chip kata kunci memakai maroon; avatar inisial Tim Editorial bergradien maroon. Navy tidak dipakai lagi di halaman publik, kecuali sampul jurnal/edisi bawaan (gradien) dan paginasi, yang dipakai bersama dasbor. Tetap emas: ring fokus, badge `gold`, avatar pengguna. **Dasbor tetap emas**: tautan `gold-dark` (bukan `gold`: hanya 3,2:1 di atas putih) atau `info`.
- Jarak vertikal antarbagian: `py-12` sampai `py-16`.

---

## 2. Komponen (`resources/views/components/`)

| Komponen | Pakai |
|---|---|
| `<x-logo>` | Logo. Membaca `public/images/logo.svg` atau `.png`; jika tidak ada, tampil placeholder. Teks "OJS BRIDA / Kota Makassar" selalu tampil. Prop: `tone` (dark/light), `size`, `mark-only` |
| `<x-favicon />` | Ikon tab browser. Dipasang di `<head>` ketiga layout (public, auth, app). Membaca `public/favicon.ico`, `public/favicon.svg`, `public/apple-touch-icon.png` (180×180); berkas yang tidak ada dilewati |
| `<x-icon name="...">` | Ikon garis (gaya Lucide). Tambah ikon baru di array `$icons` |
| `<x-button>` | `variant`: `primary` (navy), `gold`, `outline`, `ghost`, `soft`, `danger`. `size`: `sm` (bawaan, untuk semua tombol), `xs` (ringkas), `lg` (±44px, setinggi input; tombol kirim halaman masuk, daftar, lupa dan reset kata sandi), `icon` (36px, 44px di layar sentuh lewat `pointer-coarse:`). Dengan `href` jadi tautan |
| `<x-input>` | Label + input + hint + pesan error otomatis. `size="sm"` (juga di `x-select` dan `x-textarea`) untuk kolom ringkas di dalam panel padat |
| `<x-textarea>` / `<x-select>` | Sama seperti `x-input` untuk area teks dan dropdown. `x-select` menerima `:options="[nilai => label]"`, `placeholder`, `value` |
| `<x-tab-list label>` + `<x-tab>` | Satu-satunya gaya tab dasbor: garis emas di bawah tab aktif. Antarhalaman: `<x-tab-nav>` (tautan, jumlah opsional; `pill-below-lg` untuk sub-menu di bawah baris tab lain). Dalam satu halaman (tahap naskah Author, bagian proses editor, ronde review): `<x-tab icon>` berupa tombol dengan `x-bind:aria-selected`. Jangan menulis `role="tab"` sendiri; halaman publik dikecualikan |
| `<x-settings-tabs active="...">` | Tab halaman Pengaturan akun: Profil, Peran dan jurnal (memakai `<x-tab-nav>`) |
| `<x-confirm-dialog />` | Dialog konfirmasi tunggal (dipasang sekali di `layouts.app`), pengganti `window.confirm()`. Dipicu atribut `data-confirm="Pesan"` pada `<form>` atau tombol submit; opsional `data-confirm-title`, `data-confirm-ok`, `data-confirm-tone="danger|gold"`. Label tombol otomatis "Ya, hapus/tolak/tarik..." dari kata pertama pesan. Fokus awal di Batal, Esc menutup. **Jangan** memakai `onsubmit="return confirm(...)"` lagi |
| `<x-alert>` | `type`: success, error, warning, info |
| `<x-badge>` | `tone`: neutral, ok, warn, bad, gold, navy. Akreditasi SINTA memakai `warn` |
| `<x-empty-state>` | Panel kosong: ikon search-x dalam lingkaran sand, judul besar, penjelasan, tautan "Jelajahi Arsip →" |
| `<x-journal-cover>` | Sampul jurnal: gambar `cover_image` bila diunggah, kalau tidak gradien hijau tua→navy dengan judul di bawah (dipakai bersama dasbor, jadi tetap navy) |
| `<x-interest-tag>` | Label satu bidang keahlian (profil dan pencarian reviewer) |
| `<x-issue-cover>` | Sampul edisi: sampul edisi (diunggah EIC di panel "Sampul edisi" pada halaman susunan edisi, juga untuk edisi terbit) → sampul jurnal → gradien. Dipakai di arsip edisi, detail edisi, edisi terbaru di beranda jurnal, dan panel pengelolaannya; detail artikel memakai urutan yang sama |
| `<x-layouts.public>` | Halaman publik: header sticky + footer `maroon-deep`. Di bawah `lg` tombol menu pindah ke kiri logo dan membuka laci maroon (gradien `maroon` ke `maroon-deep`) dari kiri yang sama dengan sidebar dasbor (ikon per menu, nama jurnal dan tautan "Ke beranda portal" di halaman jurnal, Daftar/Masuk atau Dashboard/Keluar di bawah). Di ponsel tombol Daftar dan nama di tombol profil disembunyikan dari header |
| `<x-layouts.auth>` | Login/register: halaman polos tanpa header/footer, kartu di tengah |
| `<x-auth-card>` | Kartu login/register: logo ikon, judul, slot isi, dan tombol **X di pojok kanan atas kartu** yang kembali ke beranda |
| `<x-layouts.app>` | Dasbor: sidebar navy (menu per peran) + header sticky (hanya navigasi: tombol kembali, judul, `<x-header-notifications>`, `<x-profile-menu>`) + area konten. Prop: `heading`, `title`, `back` + `back-label`; slot `actions`. Tombol kembali selalu lewat `back`: ikon panah tanpa teks di kiri judul (tooltip dan label pembaca layar "Kembali ke …"). Layout ini tidak punya slot tombol: tindakan halaman ditaruh di isi, dekat data yang diubahnya, yaitu di kepala kartu yang diubahnya (Tambah, Kirim, Edit, Tandai semua dibaca). Detail jurnal Admin Sistem memakai satu kartu "Data jurnal" seperti Pengaturan umum |
| `<x-panel>` | Kartu putih berjudul untuk tabel/daftar. Slot `actions` di kanan judul |
| varian `site-public:` (CSS) | Untuk komponen yang dipakai bersama dasbor dan halaman publik/auth: gaya di balik `site-public:` hanya berlaku di bawah `<body class="site-public">` (layout publik dan auth). Dipakai `<x-checkbox>` (emas di dasbor, maroon di publik) |
| `<x-content-tabs>` | Navigasi pengaturan jurnal: tiga grup (menu sidebar Admin Jurnal; tab grupnya hanya di bawah `lg`) lalu sub-menu halaman; kartu ringkasan hanya di halaman Umum. Isi grup (**Profil Jurnal**: Umum, Sampul, Crossref & DOI; **Situs Publik**: Halaman, Pengumuman, Tim Editorial, Sidebar; **Pengiriman Naskah**: Seksi & Jenis Naskah, Alur Publikasi, Persyaratan & Template); sub-menu menampilkan halaman di grup aktif (bergaris bawah seperti tab lain; di bawah `lg` berupa pil, aktif navy). Menu atau tab grup membuka halaman pertama grupnya. Halaman pengaturan baru masuk ke salah satu grup, bukan grup baru. Tab **Umum** menampilkan satu kartu "Pengaturan umum" berisi bagian Identitas jurnal, Akreditasi SINTA (`#akreditasi`), Konten dan kontak, dan Kebijakan yang dipisah garis (bukan kartu di dalam kartu); tombol **Edit** ada di kepala kartu itu, bukan di header halaman. Tombol tindakan halaman pengaturan ditaruh di kartu yang diubahnya |
| `<x-side-panel>` | Panel samping dari kanan untuk form (atau `readonly` untuk riwayat). Editor teks kaya (`<x-rich-editor>`) selalu diletakkan **paling bawah**: isian pendek, toggle, checkbox, dan unggahan berada di atasnya supaya tidak tersembunyi di bawah konten editor yang panjang |
| `select-chevron` (utilitas CSS) | Untuk `<select>` biasa di luar `<x-select>`: panah sendiri 2,5 langkah (10px) dari tepi kanan dan ruang kanan 9 langkah, sehingga panah tidak menempel ke border. Pakai `pl-*`, bukan `px-*`. Dipakai di filter halaman Pencarian, negara penulis di wizard, dan ikon/warna alur publikasi |
| `<x-reorder-handle :label>` | Pegangan seret (ikon grip) untuk daftar berurutan, pola Arc Reorderable List. Wadah daftar diberi `x-data="reorderList()"` (atau `<x-table reorderable>`), tiap baris `data-reorder-item`, `data-reorder-title`, dan `data-move-url` (endpoint pindah yang menerima `position`, 1 = teratas, lewat `App\Support\ListOrder`); nomor urut ditandai `data-reorder-number`. Seret pegangan untuk memindah (baris lain bergeser memberi tempat), atau fokuskan pegangan lalu panah atas/bawah. Urutan langsung disimpan lewat fetch (204); bila gagal halaman dimuat ulang. Tiap perpindahan diumumkan lewat aria-live. Daftar `x-for` tanpa `data-move-url` menerima event `reorder` `{ from, to }`. Dipakai di persyaratan, halaman Quick Menu, sidebar, tim editorial (peran dan anggota), artikel edisi, penulis di wizard, dan alur publikasi. Tidak ada lagi tombol ↑/↓ |
| `<x-no-replacement-editor :journal :submission>` | Pengganti tombol **Ganti** Section Editor bila tidak ada calon pengganti (detail naskah EIC dan daftar penugasan Admin Jurnal): ikon tanda seru berwarna `warn` yang saat ditekan membuka popover berisi syarat pengganti; Admin Jurnal dan Admin Sistem mendapat tautan ke Pengguna & Peran dan Seksi & Jenis Naskah, yang lain diminta menghubungi Admin Jurnal. Popover bawaan browser (`popover` + `x-data="anchoredPopover"`), sehingga tidak terpotong tabel atau kartu dan tertutup dengan Esc atau klik di luar |
| `<x-file-upload>` | Kolom unggah berkas dengan zona seret-lepas. Dengan `submit`, berkas yang dipilih belum terkirim sampai tombol **Unggah** (hijau, berikon centang) ditekan. Agar tidak terlupa: baris berlatar `warn-soft` bertulisan "Belum diunggah", tombol berdenyut tiga kali (`animate-pulse-ring`, mati bagi pengguna yang meminta gerak berkurang), dan browser memperingatkan bila halaman ditinggalkan atau form lain dikirim sebelum berkas diunggah. Tanpa `submit` (foto tim editorial, logo tautan, sampul pengumuman, berkas template, foto profil), berkas ikut tersimpan bersama form: baris berlatar `info-soft` bertulisan "Belum tersimpan, tekan Simpan" tanpa tanda centang, agar tidak dikira sudah terunggah. Di kedua mode, berkas gambar tampil dengan pratinjau. Semua kolom memberi `max-size` dan `accept` sesuai aturan server; tanpa `max-size` dipakai batas server 50 MB, agar berkas besar ditandai di browser dan tidak ditolak nginx/Caddy (413) tanpa pesan aplikasi. Gambar di editor teks kaya dibatasi 5 MB di browser |
| `<x-table-toolbar>` | Bilah alat tabel di dalam kartu, di bawah kepala kartu: pencarian, filter, dan label filter aktif. Tombol tambah tidak di sini |
| `<x-comment-card>` | Kartu komentar/catatan: ikon orang hitam tanpa latar, nama · peran, waktu di kanan, isi di bawah |
| `<x-copyedit-author-check>` | "Pemeriksaan author" copyediting (pola sama dengan Pemeriksaan author di tab Produksi): ringkasan Dikirim ke author · Jawaban author · Dijawab, lalu catatan Copy Editor dan komentar author. Dipasang setelah info penugasan di tab Copyediting, halaman tugas Copy Editor, dan detail naskah author; tampil setelah hasil sunting dikirim |
| `<x-stat-grid :stats>` / `<x-stat-card>` | Kartu ringkasan: label kecil kapital, angka besar. `tone`: warn/bad/ok mewarnai angka |
| `<x-status-badge :status>` | Badge status naskah dari enum `SubmissionStatus` (label dan tone satu sumber) |
| `<x-journal-status-badge :status>` | Badge status jurnal: Aktif (ok), Pending config (warn), Archived (bad) |
| `<x-due-badge :at>` | Tenggat: teks tanggal biasa, `warn` bila ≤ 3 hari, `bad` "Terlambat N hari" bila lewat |

Aturan komponen: jangan menulis ulang kelas tombol/input di view. Pakai komponen. Kalau butuh varian baru, tambahkan ke komponen.

---

## 3. Pola halaman

### Layout publik
- Header **sticky** (`sticky top-0 z-50`), latar krem, garis bawah `line`. Kiri logo, tengah menu (Beranda, Tentang, Legalitas, Akreditasi, Kontak), kanan tombol emas **Kirim Naskah**. Menu aktif diberi garis bawah.
- Footer `maroon-deep` (#4a1313, maroon-900 SIGAP) dengan garis atas putih transparan: logo terang + "BRIDA KOTA MAKASSAR" + hak cipta, kolom Kontak, garis pemisah.

### Beranda `/`
Didesain ulang 21 November 2026 atas permintaan pengguna (meninggalkan referensi lama: hero tengah, pita Jurnal Unggulan, kartu Semua Jurnal dengan dua pil navy). Arah: portal penerbit ilmiah. Sejak 30 November 2026 kepala bagian Jurnal dan Artikel terbaru memakai `<x-section-heading>`: judul besar `text-3xl sm:text-4xl font-extrabold text-maroon` berhuruf kapital (`uppercase tracking-wide`, teks aslinya tetap sentence case) rata tengah, tanpa label dan kalimat penjelas (komponennya tetap menerima `eyebrow` dan slot kalimat bila kelak dibutuhkan). Irama latar dari atas: pembuka maroon, Jurnal krem, Artikel terbaru di pita selebar layar `bg-maroon-soft` (#faeeee) bergaris atas `line` tanpa siluet, lalu footer navy. Teks langsung di atas pita memakai `text-ink-soft`, bukan `text-muted` (kontras `muted` di atas pita hanya 4,2:1). Bagian memakai "Cari jurnal" / "Semua artikel" di tengah bawah isi (sejak 27 November 2026; teks di dalam kartu tetap rata kiri), antarbagian dipisah jarak. **Pembuka**: judul "Sistem Informasi Publikasi Ilmiah Daerah", satu kalimat, kolom cari yang langsung mengirim ke `/cari?type=artikel`, semuanya rata tengah (sejak 23 November 2026), tanpa kartu angka portal. Pembuka setinggi satu layar dikurangi header (`min-h-hero`, sejak 25 November 2026) dengan isi di tengah (judul `max-w-5xl`, kalimat dan kolom cari `max-w-4xl`) dan tautan "Lihat jurnal" berpanah memantul di bawahnya yang menggulir halus ke `#jurnal`. Pembuka berlatar gradien `maroon` (#7a2222) ke `maroon-dark` (#661b1b) dengan teks putih, kolom cari putih, dan tombol Cari putih bertulisan maroon (`variant="light"`). Siluet latar: berkas `public/images/hero-siluet.svg` atau `.png` (sejak 27 November 2026 siluet bertema jurnal buatan sendiri: buku, toga, buku terbuka, mikroskop, labu ukur, globe, dan pena bulu; dirender `<x-silhouette>`) tampil di dasar pembuka sebagai bayangan gelap (`brightness-0`, transparan 25%) di belakang isi; tanpa berkas, pembuka polos. Tanpa garis pemisah antara pembuka dan bagian Jurnal. **Jurnal** (sejak 27 November 2026): kartu putih langsung di bawah judul bagian tanpa garis pemisah, tanpa carousel agar semua jurnal terlihat sekaligus; dua kolom di layar `lg` ke atas (satu kolom di bawahnya); kartu selebar bagian bila jurnalnya hanya satu (sejak 30 November 2026), dan baris yang tidak penuh berada di tengah (`flex flex-wrap justify-center`). Tiap kartu berisi sampul `lg` (di atas isi pada ponsel), penanda Unggulan dan badge SINTA di atas nama, nama, deskripsi empat baris, ISSN dan label edisi terbaru, lalu tombol "Lihat jurnal" (`maroon`) dan "Terbitan terbaru" (`outline`, hanya bila ada edisi terbit); unggulan lebih dulu, tanpa bagian terpisah. **Artikel terbaru**: satu jurnal per tampilan (`PublicCatalog::latestArticlesByJournal`, 3 artikel per jurnal, jurnal tanpa artikel dilewati, terbitan terbaru lebih dulu). Carousel tanpa garis atas dan bawah, baris judulnya berisi nama jurnal, tautan "Lihat arsip edisi →" (ke arsip edisi jurnal itu), penanda `1 / N`, dan tombol ikon outline kiri/kanan yang berputar antarjurnal (juga tombol panah keyboard). Isi: paling banyak tiga kartu sejajar di layar `md` ke atas; lebar kartu tetap sepertiga bagian, dua artikel berada di tengah, dan satu artikel selebar bagian dengan cuplikan abstrak lebih panjang. Tiap kartu berisi edisi (`eyebrow`), judul, penulis, cuplikan abstrak tiga baris, dan tanggal terbit. Tanpa JavaScript hanya jurnal pertama yang tampil.

### Pita jurnal (semua halaman publik jurnal)
`<x-journal-banner>` (sejak 27 November 2026; maroon sejak 30 November 2026): gradien `maroon-deep` → `maroon` tanpa cahaya emas, dan `<x-silhouette>` di kanan bawah yang memudar ke arah judul. Sampul, garis putih transparan, dan nama jurnal berwarna putih di atasnya. Di bawah `sm` sampul disembunyikan, pita setinggi judul, dan siluet lebih samar.

### Pencarian `/cari`
Breadcrumb → judul tengah → kolom cari (ikon kaca pembesar, tombol Cari navy) → tiga tab (Jurnal / Artikel / Penulis; aktif = navy) → hasil. Hasil jurnal: kartu sampul + info + tombol "Lihat Jurnal". Jika kosong: `<x-empty-state>`. Filter artikel (Jurnal, Tahun terbit) di panel `sand`. Urutan: dropdown "Urutkan berdasarkan".

### Kartu artikel (beranda dan hasil pencarian)
Baris atas: nama jurnal (emas, kecil) kiri, "Diterbitkan 14 Sep 2026" kanan. Judul `text-lg font-bold`. Penerbit. Tautan edisi (biru). Cuplikan abstrak. Baris bawah: DOI kiri, tombol **Unduh PDF** dan **Kutip** (outline) kanan.

### Auth (login/register)
Tanpa header/footer. Aksen maroon senada halaman publik (sejak 30 November 2026): `<body class="site-public">`, cahaya latar `maroon-soft`, tombol kirim `variant="maroon"`, tautan `font-bold text-maroon` (tautan di dalam kalimat, mis. Kebijakan Privasi, bergaris bawah), checkbox maroon lewat varian `site-public:`. Latar krem, kartu putih `max-w-md` di tengah (register memakai `<x-auth-card wide>` = `max-w-3xl` dengan formulir dua kolom di layar `sm` ke atas supaya tidak perlu digulir: Nama | Email, Afiliasi selebar kartu, Password | Konfirmasi). Tombol kirim `size="lg"` selebar kartu. Tombol **X berada di dalam kartu, pojok kanan atas**, mengarah ke `/`. Logo ikon, judul "Masuk ke OJS BRIDA", form, tombol maroon penuh, tautan maroon "Buat akun". Halaman persetujuan Kebijakan Privasi memakai `<x-layouts.auth fit>` + `<x-auth-card width="2xl" fit>` (`max-w-2xl`): padding halaman `py-6`, kartu dibatasi setinggi layar dengan logo, jarak judul, dan padding yang lebih rapat, baris "Berlaku sejak" di bawah subjudul, tombol "Tidak setuju, keluar" sebaris dengan "Setuju dan lanjutkan", dan hanya kotak isi kebijakan yang digulir, halamannya tidak. Pakai `<x-auth-card>`, jangan membuat kartu sendiri.

**Verifikasi email** (`auth/verify-email`, rute `verification.notice`): setelah mendaftar, pengguna diarahkan ke kartu "Verifikasi email Anda" dengan alamat email tujuan, tombol penuh "Kirim ulang tautan verifikasi", dan tautan teks "Keluar". Semua area login (middleware `verified`) mengarahkan akun yang belum terverifikasi ke halaman ini.

### Wizard Kirim Naskah (Author, Fase 4)
Layout dasbor + stepper horizontal 6 langkah: **Pilih Jurnal (0) → Persyaratan (1) → Upload Submission (2) → Masukkan Metadata (3) → Konfirmasi (4) → Selanjutnya (5)**. Langkah selesai = lingkaran centang + garis emas, aktif = lingkaran emas bernomor, belum = abu. Nama jurnal terpilih di bawah stepper. Isi dalam panel putih. Footer aksi: **Back** (outline) kiri, **Save and Continue** (emas) kanan; tombol dinonaktifkan sampai syarat terpenuhi (checklist persyaratan wajib dicentang). Langkah terakhir: ringkasan dengan badge "Siap dikirim", lalu "Finish Submission". Layar sukses menampilkan Submission ID (BR-xxxx), bagian "Apa yang terjadi selanjutnya?", tombol "Ke Naskah Saya".

Di langkah **Masukkan Metadata**, mengubah daftar penulis memuat ulang halaman tetapi isian metadata yang belum disimpan tetap tampil: form di panel Penulis (`data-carry-form="metadata-form"`) ikut mengirimnya dan server mengembalikannya sebagai old input, tanpa menyimpan ke database (penyimpanan tetap lewat **Save and Continue**). Meninggalkan halaman dengan isian yang berbeda dari yang tersimpan (`data-saved` pada form) memunculkan peringatan browser.

**Anonimitas penulis (double blind).** Aplikasi tidak membersihkan isi berkas. Tiga pengaman: (1) panduan menghapus identitas (`author/partials/anonymity-guide`, kotak kuning `role="note"`) di langkah Upload Submission dan form revisi, ditambah peringatan pada berkas tanda perubahan dan balasan untuk reviewer; (2) reviewer melihat dan mengunduh berkas dengan nama netral, mis. "Naskah utama BR-12.docx" (`SubmissionFile::reviewerName`), sedangkan author dan editor tetap melihat nama asli; (3) kotak centang wajib "sudah memeriksa" pada modal **Teruskan ke review** (EIC) dan pada **Periksa revisi** bila memilih review ulang (Section Editor), divalidasi juga di server. Berkas pendukung bawaannya tersembunyi dari reviewer; EIC bisa mencentang yang diteruskan di **Teruskan ke review**, Section Editor di **Periksa revisi** (review ulang, hanya berkas pendukung revisi itu). Pilihannya berada dalam kotak bergaris tersendiri, terpisah dari centang pemeriksaan identitas. Di daftar berkas naskah tampil badge Terlihat/Tidak terlihat reviewer, dan Section Editor bisa menyembunyikan lagi selama naskah dalam review (tidak bisa menampilkan ulang). Reviewer melihatnya sebagai "Berkas pendukung 1 BR-12.xlsx", bernomor tetap.

**Kembalikan untuk diperbaiki (screening).** Tombol keputusan screening berada di kanan kartu dengan urutan Tolak naskah, Kembalikan untuk diperbaiki, Teruskan ke review (aksi utama paling kanan; di bawah `xl` turun ke baris sendiri tetap rata kanan, di ponsel ditumpuk selebar kartu dengan aksi utama di atas). Selain **Teruskan ke review** dan **Tolak naskah**, EIC bisa mengembalikan naskah dengan catatan wajib untuk author (status "Perlu perbaikan berkas", tanpa tenggat). Halaman Screening menampilkannya di panel "Menunggu perbaikan author", dan naskah yang sudah dikirim ulang berbadge "Dikirim ulang"; detail naskah memuat "Riwayat pengembalian". Selama menunggu, EIC hanya bisa menolak. Author melihat kartu "Perbaiki berkas lalu kirim ulang" di detail naskah (`author/partials/fix-panel`): catatan editor, panduan anonimitas, ganti naskah utama, tambah atau hapus berkas pendukung (berkas lama dihapus), lalu **Kirim ulang** yang aktif setelah ada perubahan berkas. Metadata dan penulis tidak berubah. Halaman Naskah author bisa disaring menurut jurnal (hanya jurnal yang memuat naskahnya; `?jurnal=slug`), status, dan kata kunci. Kartu **Perlu Revisi** di halaman Naskah menghitung revisi dan naskah yang dikembalikan; kliknya memakai filter "Perlu revisi atau perbaikan" (`status=perlu_revisi`).

**Periksa revisi (Section Editor).** Kartunya hanya menyebut revisi yang menunggu (nomor, tingkat, waktu kirim) dengan tombol **Lihat revisi & komentar** menuju tab ronde; balasan author dan berkas dibaca di kartu "Revisi naskah" di sana. Bila revisi diminta sebelum ada ronde review, kartu itu tidak ada, sehingga balasan utuh dan berkas tampil di kartu Periksa revisi.

**Detail edisi (EIC).** Kartu "Ringkasan edisi" (status, judul, jumlah artikel, tanggal) dengan tombol Ubah data, Jadwalkan terbit atau Batalkan jadwal (garis tepi), dan **Terbitkan sekarang** sebagai satu-satunya tombol emas. Tambah artikel bergaya garis tepi. Bilah **Simpan halaman** (navy, latar `warn-soft`) tampil hanya bila nomor halaman berbeda dari yang tersimpan (`x-data="unsavedForm"` + `data-saved`), dengan Batal dan peringatan browser bila halaman ditinggalkan.

**Balasan author di halaman reviewer.** Pada ronde ulang, panel "Balasan author" berada di bawah daftar berkas dan di atas kartu review (dibaca sebelum menilai); tingginya dibatasi dan bisa digulir.

**Metadata di halaman reviewer.** Satu kartu "Metadata" selebar halaman, bergaya sama dengan sisi editorial: kelompok Seksi, Jenis naskah, Tenggat review, lalu Judul, Subjudul, Abstrak, Kata kunci. Tanpa data author dan komentar untuk editor (double blind).

### Dasbor (sidebar navy)
- Sidebar kiri 256px (`w-64`), navy. Antrean tiap peran menjadi menu sendiri di sidebar (EIC: Screening, Menunggu Keputusan, Copyediting, Semua naskah, Edisi; Section Editor: Semua naskah, Copyediting, Production; Reviewer: Undangan, Berjalan, Riwayat; Copy Editor: Penugasan, Selesai) dengan angka antrean (`App\Support\NavigationCounts`; saat ciut menjadi titik emas), dan judul header mengikuti menunya. Baris tab antrean (`x-*-tabs`) hanya tampil di bawah `lg`, tempat sidebar tersembunyi; kartu ringkasannya tetap di semua lebar. Menu kerja di atas; **Pengaturan** menempel di dasar sidebar, dipisahkan garis (item `pinned` dari `App\Support\Navigation`, dirender `<x-sidebar-item>`). Di `lg` ke atas bisa diciutkan menjadi deretan ikon 72px (`w-18`) lewat tombol ikon di samping logo pada bagian atas sidebar (tooltip "Persempit menu" / "Lebarkan menu"; saat ciut tombolnya berada di bawah logo): label menjadi `sr-only` dengan tooltip `title`, Pilihan disimpan di `localStorage` (`sidebar`) dan dipasang sebagai `data-sidebar="collapsed"` di `<html>` oleh skrip di `<head>` sebelum halaman digambar; gaya ciut memakai varian `lg:sidebar-collapsed:*`. Di bawah `lg` sidebar tetap laci penuh. Atas: logo. Di bawahnya menu (ikon + label; aktif = latar putih teks navy). Notifikasi, profil, dan Keluar tidak ada di sidebar.
- Header, kanan: **lonceng notifikasi** (angka belum dibaca, maks. "99+"; membuka **panel** berisi 5 notifikasi terbaru, "Tandai semua dibaca", dan "Lihat semua notifikasi"; membuka panel tidak menandai dibaca, mengklik notifikasi menandai dan menuju tujuannya; tutup dengan Esc, klik di luar, atau lonceng lagi; di ponsel panel selebar layar di bawah header; di halaman Notifikasi lonceng hanya tautan berlatar `gold-soft`) dan **menu profil** (avatar; mulai `md` disertai nama peran aktif). Menu profil diawali nama, email, dan peran, lalu **pemilih jurnal & peran** (pengguna multi-peran), Pengaturan akun, Ke beranda publik, dan Keluar. Header tidak memuat tombol tindakan halaman.
- Di bawah judul header, nama jurnal peran aktif (kecuali Author dan Admin Sistem) menaut ke halaman publik jurnal itu di **tab baru** (ikon `external-link`, bergaris bawah saat disorot); jurnal yang belum aktif atau diarsipkan tampil sebagai teks biasa.
- Header dasbor bertinggi tetap `h-18`; bilah berkas naskah menempel tepat di bawahnya (`top-18`) tanpa celah.
- Konten: judul halaman `font-bold` di header, `text-2xl` satu baris mulai `sm`; di ponsel `text-lg` dan boleh dua baris (tinggi header tetap `h-18`); tombol aksi emas di kanan kepala kartu.
- **Tabel berpencarian atau berfilter** berada dalam satu `<x-panel title>`: kepala kartu (judul tabel, tombol Tambah/Kirim di slot `actions`), lalu `<x-table-toolbar>` (formulir `data-auto-submit` dan `<x-filter-chips class="mt-3">`), tabel atau keadaan kosong, dan paginasi di dasar kartu. Kartu ringkasan dan tab tetap di luar kartu.
- **Kartu ringkasan**: 3 sampai 4 kartu putih, label kecil huruf kapital `text-xs text-muted`, angka `text-3xl font-bold`. Jangan dekorasi tambahan.
- **Tabel**: kepala `sand` huruf kapital kecil, baris dengan hover tipis, kolom aksi ikon outline kecil, status = `<x-badge>`, paginasi "Showing 1-6 of 112" kiri + nomor halaman kanan (aktif = emas).
- Pencarian + filter di atas tabel dalam satu panel putih. Aksi massal di panel `sand`.
- Menu yang halamannya belum dibangun tampil abu-abu bertanda "segera".
- **Halaman daftar admin** (Jurnal, Pengguna): kartu ringkasan (opsional) → panel putih berisi kolom cari + tombol Filter (membuka panel filter, tombol berisi jumlah filter aktif) → bilah massal di panel `sand` ("Dipilih: N jurnal", menu Tindakan Massal, Ekspor CSV) → tabel → baris bawah "Menampilkan 1–10 dari N" + paginasi.
- **Aksi baris** berupa tombol ikon persegi (`h-8 w-8`, border `line-strong`) dengan `title` dan `aria-label`: ubah (`pen-line`), lihat publik (`external-link`). Jangan memakai dropdown di dalam tabel yang punya `overflow-x-auto`, karena menu akan terpotong.
- **Aksi hapus dan nonaktif selalu berupa tombol ikon**: `<x-button variant="outline" size="icon">` dengan `title` dan `aria-label`. Hapus = ikon `trash` merah (`text-bad`), Nonaktifkan = ikon `ban` (`text-warn`), Aktifkan = ikon `check-circle` (`text-ok`). Hapus dan Nonaktifkan **wajib** memakai `data-confirm` pada form (Nonaktifkan dengan `data-confirm-tone="gold"`); Aktifkan tidak perlu konfirmasi. Aksi teks kecil (`x-text-action`, `text-xs font-semibold`) hanya untuk Setujui (hijau) dan Tolak (merah) permintaan peran; Tolak tetap memakai `data-confirm`.
- **Aksi yang pasti ditolak tampil terkunci, bukan disembunyikan**: bila aturan backend melarang aksi (Admin Sistem menonaktifkan akunnya sendiri, mencabut atau menonaktifkan peran Admin Sistem miliknya, atau Admin Sistem aktif terakhir), tombol ikon tampil `disabled` tanpa form, sakelar terkunci, dan alasannya ditulis di samping dengan ikon `lock` (`text-xs text-muted`) serta di `title` pembungkusnya. Alasan diambil dari `RoleAssignmentService::accountDeactivationBlocker` / `systemAdminRoleBlocker`, yaitu aturan yang sama dengan guard saat menyimpan, jadi pesannya identik. Sakelar terkunci di form dibarengi `<input type="hidden">` berisi nilai sekarang karena kontrol nonaktif tidak ikut terkirim.
- Form panjang dipecah dalam beberapa `<x-panel>` bertajuk (Identitas, Konten, Kebijakan, Status), tombol simpan emas di kanan bawah halaman.

### Rancangan dasbor per peran (disusun asisten, mengikuti pola di atas)

| Peran | Menu | Kartu ringkasan | Daftar utama |
|---|---|---|---|
| Admin Sistem | Dasbor, Jurnal, Pengguna, Halaman Portal, Peran, Pengaturan | Total Jurnal, Pengguna Aktif, Submisi Tertunda, Artikel Terbit | Tabel Direktori Jurnal Global (referensi ada) |
| Admin Jurnal | Profil Jurnal, Situs Publik, Pengiriman Naskah, Naskah, Tenggat Tahap, Pengguna & Peran | Permintaan peran pending, Naskah aktif, Terlambat, Pengguna aktif | Permintaan peran menunggu persetujuan |
| EIC | Screening, Menunggu Keputusan, Copyediting, Semua naskah, Edisi | Menunggu screening, Menunggu penugasan, Menunggu keputusan, Terlambat | Antrean naskah + sisa waktu tenggat |
| Section Editor | Semua naskah, Copyediting, Production | Naskah saya, Perlu reviewer, Perlu evaluasi, Terlambat | Naskah yang ditugaskan |
| Reviewer | Undangan, Berjalan, Riwayat | Undangan menunggu, Review berjalan, Selesai, Mendekati tenggat | Undangan dan review aktif |
| Copy Editor | Penugasan, Selesai | Ditugaskan, Dikerjakan, Selesai, Terlambat | Daftar penugasan |
| Author | **Kirim Naskah, Naskah Saya, Notifikasi** (referensi ada) | Total naskah, Dalam review, Perlu revisi, Terbit | Naskah terbaru + tombol Kirim Naskah |

Semua peran: Notifikasi (panel lonceng di header dan halaman Notifikasi) dan Pengaturan (Profil, Kata sandi, Daftar peran; menu samping dan menu profil). Judul notifikasi bertaut ke `notifications.open`, yang menandai notifikasi dibaca lalu mengarahkan ke tujuannya; tombol "Tandai dibaca" tetap ada untuk menandai tanpa membuka.

**Beban kerja saat memilih** (`App\Support\Workload`, hitungan sama dengan angka milik orang itu, per jurnal, hanya jumlah): pilihan Section Editor (Teruskan ke review, Ganti di detail naskah dan di penugasan Admin Jurnal) berakhiran "· n naskah aktif"; Copy Editor "· n tugas berjalan"; saran dan hasil cari reviewer memuat "n review berjalan · n undangan menunggu". Tetap select biasa (reviewer tetap berpencarian).

**Profil (Pengaturan).** Satu kartu berkepala foto, nama, dan email dengan tombol Edit (satu-satunya tombol emas), lalu Afiliasi, Negara, ORCID, Bidang keahlian, dan Biografi sebagai baris bergaris pemisah (`<x-detail-item row>`: label kiri selebar tetap, isi kanan; urutan Afiliasi, Negara dan ORCID berdampingan mulai `lg`, Bidang keahlian, Biografi, selain pasangan itu selebar kartu; kosong = "Belum diisi"); di bawahnya satu baris Password dengan tombol "Ubah password" bergaris tepi. Bidang keahlian (`User::interestTags()`, label `<x-interest-tag>`) juga tampil di saran dan hasil cari reviewer pada halaman Section Editor.

**Seksi & Jenis Naskah.** Kolom Aksi seksi: ikon anggota (`users`), ubah, hapus. Ikon anggota membuka panel samping "Section Editor: {seksi}" (tambah dari Section Editor aktif jurnal, lepas dengan konfirmasi tanpa mencabut peran; tiap tindakan tersimpan langsung dan panel terbuka lagi), seperti Staf jurnal di Admin Sistem. Panel langsung terbuka setelah seksi baru ditambahkan. Modal ubah seksi hanya nama, deskripsi, dan status.

### Status naskah → badge

| Status | Label | Tone |
|---|---|---|
| draft | Draft | neutral |
| submitted | Submitted | ok |
| in_review | Dalam review | gold |
| awaiting_decision | Menunggu keputusan | gold |
| revision_required | Perlu revisi | warn |
| returned_for_fix | Perlu perbaikan berkas | warn |
| revision_submitted | Revisi dikirim | gold |
| in_copyediting, in_production, scheduled | Copyediting / Produksi / Terjadwal | navy |
| published | Terbit | ok |
| rejected, desk_rejected | Ditolak | bad |
| withdrawn | Ditarik | neutral |

Tenggat: sisa waktu normal = teks biasa, ≤ 3 hari = badge `warn`, lewat tenggat = badge `bad` "Terlambat".

---

## 4. Tulisan (copy)

- Bahasa Indonesia, sentence case, kalimat aktif. Istilah baku jurnal boleh Inggris bila memang dipakai di referensi (Submission ID, Section, Manuscript Type, Save and Continue, Finish Submission, Back).
- Tombol menyebut hasilnya: "Simpan perubahan", "Kirim naskah", bukan "Submit".
- Nama aksi sama di seluruh alur: tombol "Kirim naskah" → notifikasi "Naskah dikirim".
- Kondisi kosong memberi arah: apa yang terjadi dan langkah berikutnya. Contoh: "Belum ada jurnal yang sesuai. Coba ubah kata kunci Anda agar pencarian lebih luas."
- Error menyebut masalah dan cara memperbaiki, tanpa minta maaf dan tanpa kalimat samar.
- Jangan menulis konten hukum/akreditasi karangan sendiri. Biarkan placeholder jelas sampai pengguna menyediakan isi.

---

## 5. Kualitas minimum

- Responsif sampai lebar ponsel. Menu publik jadi laci maroon (bentuknya sama dengan sidebar dasbor) di bawah `lg`. Sidebar dasbor jadi laci.
- Fokus keyboard terlihat (`focus-visible:ring-gold/50` sudah ada di tombol/input).
- Kontras teks memenuhi WCAG AA (4,5:1). Jangan menaruh teks `muted` di atas `sand` atau `line` (bilah bawah tabel dan lingkaran langkah memakai `ink-soft`). Emas muda `gold` hanya untuk latar, garis, dan ikon (3,0:1 di krem); tautan dan teks emas memakai `gold-dark`.
- **Dasbor**: gerak hanya untuk menjawab aksi pengguna (buka menu, modal, panel samping, konfirmasi). Tanpa animasi masuk dekoratif, karena staf membuka halaman yang sama berulang kali.
- **Halaman publik** (permintaan pengguna, 21 November 2026) memakai gerak secukupnya dengan alat yang sama:
  - Bagian di atas layar memudar naik saat dibuka: `animate-fade-up motion-reduce:animate-none`, jeda bertahap lewat `style="animation-delay: …"`.
  - Bagian di bawahnya muncul saat digulir: atribut `data-reveal`, opsional `style="--reveal-delay: …"`. Jeda bertahap dibatasi (`min($loop->index, 3–5)`) supaya tidak terlalu banyak elemen bergerak sekaligus. `x-journal-sidebar`, `x-journal-link-group` (prop `delay`), dan `x-article-card` sudah memasangnya.
  - Carousel beranda: `.slide-in` dengan `--slide-dir` dan `--i`.
  - Panel tab memudar saat dipilih: `x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-1"` (hanya masuk).
  - Sampul dan kartu yang bisa diklik naik sedikit saat disorot (`motion-safe:group-hover:-translate-y-1`).
  - **Halaman baca** (artikel, halaman jurnal, detail pengumuman, halaman portal): judul dan isi utama langsung tampil tanpa animasi masuk demi kenyamanan membaca dan LCP; hanya bagian pendukung (sidebar, kutip, artikel terkait, tabel akreditasi) yang memakai `data-reveal`.
  - `data-reveal` dipasang di pembungkus, bukan di elemen yang punya transisi hover sendiri (aturan `transition`-nya akan tertimpa).
- Semua gerak mati bila pengguna memilih "kurangi gerak"; tanpa JavaScript semua isi tetap terlihat.
- Teks yang dimasukkan pengguna selalu di-escape (`{{ }}`), jangan `{!! !!}` kecuali konten HTML yang sudah disanitasi.
- Semua form memakai `@csrf` dan menampilkan error per kolom lewat `<x-input>`.

---

## 6. Checklist sebelum menyerahkan halaman baru

1. Memakai komponen yang ada, bukan kelas tombol/input baru?
2. Warna, ukuran font kecil, nada teks, dan bayangan hanya dari token (tanpa `text-[...]`, `shadow-[...]`, `text-ink/80`)? Satu tombol emas dominan?
3. Skala font sesuai tabel tipografi? Tidak ada judul yang lebih besar dari H1 halaman?
4. Ada keadaan kosong, error, dan loading yang bermakna?
5. Terlihat benar di lebar ±390px dan ±1440px?
6. Teks menggunakan sentence case dan bahasa Indonesia?