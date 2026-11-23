<?php

namespace Database\Seeders;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Data demo dan akun uji berpassword "password". Ditolak di produksi (temuan audit NV01):
     * di sana peran dibuat dengan RoleSeeder dan Admin Sistem pertama dibuat manual.
     *
     * @throws \RuntimeException
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException(
                'DatabaseSeeder membuat akun uji berpassword "password". Di produksi jalankan: php artisan db:seed --class=RoleSeeder --force'
            );
        }

        $this->call(RoleSeeder::class);
        $roles = Role::pluck('id', 'slug');

        // Admin Sistem (global). GANTI password sebelum produksi.
        $admin = $this->user('Admin Sistem', 'admin@ojs.test');
        $this->assign($admin, null, $roles[RoleSlug::SystemAdmin->value]);

        $journals = [
            [
                'slug'               => 'jurnal-riset-teknologi-daerah',
                'name'               => 'Jurnal Riset Teknologi Daerah',
                'abbreviation'       => 'JRTD',
                'publisher'          => 'BRIDA Kota Makassar',
                'accreditation_rank' => 3,
                'eissn'              => '2000-1111',
                'is_featured'        => true,
                'description'        => 'Publikasi riset teknologi terapan untuk pembangunan daerah.',
            ],
            [
                'slug'               => 'journal-of-sustainable-ecology',
                'name'               => 'Journal of Sustainable Ecology',
                'abbreviation'       => 'JSE',
                'publisher'          => 'BRIDA Kota Makassar',
                'accreditation_rank' => 5,
                'eissn'              => '2000-2222',
                'is_featured'        => true,
                'description'        => 'Research on sustainable ecology and environmental management.',
            ],
            [
                'slug'               => 'jurnal-kebijakan-daerah',
                'name'               => 'Jurnal Kebijakan Daerah',
                'abbreviation'       => 'JKD',
                'publisher'          => 'BRIDA Kota Makassar',
                'accreditation_rank' => null,
                'eissn'              => null,
                'is_featured'        => false,
                'description'        => 'Kajian kebijakan publik dan tata kelola pemerintahan daerah.',
            ],
            [
                'slug'               => 'jurnal-pendidikan-ipa-indonesia',
                'name'               => 'Jurnal Pendidikan IPA Indonesia (Indonesian Journal of Science Education)',
                'abbreviation'       => 'JPII',
                'publisher'          => 'Universitas Negeri Semarang',
                'accreditation_rank' => 2,
                'eissn'              => '1000-2883',
                'is_featured'        => true,
                'description'        => 'Publikasi penelitian pendidikan sains dan pembelajaran IPA. Telusuri artikel dan edisi jurnal yang tersedia di portal.',
            ],
        ];

        $created = [];
        foreach ($journals as $data) {
            $rank = Arr::pull($data, 'accreditation_rank');

            $journal = Journal::updateOrCreate(
                ['slug' => $data['slug']],
                $data + [
                    'contact_email' => 'redaksi@ojs.test',
                    'status'        => Journal::STATUS_ACTIVE,
                ]
            );
            if ($rank) {
                $journal->accreditations()->firstOrCreate(['rank' => $rank], [
                    'sk_number'   => 'SK-DEMO/'.$rank.'/2025',
                    'valid_from'  => today()->subYear(),
                    'valid_until' => today()->addYears(4),
                ]);
            }

            $this->seedJournalDefaults($journal);
            $created[] = $journal;
        }

        // Pengguna uji untuk semua peran di jurnal pertama
        $staff = [
            ['Admin Jurnal',    'jurnaladmin@ojs.test', RoleSlug::JournalAdmin],
            ['Editor in Chief', 'eic@ojs.test',         RoleSlug::Eic],
            ['Section Editor',  'editor@ojs.test',      RoleSlug::SectionEditor],
            ['Copy Editor',     'copyeditor@ojs.test',  RoleSlug::CopyEditor],
            ['Reviewer Uji',    'reviewer@ojs.test',    RoleSlug::Reviewer],
            ['Rina Maharani',   'author@ojs.test',      RoleSlug::Author],
        ];

        foreach ($staff as [$name, $email, $role]) {
            $user = $this->user($name, $email);
            $this->assign($user, $created[0]->id, $roles[$role->value]);
        }

        $author = User::where('email', 'author@ojs.test')->first();
        $this->seedSampleArticles($created, $author);
    }

    private function user(string $name, string $email): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name'              => $name,
                'affiliation'       => 'BRIDA Kota Makassar',
                'password'          => 'password',
                'email_verified_at' => now(),
            ]
        );
    }

    private function assign(User $user, ?int $journalId, int $roleId): void
    {
        UserJournalRole::firstOrCreate(
            ['user_id' => $user->id, 'journal_id' => $journalId, 'role_id' => $roleId],
            ['status' => 'active']
        );
    }

    private function seedJournalDefaults(Journal $journal): void
    {
        foreach (['Teknologi Terapan', 'Kebijakan dan Tata Kelola'] as $name) {
            DB::table('sections')->updateOrInsert(
                ['journal_id' => $journal->id, 'name' => $name],
                ['is_active' => true]
            );
        }

        foreach (['Artikel Riset', 'Studi Kasus', 'Artikel Ulasan'] as $name) {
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
            $requirements = [
                'Naskah belum pernah diterbitkan sebelumnya dan tidak sedang dipertimbangkan untuk diterbitkan di jurnal lain (atau penjelasan telah diberikan pada kolom Komentar untuk Editor).',
                'Berkas naskah menggunakan format OpenOffice, Microsoft Word, atau RTF.',
                'Jika tersedia, URL untuk referensi telah dicantumkan.',
                'Teks menggunakan spasi tunggal, ukuran huruf 12 poin, menggunakan huruf miring (bukan garis bawah, kecuali untuk alamat URL), serta semua ilustrasi, gambar, dan tabel ditempatkan di dalam teks pada bagian yang sesuai, bukan di akhir naskah.',
                'Naskah mengikuti persyaratan gaya penulisan dan bibliografi yang ditetapkan dalam Panduan Penulis (Author Guidelines).',
            ];

            foreach ($requirements as $i => $text) {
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
    }

    /**
     * Artikel contoh berstatus "published" agar bagian Artikel Terbaru di beranda bisa dicek.
     * Judul dan abstrak hanya data uji.
     *
     * @param  array<Journal>  $journals
     */
    private function seedSampleArticles(array $journals, User $author): void
    {
        $samples = [
            [
                'journal'      => $journals[3], // Jurnal Pendidikan IPA
                'title'        => 'Pembelajaran IPA Berbasis Kearifan Lokal untuk Meningkatkan Literasi Sains Siswa',
                'abstract'     => 'Penelitian ini menguji penerapan pembelajaran IPA berbasis kearifan lokal terhadap literasi sains siswa sekolah menengah. Data dikumpulkan melalui tes dan observasi selama satu semester. (Data contoh)',
                'published_at' => '2026-09-14 08:00:00',
                'volume'       => '15', 'number' => '1', 'year' => 2026,
                'doi'          => '10.0000/contoh.001',
            ],
            [
                'journal'      => $journals[1], // Journal of Sustainable Ecology
                'title'        => 'Mangrove Restoration and Coastal Resilience in Makassar Strait: A Community-Based Approach',
                'abstract'     => 'This study evaluates community-based mangrove restoration and its contribution to coastal resilience along the Makassar Strait. Field surveys and interviews were conducted across six villages. (Sample data)',
                'published_at' => '2026-09-12 08:00:00',
                'volume'       => '3', 'number' => '2', 'year' => 2026,
                'doi'          => '10.0000/contoh.002',
            ],
            [
                'journal'      => $journals[2], // Jurnal Kebijakan Daerah
                'title'        => 'Evaluasi Implementasi Layanan Publik Digital di Pemerintah Kota Makassar',
                'abstract'     => 'Artikel ini mengevaluasi implementasi layanan publik digital pada perangkat daerah di Kota Makassar dengan pendekatan kualitatif. Temuan menunjukkan perlunya penguatan tata kelola data. (Data contoh)',
                'published_at' => '2026-09-08 08:00:00',
                'volume'       => '2', 'number' => '1', 'year' => 2026,
                'doi'          => '10.0000/contoh.003',
            ],
        ];

        foreach ($samples as $s) {
            $journal = $s['journal'];

            if (DB::table('submissions')->where('title', $s['title'])->exists()) {
                continue;
            }

            $submissionId = DB::table('submissions')->insertGetId([
                'journal_id'         => $journal->id,
                'section_id'         => DB::table('sections')->where('journal_id', $journal->id)->value('id'),
                'manuscript_type_id' => DB::table('manuscript_types')->where('journal_id', $journal->id)->value('id'),
                'author_id'          => $author->id,
                'title'              => $s['title'],
                'abstract'           => $s['abstract'],
                'status'             => 'published',
                'submitted_at'       => now()->subMonths(4),
                'published_at'       => $s['published_at'],
                'created_at'         => now()->subMonths(5),
                'updated_at'         => now(),
            ]);

            DB::table('article_metadata')->insert([
                'submission_id' => $submissionId,
                'doi'           => $s['doi'],
                'language'      => str_starts_with($s['title'], 'Mangrove') ? 'en' : 'id',
            ]);

            DB::table('issues')->updateOrInsert(
                ['journal_id' => $journal->id, 'volume' => $s['volume'], 'number' => $s['number'], 'year' => $s['year']],
                ['status' => 'published', 'published_at' => $s['published_at'], 'created_at' => now()]
            );

            $issueId = DB::table('issues')
                ->where(['journal_id' => $journal->id, 'volume' => $s['volume'], 'number' => $s['number'], 'year' => $s['year']])
                ->value('id');

            DB::table('issue_articles')->insert([
                'issue_id'      => $issueId,
                'submission_id' => $submissionId,
                'sequence'      => 1,
            ]);
        }
    }
}
