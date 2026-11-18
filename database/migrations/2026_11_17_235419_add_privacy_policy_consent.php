<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Halaman portal Kebijakan Privasi (nonaktif, berisi draf yang harus diperiksa dan disahkan sebelum diaktifkan),
     * site_pages.effective_at (versi kebijakan yang wajib disetujui), dan users.privacy_accepted_at (bukti persetujuan).
     */
    public function up(): void
    {
        Schema::table('site_pages', function (Blueprint $table) {
            $table->timestamp('effective_at')->nullable()->after('is_active');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('privacy_accepted_at')->nullable()->after('email_verified_at');
        });

        DB::table('site_pages')->insertOrIgnore([
            'slug'       => 'kebijakan-privasi',
            'title'      => 'Kebijakan Privasi',
            'content'    => $this->draft(),
            'is_active'  => false,
            'sort_order' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('site_pages')->where('slug', 'kebijakan-privasi')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('privacy_accepted_at');
        });

        Schema::table('site_pages', function (Blueprint $table) {
            $table->dropColumn('effective_at');
        });
    }

    /** Draf awal mengacu UU No. 27 Tahun 2022 (PDP). Teks dalam [kurung siku] wajib dilengkapi BRIDA. */
    private function draft(): string
    {
        return <<<'HTML'
<p><strong>DRAF, belum berlaku.</strong> Teks dalam [kurung siku] wajib dilengkapi dan seluruh isi diperiksa pihak BRIDA Kota Makassar sebelum halaman ini diaktifkan.</p>
<p>Kebijakan ini menjelaskan bagaimana Badan Riset dan Inovasi Daerah (BRIDA) Kota Makassar, selaku pengelola portal jurnal OJS BRIDA, memproses data pribadi Anda sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
<h2>1. Pengendali data</h2>
<p>Pengendali data pribadi adalah BRIDA Kota Makassar, Jl. Ahmad Yani No 2, Kecamatan Ujung Pandang, Kota Makassar. Pertanyaan dan permintaan terkait data pribadi dapat dikirim ke Pejabat Pelindungan Data Pribadi: [nama atau jabatan], [alamat email].</p>
<h2>2. Data yang kami kumpulkan</h2>
<ul>
<li><strong>Akun:</strong> nama, alamat email, kata sandi (tersimpan dalam bentuk terenkripsi satu arah), afiliasi, dan foto profil bila diunggah.</li>
<li><strong>Naskah dan kontributor:</strong> judul, abstrak, berkas naskah, serta nama, email, afiliasi, negara, dan ORCID penulis dan co-author.</li>
<li><strong>Proses editorial:</strong> review, komentar, keputusan, dan riwayat tindakan pada naskah.</li>
<li><strong>Teknis:</strong> waktu login terakhir dan data sesi yang diperlukan agar Anda tetap masuk.</li>
</ul>
<h2>3. Tujuan dan dasar pemrosesan</h2>
<ul>
<li>Membuat dan mengelola akun serta peran Anda di jurnal, berdasarkan persetujuan Anda saat mendaftar.</li>
<li>Menjalankan pengiriman naskah, peer review, penyuntingan, dan penerbitan, sebagai pelaksanaan tugas BRIDA dalam penyebarluasan hasil riset.</li>
<li>Mengirim pemberitahuan terkait tugas dan naskah Anda melalui aplikasi dan email.</li>
<li>Menerbitkan artikel beserta nama, afiliasi, dan ORCID penulis, serta mendaftarkan DOI artikel.</li>
</ul>
<h2>4. Pihak yang menerima data</h2>
<ul>
<li><strong>Pengelola jurnal</strong> (Editor in Chief, Section Editor, Copy Editor, Admin Jurnal) sesuai perannya. Identitas penulis dan reviewer saling disembunyikan selama review (double blind).</li>
<li><strong>Crossref</strong> (Amerika Serikat): menerima judul, nama penulis, afiliasi, dan ORCID artikel terbit untuk pendaftaran DOI.</li>
<li><strong>Penyedia layanan komputasi awan dan email</strong>: [nama penyedia dan lokasi pusat data], hanya untuk menyimpan data dan mengirim email atas nama BRIDA.</li>
<li>Artikel terbit bersifat terbuka (open access) dan dapat dibaca serta diindeks oleh siapa saja.</li>
</ul>
<h2>5. Masa penyimpanan</h2>
<p>Data akun disimpan selama akun aktif dan [jangka waktu] setelah akun dinonaktifkan. Naskah yang tidak diterbitkan disimpan [jangka waktu]. Draf naskah yang lama tidak disentuh dihapus otomatis setelah pemberitahuan. Artikel terbit beserta nama penulisnya disimpan secara permanen sebagai catatan ilmiah.</p>
<h2>6. Hak Anda</h2>
<p>Anda berhak meminta akses, salinan, perbaikan, dan penghapusan data pribadi Anda, menarik persetujuan, serta mengajukan keberatan atas pemrosesan. Sebagian data dapat diubah sendiri di menu Pengaturan; permintaan lain dikirim ke Pejabat Pelindungan Data Pribadi di atas dan dijawab paling lambat [jangka waktu]. Penghapusan tidak berlaku untuk nama penulis pada artikel yang sudah terbit.</p>
<h2>7. Keamanan dan insiden</h2>
<p>Kami membatasi akses data sesuai peran, menyimpan kata sandi terenkripsi, dan memakai koneksi terenkripsi. Bila terjadi kegagalan pelindungan data pribadi, kami memberi tahu Anda dan lembaga yang berwenang paling lambat 3 × 24 jam.</p>
<h2>8. Perubahan kebijakan</h2>
<p>Kebijakan ini dapat diperbarui. Bila perubahannya penting, Anda akan diminta membaca dan menyetujui kebijakan yang baru saat masuk berikutnya. Tanggal berlaku tercantum di halaman ini.</p>
HTML;
    }
};
