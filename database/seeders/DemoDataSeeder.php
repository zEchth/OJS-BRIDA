<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Journal;
use App\Models\JournalAccreditation;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Services\JournalProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $journal  = Journal::where('slug', 'jurnal-riset-teknologi-daerah')->firstOrFail();
        $author   = User::where('email', 'author@ojs.test')->firstOrFail();
        $editor   = User::where('email', 'editor@ojs.test')->firstOrFail();
        $reviewer = User::where('email', 'reviewer@ojs.test')->firstOrFail();
        $copy     = User::where('email', 'copyeditor@ojs.test')->firstOrFail();
        $eic      = User::where('email', 'eic@ojs.test')->firstOrFail();

        // Lisensi jurnal demo (hak cipta pada penulis, bawaan kolom); naskah demo yang sudah dikirim dianggap telah menyetujuinya
        $license = 'https://creativecommons.org/licenses/by/4.0/';
        DB::table('journals')->where('id', $journal->id)->whereNull('license_url')->update(['license_url' => $license]);

        $sectionId = DB::table('sections')->where('journal_id', $journal->id)->value('id');
        $typeId    = DB::table('manuscript_types')->where('journal_id', $journal->id)->value('id');

        // Membuat naskah (dilewati bila judul sudah ada)
        $make = function (string $title, string $status, ?string $stage, $due, bool $assigned = false) use ($journal, $author, $editor, $sectionId, $typeId, $license): int {
            $existing = DB::table('submissions')->where('title', $title)->value('id');
            if ($existing) {
                return (int) $existing;
            }

            $submitted = $status === 'draft' ? null : now()->subDays(10);

            return (int) DB::table('submissions')->insertGetId([
                'journal_id'                 => $journal->id,
                'section_id'                 => $sectionId,
                'manuscript_type_id'         => $typeId,
                'author_id'                  => $author->id,
                'section_editor_id'          => $assigned ? $editor->id : null,
                'title'                      => $title,
                'abstract'                   => 'Abstrak contoh untuk menguji tampilan dasbor. (Data contoh)',
                'status'                     => $status,
                'current_stage'              => $stage,
                'stage_entered_at'           => $stage ? now()->subDays(3) : null,
                'due_at'                     => $due,
                'requirements_agreed_at'     => $submitted,
                'license_url'                => $submitted ? $license : null,
                'copyright_holder'           => $submitted ? 'author' : null,
                'section_editor_assigned_at' => $assigned ? now()->subDays(6) : null,
                'submitted_at'               => $submitted,
                'created_at'                 => now()->subDays(12),
                'updated_at'                 => now()->subDay(),
            ]);
        };

        // Menambah reviewer pada ronde review pertama sebuah naskah
        $review = function (int $submissionId, string $status, array $extra = []) use ($reviewer, $editor): void {
            $roundId = DB::table('review_rounds')->where('submission_id', $submissionId)->value('id')
                ?: DB::table('review_rounds')->insertGetId([
                    'submission_id' => $submissionId,
                    'round_number'  => 1,
                    'status'        => 'open',
                    'started_at'    => now()->subDays(5),
                ]);

            $clearedReviewResults = $status === 'completed' ? [] : [
                'recommendation'     => null,
                'comments_to_author' => null,
                'comments_to_editor' => null,
                'forward_to_author'  => false,
                'submitted_at'       => null,
            ];

            DB::table('reviews')->updateOrInsert(
                ['review_round_id' => $roundId, 'reviewer_id' => $reviewer->id],
                $extra + $clearedReviewResults + [
                    'invited_by' => $editor->id,
                    'status'     => $status,
                    'invited_at' => now()->subDays(5),
                ]
            );

            if ($clearedReviewResults !== []) {
                $reviewId = DB::table('reviews')->where('review_round_id', $roundId)->where('reviewer_id', $reviewer->id)->value('id');
                DB::table('review_revisions')->where('review_id', $reviewId)->delete();
            }
        };

        // Menugaskan copy editor
        $copyedit = function (int $submissionId, string $status, $due) use ($copy, $eic): void {
            DB::table('copyediting')->updateOrInsert(
                ['submission_id' => $submissionId],
                [
                    'copyeditor_id' => $copy->id,
                    'assigned_by'   => $eic->id,
                    'status'        => $status,
                    'due_date'      => $due,
                    'assigned_at'   => now()->subDays(4),
                ]
            );
        };

        // Ronde review tertutup dengan satu review selesai, rekomendasi SE (opsional), dan keputusan EIC (opsional).
        // Aman dijalankan ulang: setiap bagian dilewati bila sudah ada.
        $history = function (int $submissionId, string $reviewRecommendation, ?string $editorRecommendation, ?string $decision, ?string $letter = null, bool $forward = false) use ($reviewer, $editor, $eic): array {
            $roundId = DB::table('review_rounds')->where('submission_id', $submissionId)->value('id')
                ?: DB::table('review_rounds')->insertGetId([
                    'submission_id' => $submissionId,
                    'round_number'  => 1,
                    'status'        => 'closed',
                    'started_at'    => now()->subDays(20),
                    'closed_at'     => now()->subDays(6),
                ]);

            DB::table('reviews')->updateOrInsert(
                ['review_round_id' => $roundId, 'reviewer_id' => $reviewer->id],
                [
                    'invited_by'         => $editor->id,
                    'status'             => 'completed',
                    'invited_at'         => now()->subDays(20),
                    'responded_at'       => now()->subDays(18),
                    'deadline'           => now()->subDays(8),
                    'recommendation'     => $reviewRecommendation,
                    'comments_to_author' => 'Perjelas metode pengujian dan tambahkan pembahasan keterbatasan penelitian.',
                    'comments_to_editor' => 'Naskah layak dipertimbangkan; catatan rahasia untuk editor.',
                    'forward_to_author'  => $forward,
                    'submitted_at'       => now()->subDays(9),
                ]
            );
            $reviewId = (int) DB::table('reviews')->where('review_round_id', $roundId)->where('reviewer_id', $reviewer->id)->value('id');

            DB::table('review_revisions')->updateOrInsert(
                ['review_id' => $reviewId, 'version_number' => 1],
                [
                    'recommendation'     => $reviewRecommendation,
                    'comments_to_author' => 'Perjelas metode pengujian dan tambahkan pembahasan keterbatasan penelitian.',
                    'comments_to_editor' => 'Naskah layak dipertimbangkan; catatan rahasia untuk editor.',
                    'files'              => json_encode([]),
                    'created_at'         => now()->subDays(9),
                ]
            );

            if ($editorRecommendation !== null && ! DB::table('editor_recommendations')->where('submission_id', $submissionId)->exists()) {
                DB::table('editor_recommendations')->insert([
                    'submission_id'     => $submissionId,
                    'review_round_id'   => $roundId,
                    'section_editor_id' => $editor->id,
                    'recommendation'    => $editorRecommendation,
                    'comments_to_eic'   => 'Rekomendasi berdasarkan review yang masuk. (Data contoh)',
                    'created_at'        => now()->subDays(7),
                ]);
            }

            $decisionId = DB::table('editorial_decisions')->where('submission_id', $submissionId)->where('decision_stage', 'review')->value('id');
            if ($decision !== null && ! $decisionId) {
                $decisionId = DB::table('editorial_decisions')->insertGetId([
                    'submission_id'      => $submissionId,
                    'review_round_id'    => $roundId,
                    'editor_id'          => $eic->id,
                    'decision_stage'     => 'review',
                    'decision'           => $decision,
                    'comments_to_author' => $letter,
                    'internal_notes'     => 'Catatan internal EIC. (Data contoh)',
                    'decided_at'         => now()->subDays(6),
                ]);
            }

            return ['round' => $roundId, 'review' => $reviewId, 'decision' => $decisionId ? (int) $decisionId : null];
        };

        // Putaran revisi dari sebuah keputusan revisi; yang sudah dikirim memuat balasan dan satu berkas revisi
        $revisionFor = function (int $submissionId, ?int $decisionId, string $status, $due, ?string $response = null) use ($author): void {
            if ($decisionId === null || DB::table('submission_revisions')->where('editorial_decision_id', $decisionId)->exists()) {
                return;
            }

            $revisionId = DB::table('submission_revisions')->insertGetId([
                'submission_id'         => $submissionId,
                'editorial_decision_id' => $decisionId,
                'revision_number'       => 1,
                'status'                => $status,
                'due_date'              => $due,
                'author_response'       => $response,
                'submitted_at'          => $response ? now()->subDays(2) : null,
            ]);

            if ($response === null) {
                return;
            }

            $path = "journals/demo/submissions/{$submissionId}/revisi-demo.txt";
            try {
                Storage::disk('s3')->put($path, 'Naskah revisi contoh. (Data contoh)');
            } catch (Throwable) {
                // Penyimpanan belum siap: baris tetap dibuat, unduhan akan 404 sampai berkas diunggah ulang
            }

            DB::table('submission_files')->insert([
                'submission_id'       => $submissionId,
                'uploaded_by'         => $author->id,
                'revision_id'         => $revisionId,
                'file_stage'          => 'revision',
                'file_type'           => 'manuscript',
                'visible_to_reviewer' => true,
                'file_name'           => 'naskah-revisi-contoh.txt',
                'disk'                => 's3',
                'storage_path'        => $path,
                'mime_type'           => 'text/plain',
                'file_size'           => 36,
            ]);
        };

        // --- Naskah ---------------------------------------------------
        $make('Sistem Peringatan Dini Banjir Berbasis Sensor di Kota Makassar', 'draft', null, null);
        $make('Pemanfaatan Sensor IoT untuk Pemantauan Kualitas Air Drainase di Kota Makassar', 'submitted', 'screening', now()->addDays(2));
        $make('Aplikasi Pemetaan Jalur Evakuasi Berbasis Web untuk Kawasan Pesisir', 'submitted', 'editor_assignment', now()->addDay());

        $s4 = $make('Analisis Konsumsi Energi Gedung Pemerintah Kota dengan Smart Meter', 'in_review', 'reviewer_response', now()->addDays(3), true);
        $review($s4, 'invited', ['response_due_at' => now()->addDays(3)]);

        $s5 = $make('Model Prediksi Volume Sampah Harian Berbasis Pembelajaran Mesin', 'in_review', 'review', now()->addDays(2), true);
        $review($s5, 'accepted', ['responded_at' => now()->subDays(4), 'deadline' => now()->addDays(2)]);

        $s6 = $make('Pengembangan Dasbor Data Terbuka untuk Layanan Publik Daerah', 'in_review', 'editor_evaluation', now()->subDays(2), true);
        $review($s6, 'completed', [
            'responded_at'       => now()->subDays(8),
            'deadline'           => now()->subDays(3),
            'recommendation'     => 'minor_revision',
            'comments_to_author' => 'Perjelas metode pengujian.',
            'comments_to_editor' => 'Layak diterbitkan dengan revisi minor.',
            'submitted_at'       => now()->subDays(3),
        ]);

        $awaiting = $make('Evaluasi Jaringan Sensor Lingkungan Kota Pesisir', 'awaiting_decision', 'eic_decision', now()->addDays(5), true);
        $revising = $make('Rancang Bangun Sistem Informasi Aset Daerah', 'revision_required', 'revision', now()->addDays(10), true);
        $revised  = $make('Kajian Teknologi Pengolahan Air Limbah Rumah Tangga', 'revision_submitted', 'revision_check', now()->addDays(4), true);

        $c1 = $make('Penerapan Drone untuk Pemetaan Kawasan Kumuh', 'in_copyediting', 'copyediting', now()->addDays(6), true);
        $copyedit($c1, 'in_progress', now()->addDays(6));

        $c2 = $make('Sistem Monitoring Pasang Surut Berbasis IoT', 'in_copyediting', 'copyediting', now()->subDay(), true);
        $copyedit($c2, 'assigned', now()->subDay());

        $rejected = $make('Studi Kelayakan Aplikasi Pengaduan Warga Berbasis Seluler', 'rejected', null, null, true);

        // --- Riwayat review, rekomendasi, keputusan, dan revisi (Fase 5-7) ---
        $history($awaiting, 'minor_revision', 'accept', null);

        $revisingFlow = $history($revising, 'minor_revision', 'minor_revision', 'minor_revision', 'Terima kasih atas naskah Anda. Mohon perbaiki bagian metode dan daftar pustaka sesuai masukan reviewer.', true);
        $revisionFor($revising, $revisingFlow['decision'], 'awaiting_author', now()->addDays(10));

        $revisedFlow = $history($revised, 'major_revision', 'major_revision', 'major_revision', 'Naskah memerlukan perbaikan besar pada analisis data. Mohon ajukan revisi beserta tanggapan atas setiap masukan.', true);
        $revisionFor($revised, $revisedFlow['decision'], 'submitted', now()->subDays(1), 'Bagian analisis data telah ditulis ulang dan seluruh masukan reviewer sudah kami tindaklanjuti.');

        $history($c1, 'accept', 'accept', 'accept', 'Naskah diterima untuk diterbitkan. Proses copyediting akan segera dimulai.');
        $history($c2, 'accept', 'accept', 'accept', 'Naskah diterima untuk diterbitkan. Proses copyediting akan segera dimulai.');
        $history($rejected, 'reject', 'reject', 'reject', 'Mohon maaf, naskah belum memenuhi standar kebaruan dan metodologi jurnal ini.');

        // --- Fase 8: copyediting, production, edisi, artikel terbit, dan penghentian ---------------
        $pdfBytes = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 144]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";

        // Berkas demo butuh penyimpanan S3; bila belum siap, baris tetap dibuat dan unduhan 404 sampai diunggah ulang
        $store = function (string $path, string $content): void {
            try {
                Storage::disk('s3')->put($path, $content);
            } catch (Throwable) {
            }
        };

        $people = function (int $submissionId, array $names, string $affiliation) use ($author): void {
            foreach ($names as $order => $name) {
                DB::table('submission_authors')->updateOrInsert(
                    ['submission_id' => $submissionId, 'author_name' => $name],
                    [
                        'user_id'          => $order === 0 && $name === $author->name ? $author->id : null,
                        'email'            => str($name)->slug('.').'@contoh.test',
                        'affiliation'      => $affiliation,
                        'country'          => 'ID',
                        'contributor_role' => 'author',
                        'author_order'     => $order + 1,
                        'is_corresponding' => $order === 0,
                    ]
                );
            }
        };

        $galley = function (int $submissionId, bool $public) use ($store, $pdfBytes, $eic): void {
            $name = "artikel-{$submissionId}.pdf";
            $path = "journals/demo/production/{$submissionId}/{$name}";
            $store($path, $pdfBytes);

            DB::table('production_files')->updateOrInsert(
                ['submission_id' => $submissionId, 'file_name' => $name],
                ['uploaded_by' => $eic->id, 'file_type' => 'pdf', 'label' => 'PDF', 'disk' => 's3', 'storage_path' => $path, 'file_size' => strlen($pdfBytes), 'is_public' => $public]
            );
        };

        $metadata = function (int $submissionId, string $keywords, ?string $doi, string $doiStatus = 'none'): void {
            DB::table('article_metadata')->updateOrInsert(
                ['submission_id' => $submissionId],
                [
                    'keywords'        => $keywords,
                    'references_text' => "Daftar pustaka contoh 1.\nDaftar pustaka contoh 2. (Data contoh)",
                    'doi'             => $doi,
                    'doi_status'      => $doiStatus,
                    'language'        => 'id',
                    'license_url'     => 'https://creativecommons.org/licenses/by/4.0/',
                ]
            );
        };

        $issue = function (string $volume, string $number, int $year, string $status, ?string $publishedAt, ?string $title) use ($journal): int {
            DB::table('issues')->updateOrInsert(
                ['journal_id' => $journal->id, 'volume' => $volume, 'number' => $number, 'year' => $year],
                ['title' => $title, 'status' => $status, 'published_at' => $publishedAt, 'created_at' => now()]
            );

            return (int) DB::table('issues')->where(['journal_id' => $journal->id, 'volume' => $volume, 'number' => $number, 'year' => $year])->value('id');
        };

        $place = function (int $issueId, int $submissionId, int $sequence, ?string $start, ?string $end): void {
            DB::table('issue_articles')->updateOrInsert(
                ['submission_id' => $submissionId],
                ['issue_id' => $issueId, 'sequence' => $sequence, 'page_start' => $start, 'page_end' => $end]
            );
        };

        // Copyediting menunggu jawaban author: hasil sunting sudah dikirim, berkas sunting bisa dilihat author
        $c3 = $make('Evaluasi Efektivitas Sistem Informasi Perizinan Daerah', 'in_copyediting', 'copyediting', now()->addDays(5), true);
        $copyedit($c3, 'in_progress', now()->addDays(5));
        DB::table('copyediting')->where('submission_id', $c3)->update([
            'copyeditor_notes'  => 'Perubahan utama pada tata bahasa abstrak dan konsistensi istilah. (Data contoh)',
            'sent_to_author_at' => now()->subDay(),
        ]);
        $store("journals/demo/submissions/{$c3}/hasil-sunting-demo.txt", 'Naskah hasil sunting contoh. (Data contoh)');
        DB::table('submission_files')->updateOrInsert(
            ['submission_id' => $c3, 'file_stage' => 'copyedit'],
            [
                'uploaded_by' => $copy->id, 'file_type' => 'manuscript', 'visible_to_author' => true,
                'file_name'   => 'hasil-sunting-contoh.txt', 'disk' => 's3', 'storage_path' => "journals/demo/submissions/{$c3}/hasil-sunting-demo.txt",
                'mime_type'   => 'text/plain', 'file_size' => 40,
            ]
        );

        // Production: satu siap (galley disetujui author + metadata, masuk edisi draf), satu belum siap (tanpa galley)
        $ready    = $make('Integrasi Data Spasial untuk Perencanaan Tata Ruang Kota', 'in_production', 'production', now()->addDays(8), true);
        $notReady = $make('Pemodelan Genangan Banjir Perkotaan Berbasis Data Satelit', 'in_production', 'production', now()->addDays(10), true);
        foreach ([$ready, $notReady] as $id) {
            DB::table('copyediting')->updateOrInsert(
                ['submission_id' => $id],
                [
                    'copyeditor_id'       => $copy->id, 'assigned_by' => $eic->id, 'status' => 'completed', 'due_date' => now()->subDays(3),
                    'assigned_at'         => now()->subDays(14), 'sent_to_author_at' => now()->subDays(9), 'author_response' => 'approved',
                    'author_responded_at' => now()->subDays(7), 'completed_at' => now()->subDays(5),
                ]
            );
            $history($id, 'accept', 'accept', 'accept', 'Naskah diterima untuk diterbitkan.');
        }
        $galley($ready, false);
        DB::table('production_proofs')->updateOrInsert(
            ['submission_id' => $ready],
            ['sent_by' => $eic->id, 'sent_at' => now()->subDays(4), 'response' => 'approved', 'responded_at' => now()->subDays(3), 'created_at' => now(), 'updated_at' => now()]
        );
        $metadata($ready, 'data spasial, tata ruang, perencanaan kota', '10.0000/contoh.101', 'none');
        $metadata($notReady, 'banjir, citra satelit', null);
        $draftIssue = $issue('2', '1', 2026, 'draft', null, 'Edisi Perencanaan Kota');
        $place($draftIssue, $ready, 1, null, null);

        // Edisi terbit dengan artikel, penulis, dan galley publik
        $published = [
            ['Pemetaan Risiko Banjir Rob di Kawasan Pesisir Makassar dengan Sistem Informasi Geografis', ['Nur Aisyah', 'Andi Pratama'], '2026-06-15 08:00:00', '1', '1', '1', '12', '10.0000/contoh.201', 'banjir rob, SIG, pesisir'],
            ['Pengembangan Platform Data Terbuka untuk Layanan Perangkat Daerah', ['Rahmat Hidayat', 'Nur Aisyah'], '2026-06-15 08:00:00', '1', '1', '13', '26', '10.0000/contoh.202', 'data terbuka, layanan publik'],
            ['Penerapan Jaringan Sensor Nirkabel untuk Pemantauan Kualitas Udara Perkotaan', ['Budi Santoso'], '2026-09-15 08:00:00', '1', '2', '1', '14', '10.0000/contoh.203', 'sensor nirkabel, kualitas udara'],
        ];
        foreach ($published as $index => [$title, $names, $at, $volume, $number, $start, $end, $doi, $keywords]) {
            $id = $make($title, 'published', null, null, true);
            DB::table('submissions')->where('id', $id)->update(['published_at' => $at]);
            $issueId = $issue($volume, $number, 2026, 'published', $at, $number === '1' ? 'Teknologi Kota Pesisir' : 'Teknologi Lingkungan Perkotaan');
            $people($id, $names, 'Badan Riset dan Inovasi Daerah Kota Makassar');
            $galley($id, true);
            $metadata($id, $keywords, $doi, 'registered');
            $place($issueId, $id, $start === '1' ? 1 : 2, $start, $end);
        }

        // Naskah yang dihentikan setelah diterima
        $stopped = $make('Sistem Pelaporan Kerusakan Jalan Berbasis Aplikasi Seluler', 'withdrawn', null, null, true);
        DB::table('copyediting')->updateOrInsert(
            ['submission_id' => $stopped],
            ['copyeditor_id' => $copy->id, 'assigned_by' => $eic->id, 'status' => 'cancelled', 'due_date' => now()->addDays(3), 'assigned_at' => now()->subDays(6)]
        );
        DB::table('submission_logs')->updateOrInsert(
            ['submission_id' => $stopped, 'action' => 'terminated'],
            [
                'user_id'     => $eic->id, 'from_status' => 'in_copyediting', 'to_status' => 'withdrawn',
                'description' => 'Ditemukan kemiripan naskah yang tinggi dengan publikasi lain. (Data contoh)', 'created_at' => now()->subDays(2),
            ]
        );
        DB::table('user_notifications')->updateOrInsert(
            ['user_id' => $author->id, 'title' => 'Naskah dihentikan'],
            [
                'submission_id' => $stopped, 'type' => 'submission_terminated', 'is_read' => false, 'created_at' => now()->subDays(2),
                'message'       => 'BR-'.$stopped.': Sistem Pelaporan Kerusakan Jalan Berbasis Aplikasi Seluler dihentikan oleh editor. Alasan: Ditemukan kemiripan naskah yang tinggi dengan publikasi lain. (Data contoh)',
            ]
        );

        // Artikel contoh dari DatabaseSeeder (jurnal lain): lengkapi penulis, galley publik, dan halaman
        $samples = [
            ['Pembelajaran IPA Berbasis Kearifan Lokal untuk Meningkatkan Literasi Sains Siswa', ['Nur Aisyah', 'Andi Pratama'], 'Universitas Negeri Semarang', '45', '58'],
            ['Mangrove Restoration and Coastal Resilience in Makassar Strait: A Community-Based Approach', ['Sari Dewi', 'James Walker'], 'Hasanuddin University', '1', '16'],
            ['Evaluasi Implementasi Layanan Publik Digital di Pemerintah Kota Makassar', ['Rahmat Hidayat'], 'Pemerintah Kota Makassar', '21', '34'],
        ];
        foreach ($samples as [$title, $names, $affiliation, $start, $end]) {
            $id = DB::table('submissions')->where('title', $title)->where('status', 'published')->value('id');
            if (! $id) {
                continue;
            }
            $people((int) $id, $names, $affiliation);
            $galley((int) $id, true);
            DB::table('article_metadata')->where('submission_id', $id)->update([
                'keywords' => 'contoh, artikel, demo', 'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
            ]);
            DB::table('issue_articles')->where('submission_id', $id)->update(['page_start' => $start, 'page_end' => $end]);
        }

        // --- Fase 9: tenggat, pengingat, perpanjangan, penerbitan otomatis, dan draft terbengkalai ----
        // Undangan reviewer yang sudah lewat batas jawab: dibatalkan otomatis oleh `reviews:cancel-expired-invitations`
        $expired = $make('Pemantauan Kualitas Udara Perkotaan dengan Sensor Berbiaya Rendah', 'in_review', 'reviewer_response', now()->subDay(), true);
        $review($expired, 'invited', ['response_due_at' => now()->subHours(6)]);

        // Review diterima yang tenggatnya sudah lewat: pengingat terlambat ke reviewer dan Section Editor
        $lateReview = $make('Optimasi Rute Pengangkutan Sampah Kota dengan Algoritma Genetika', 'in_review', 'review', now()->subDays(2), true);
        $review($lateReview, 'accepted', ['responded_at' => now()->subDays(23), 'deadline' => now()->subDays(2)]);

        // Contoh perpanjangan tenggat review (tenggat sekarang sudah hasil perpanjangan)
        $extendedReviewId = DB::table('reviews')
            ->join('review_rounds', 'review_rounds.id', '=', 'reviews.review_round_id')
            ->where('review_rounds.submission_id', $s5)
            ->value('reviews.id');
        DB::table('deadline_extensions')->updateOrInsert(
            ['submission_id' => $s5, 'review_id' => $extendedReviewId],
            [
                'stage'       => 'review', 'old_due_at' => now()->subDays(1), 'new_due_at' => now()->addDays(2),
                'reason'      => 'Reviewer meminta tambahan waktu untuk memeriksa data lampiran. (Data contoh)',
                'extended_by' => $editor->id, 'created_at' => now()->subDays(2),
            ]
        );
        DB::table('submission_logs')->updateOrInsert(
            ['submission_id' => $s5, 'action' => 'deadline_extended'],
            ['user_id' => $editor->id, 'description' => 'Tenggat Review diperpanjang. Alasan: Reviewer meminta tambahan waktu. (Data contoh)', 'created_at' => now()->subDays(2)]
        );

        // Edisi terjadwal yang tanggalnya sudah tiba: diterbitkan otomatis oleh `issues:publish-due`
        $dueArticle = $make('Pemanfaatan Citra Satelit untuk Pemantauan Tutupan Mangrove', 'scheduled', null, null, true);
        DB::table('copyediting')->updateOrInsert(
            ['submission_id' => $dueArticle],
            [
                'copyeditor_id'       => $copy->id, 'assigned_by' => $eic->id, 'status' => 'completed', 'due_date' => now()->subDays(20),
                'assigned_at'         => now()->subDays(30), 'sent_to_author_at' => now()->subDays(25), 'author_response' => 'approved',
                'author_responded_at' => now()->subDays(23), 'completed_at' => now()->subDays(21),
            ]
        );
        $history($dueArticle, 'accept', 'accept', 'accept', 'Naskah diterima untuk diterbitkan.');
        $galley($dueArticle, false);
        DB::table('production_proofs')->updateOrInsert(
            ['submission_id' => $dueArticle],
            ['sent_by' => $eic->id, 'sent_at' => now()->subDays(6), 'response' => 'approved', 'responded_at' => now()->subDays(5), 'created_at' => now(), 'updated_at' => now()]
        );
        $metadata($dueArticle, 'mangrove, citra satelit, pemantauan', null);
        $dueIssue = $issue('3', '1', 2026, 'scheduled', now()->subHours(3)->format('Y-m-d H:i:s'), 'Edisi Pemantauan Lingkungan');
        $place($dueIssue, $dueArticle, 1, null, null);

        // Draft yang lama tidak disentuh: diperingatkan lalu dihapus oleh `drafts:cleanup`
        $stale = $make('Rancangan Awal Sistem Informasi Arsip Digital Daerah', 'draft', null, null);
        DB::table('submissions')->where('id', $stale)->update(['created_at' => now()->subDays(85), 'updated_at' => now()->subDays(80)]);

        // --- Permintaan peran menunggu persetujuan --------------------
        $candidate = User::updateOrCreate(
            ['email' => 'calon.reviewer@ojs.test'],
            [
                'name'              => 'Dr. Calon Reviewer',
                'affiliation'       => 'Universitas Hasanuddin',
                'password'          => 'password',
                'email_verified_at' => now(),
            ]
        );

        UserJournalRole::firstOrCreate(
            [
                'user_id'    => $candidate->id,
                'journal_id' => $journal->id,
                'role_id'    => Role::where('slug', 'reviewer')->value('id'),
            ],
            ['status' => 'pending']
        );

        // --- Notifikasi contoh (untuk halaman Notifikasi di 2B-2) -----
        $notify = function (User $user, string $type, string $title, string $message, int $hoursAgo, bool $read = false): void {
            DB::table('user_notifications')->updateOrInsert(
                ['user_id' => $user->id, 'title' => $title],
                [
                    'type'       => $type,
                    'message'    => $message,
                    'is_read'    => $read,
                    'read_at'    => $read ? now() : null,
                    'created_at' => now()->subHours($hoursAgo),
                ]
            );
        };

        $notify($author, 'revision_requested', 'Revisi diperlukan', 'Naskah "Rancang Bangun Sistem Informasi Aset Daerah" memerlukan revisi.', 5);
        $notify($author, 'decision_made', 'Keputusan editorial', 'Naskah "Studi Kelayakan Aplikasi Pengaduan Warga Berbasis Seluler" ditolak.', 30, true);
        $notify($reviewer, 'review_invitation', 'Undangan review', 'Anda diundang mereview naskah "Analisis Konsumsi Energi Gedung Pemerintah Kota dengan Smart Meter".', 3);
        $notify($eic, 'recommendation_sent', 'Rekomendasi editor', 'Naskah "Evaluasi Jaringan Sensor Lingkungan Kota Pesisir" menunggu keputusan Anda.', 8);
        $notify($editor, 'deadline_reminder', 'Tenggat terlewat', 'Evaluasi naskah "Pengembangan Dasbor Data Terbuka untuk Layanan Publik Daerah" telah melewati tenggat.', 12);

        $this->seedJournalPages($journal);
        $this->seedSitePages();
        $this->seedAccreditationStatuses();
    }

    /** Halaman publik dinamis Fase 8.5: About, tim editorial, pengumuman, dan alur publikasi. Idempoten. */
    private function seedJournalPages(Journal $journal): void
    {
        $provisioner = app(JournalProvisioner::class);
        $provisioner->ensurePages($journal);
        $provisioner->ensureEditorialRoles($journal);
        $provisioner->resetPublicationFlow($journal, onlyIfEmpty: true);

        $about = '<h2>Tentang Jurnal</h2><p>Jurnal Riset Teknologi Daerah memuat <strong>hasil penelitian</strong> dan studi kasus tentang pemanfaatan teknologi untuk pembangunan daerah.</p>'
            .'<h3>Cakupan</h3><ul><li>Sistem informasi pemerintahan</li><li>Kota cerdas dan data terbuka</li><li>Energi dan lingkungan</li></ul>'
            .'<blockquote>Terbit berkala dan dapat diakses terbuka oleh siapa saja.</blockquote>';

        DB::table('journal_pages')->where(['journal_id' => $journal->id, 'slug' => 'about'])->whereNull('content')
            ->update(['content' => $about, 'is_active' => true, 'updated_at' => now()]);

        // Tautan sidebar contoh (tanpa logo: tampil sebagai tombol teks); hanya bila jurnal belum punya tautan
        if (! DB::table('journal_links')->where('journal_id', $journal->id)->exists()) {
            $links = [
                ['indexing', 'Google Scholar', 'https://scholar.google.com'],
                ['indexing', 'Garuda', 'https://garuda.kemdikbud.go.id'],
                ['indexing', 'SINTA', 'https://sinta.kemdikbud.go.id'],
                ['indexing', 'Crossref', 'https://search.crossref.org'],
                ['tools', 'Mendeley', 'https://www.mendeley.com'],
                ['tools', 'Zotero', 'https://www.zotero.org'],
            ];

            foreach ($links as $i => [$group, $name, $url]) {
                DB::table('journal_links')->insert([
                    'journal_id' => $journal->id, 'group' => $group, 'name' => $name, 'url' => $url,
                    'is_active'  => true, 'sort_order' => $i + 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        DB::table('journals')->where('id', $journal->id)->whereNull('editorial_intro')
            ->update(['editorial_intro' => '<p>Dewan redaksi terdiri atas akademisi dan praktisi yang berpengalaman di bidang teknologi dan tata kelola daerah.</p>']);

        $members = [
            'Editor in Chief' => [['Dr. Rahmat Hidayat, M.T.', 'Badan Riset dan Inovasi Daerah Kota Makassar', '0000-0002-1825-0097']],
            'Managing Editor' => [['Siti Nurhaliza, S.Kom.', 'Badan Riset dan Inovasi Daerah Kota Makassar', null]],
            'Section Editor'  => [['Andi Pratama, M.Kom.', 'Universitas Hasanuddin', null], ['Dewi Anggraini, Ph.D.', 'Institut Teknologi Bandung', '0000-0001-5109-3700']],
            'Editorial Board' => [['Prof. Budi Santoso', 'Universitas Gadjah Mada', null]],
        ];

        foreach ($members as $roleName => $people) {
            $roleId = DB::table('editorial_roles')->where(['journal_id' => $journal->id, 'name' => $roleName])->value('id');

            foreach ($people as $i => [$name, $affiliation, $orcid]) {
                DB::table('editorial_members')->updateOrInsert(
                    ['journal_id' => $journal->id, 'editorial_role_id' => $roleId, 'name' => $name],
                    ['affiliation' => $affiliation, 'orcid' => $orcid, 'show_email' => false, 'sort_order' => $i + 1, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        $announcements = [
            ['Call for Papers Edisi Mendatang', '<p>Kami membuka pengiriman naskah untuk edisi berikutnya dengan tema <strong>teknologi untuk layanan publik</strong>.</p>', true, now()->subDays(2), null, true],
            ['Perubahan Pedoman Penulisan', '<p>Pedoman penulisan telah diperbarui. Mohon periksa <em>Author Guidelines</em> sebelum mengirim naskah.</p>', true, now()->subDays(20), null, false],
            ['Draf: Jadwal Terbit', '<p>Jadwal terbit sedang disusun.</p>', false, null, null, false],
            ['Pengumuman Lama (Kedaluwarsa)', '<p>Pengumuman ini sudah tidak berlaku.</p>', true, now()->subDays(60), now()->subDays(30), false],
        ];

        foreach ($announcements as [$title, $content, $published, $publishedAt, $expiresAt, $pinned]) {
            if (DB::table('journal_announcements')->where(['journal_id' => $journal->id, 'title' => $title])->exists()) {
                continue;
            }

            DB::table('journal_announcements')->insert([
                'journal_id' => $journal->id, 'title' => $title, 'slug' => Announcement::uniqueSlug($journal->id, $title),
                'content'    => $content, 'is_published' => $published, 'published_at' => $publishedAt, 'expires_at' => $expiresAt,
                'is_pinned'  => $pinned, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** Halaman portal (Tentang, Legalitas, Akreditasi) dengan konten contoh; yang sudah diisi tidak ditimpa. */
    private function seedSitePages(): void
    {
        $pages = [
            'tentang'    => '<h2>Tentang Portal</h2><p>OJS BRIDA adalah portal <strong>multi-jurnal</strong> milik Badan Riset dan Inovasi Daerah Kota Makassar untuk menerbitkan dan menyebarluaskan hasil penelitian secara terbuka.</p><h3>Tujuan</h3><ul><li>Memudahkan pengelolaan naskah dari pengiriman sampai terbit.</li><li>Menjaga mutu lewat telaah sejawat.</li><li>Memperluas akses publik terhadap hasil riset daerah.</li></ul>',
            'legalitas'  => '<h2>Dasar Hukum dan Kebijakan</h2><p>Portal ini dikelola sesuai ketentuan yang berlaku bagi penerbitan ilmiah berkala.</p><table><thead><tr><th>Dokumen</th><th>Keterangan</th></tr></thead><tbody><tr><td>Kebijakan akses terbuka</td><td>Artikel dapat dibaca dan diunduh tanpa biaya.</td></tr><tr><td>Etika publikasi</td><td>Mengikuti pedoman etika penerbitan ilmiah.</td></tr></tbody></table>',
            'akreditasi' => '<p>Berikut jurnal yang dikelola di portal ini beserta peringkat akreditasinya. Daftar diperbarui otomatis mengikuti data jurnal.</p>',
        ];

        foreach ($pages as $slug => $content) {
            DB::table('site_pages')->where('slug', $slug)->whereNull('content')
                ->update(['content' => $content, 'is_active' => true, 'updated_at' => now()]);
        }
    }

    /**
     * Contoh status akreditasi pada jurnal lain: segera berakhir (pengingat 30 hari terkirim bila perintah dijalankan),
     * sudah berakhir, dan perlu dilengkapi. Jurnal pertama tetap sehat. Idempoten (per jurnal dan peringkat).
     */
    private function seedAccreditationStatuses(): void
    {
        $cases = [
            'journal-of-sustainable-ecology'  => [5, 'SK-DEMO/5/2022', today()->subYears(3), today()->addDays(20)],
            'jurnal-kebijakan-daerah'         => [4, 'SK-DEMO/4/2020', today()->subYears(6), today()->subDays(15)],
            'jurnal-pendidikan-ipa-indonesia' => [2, null, null, null],
        ];

        $admin     = User::where('email', 'jurnaladmin@ojs.test')->first();
        $adminRole = Role::where('slug', 'journal_admin')->first();

        foreach ($cases as $slug => [$rank, $sk, $from, $until]) {
            $journal = Journal::where('slug', $slug)->first();

            if ($journal === null) {
                continue;
            }

            // Admin Jurnal demo ikut mengelola jurnal ini agar pengingatnya punya penerima
            if ($admin !== null && $adminRole !== null) {
                UserJournalRole::firstOrCreate(
                    ['user_id' => $admin->id, 'journal_id' => $journal->id, 'role_id' => $adminRole->id],
                    ['status' => 'active']
                );
            }

            JournalAccreditation::updateOrCreate(
                ['journal_id' => $journal->id, 'rank' => $rank],
                ['sk_number' => $sk, 'valid_from' => $from, 'valid_until' => $until],
            );
        }
    }
}
