<?php

namespace Database\Seeders;

use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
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

        $sectionId = DB::table('sections')->where('journal_id', $journal->id)->value('id');
        $typeId    = DB::table('manuscript_types')->where('journal_id', $journal->id)->value('id');

        // Membuat naskah (dilewati bila judul sudah ada)
        $make = function (string $title, string $status, ?string $stage, $due, bool $assigned = false) use ($journal, $author, $editor, $sectionId, $typeId): int {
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

            DB::table('reviews')->updateOrInsert(
                ['review_round_id' => $roundId, 'reviewer_id' => $reviewer->id],
                $extra + [
                    'invited_by' => $editor->id,
                    'status'     => $status,
                    'invited_at' => now()->subDays(5),
                ]
            );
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
    }
}
