<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Models\Journal;
use App\Models\PublicationFlowStep;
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
        'about'              => 'About',
    ];

    /** Peran tim editorial bawaan; Admin Jurnal bisa menambah dan mengubahnya. */
    private const EDITORIAL_ROLES = [
        'Editor in Chief', 'Managing Editor', 'Section Editor', 'Editorial Board', 'Reviewer', 'Copy Editor',
    ];

    private const REQUIREMENTS = [
        'Naskah belum pernah diterbitkan sebelumnya dan tidak sedang dipertimbangkan untuk diterbitkan di jurnal lain (atau penjelasan telah diberikan pada kolom Komentar untuk Editor).',
        'Berkas naskah menggunakan format OpenOffice, Microsoft Word, atau RTF.',
        'Jika tersedia, URL untuk referensi telah dicantumkan.',
        'Teks menggunakan spasi tunggal, ukuran huruf 12 poin, menggunakan huruf miring (bukan garis bawah, kecuali untuk alamat URL), serta semua ilustrasi, gambar, dan tabel ditempatkan di dalam teks pada bagian yang sesuai, bukan di akhir naskah.',
        'Naskah mengikuti persyaratan gaya penulisan dan bibliografi yang ditetapkan dalam Panduan Penulis (Author Guidelines).',
    ];

    /** Alamat (slug) halaman Quick Menu standar. */
    public static function standardSlugs(): array
    {
        return array_keys(self::PAGES);
    }

    /** Membekali jurnal baru dengan data bawaan. Aman dijalankan ulang. */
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

            $this->ensurePages($journal);
            $this->ensureEditorialRoles($journal);
            $this->resetPublicationFlow($journal, onlyIfEmpty: true);
        });
    }

    /** Mengisi (atau memulihkan) alur publikasi bawaan. Dengan onlyIfEmpty, langkah yang sudah ada tidak disentuh. */
    public function resetPublicationFlow(Journal $journal, bool $onlyIfEmpty = false): void
    {
        $exists = DB::table('publication_flow_steps')->where('journal_id', $journal->id)->exists();

        if ($onlyIfEmpty && $exists) {
            return;
        }

        DB::transaction(function () use ($journal) {
            DB::table('publication_flow_steps')->where('journal_id', $journal->id)->delete();

            foreach (PublicationFlowStep::defaults() as $i => $row) {
                DB::table('publication_flow_steps')->insert($row + [
                    'journal_id' => $journal->id, 'sort_order' => $i + 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    /** Mengisi peran tim editorial bawaan bila jurnal belum punya satu pun. Aman dijalankan ulang. */
    public function ensureEditorialRoles(Journal $journal): void
    {
        if (DB::table('editorial_roles')->where('journal_id', $journal->id)->exists()) {
            return;
        }

        foreach (self::EDITORIAL_ROLES as $i => $name) {
            DB::table('editorial_roles')->insert([
                'journal_id' => $journal->id, 'name' => $name, 'sort_order' => $i + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /**
     * Melengkapi halaman Quick Menu standar yang belum ada. Halaman yang sudah ada tidak disentuh.
     *
     * @return int jumlah halaman yang dibuat
     */
    public function ensurePages(Journal $journal): int
    {
        $order   = (int) DB::table('journal_pages')->where('journal_id', $journal->id)->max('sort_order');
        $created = 0;

        foreach (self::PAGES as $slug => $title) {
            $exists = DB::table('journal_pages')
                ->where(['journal_id' => $journal->id, 'slug' => $slug])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('journal_pages')->insert([
                'journal_id' => $journal->id,
                'slug'       => $slug,
                'title'      => $title,
                'sort_order' => ++$order,
                'is_active'  => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $created++;
        }

        return $created;
    }
}
