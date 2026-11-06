<?php
// JournalProvisioner.php
namespace App\Services;

use App\Enums\DeadlineStage;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;

class JournalProvisioner
{
    private const SECTIONS = ['Artikel'];

    private const MANUSCRIPT_TYPES = ['Artikel Riset', 'Studi Kasus', 'Artikel Ulasan'];

    /** Halaman Quick Menu. Nonaktif sampai Admin Jurnal mengisi kontennya. */
    private const PAGES = [
        'author-guidelines'  => 'Author Guidelines',
        'focus-scope'        => 'Focus & Scope',
        'editorial-board'    => 'Editorial Board',
        'reviewers'          => 'Reviewers',
        'open-access-policy' => 'Open Access Policy',
        'publication-ethics' => 'Publication Ethics',
        'plagiarism-check'   => 'Plagiarism Check',
    ];

    private const REQUIREMENTS = [
        'Naskah belum pernah diterbitkan sebelumnya dan tidak sedang dipertimbangkan untuk diterbitkan di jurnal lain (atau penjelasan telah diberikan pada kolom Komentar untuk Editor).',
        'Berkas naskah menggunakan format OpenOffice, Microsoft Word, atau RTF.',
        'Jika tersedia, URL untuk referensi telah dicantumkan.',
        'Teks menggunakan spasi tunggal, ukuran huruf 12 poin, menggunakan huruf miring (bukan garis bawah, kecuali untuk alamat URL), serta semua ilustrasi, gambar, dan tabel ditempatkan di dalam teks pada bagian yang sesuai, bukan di akhir naskah.',
        'Naskah mengikuti persyaratan gaya penulisan dan bibliografi yang ditetapkan dalam Panduan Penulis (Author Guidelines).',
    ];

    public function provision(Journal $journal): void
    {
        DB::transaction(function () use ($journal) {
            foreach (self::SECTIONS as $name) {
                DB::table('sections')->updateOrInsert(
                    ['journal_id' => $journal->id, 'name' => $name],
                    ['is_active' => true]
                );
            }

            foreach (self::MANUSCRIPT_TYPES as $name) {
                DB::table('manuscript_types')->updateOrInsert(
                    ['journal_id' => $journal->id, 'name' => $name],
                    ['is_active' => true]
                );
            }

            foreach (DeadlineStage::cases() as $stage) {
                DB::table('journal_stage_deadlines')->updateOrInsert(
                    ['journal_id' => $journal->id, 'stage' => $stage->value],
                    [
                        'duration_days'               => $stage->defaultDays(),
                        'reminder_days_before'        => 3,
                        'overdue_reminder_every_days' => 2,
                        'max_extension_days'          => 14,
                        'is_active'                   => true,
                        'created_at'                  => now(),
                        'updated_at'                  => now(),
                    ]
                );
            }

            if (! DB::table('journal_submission_requirements')->where('journal_id', $journal->id)->exists()) {
                foreach (self::REQUIREMENTS as $i => $text) {
                    DB::table('journal_submission_requirements')->insert([
                        'journal_id'  => $journal->id,
                        'content'     => $text,
                        'is_required' => true,
                        'sort_order'  => $i + 1,
                        'is_active'   => true,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }
            }

            $order = 1;
            foreach (self::PAGES as $slug => $title) {
                DB::table('journal_pages')->updateOrInsert(
                    ['journal_id' => $journal->id, 'slug' => $slug],
                    [
                        'title'      => $title,
                        'sort_order' => $order++,
                        'is_active'  => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }
}