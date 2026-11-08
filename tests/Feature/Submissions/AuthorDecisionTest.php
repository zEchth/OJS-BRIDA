<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\EditorRecommendation;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionRevision;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal   = Journal::factory()->create();
    $this->editor    = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic       = userWithRole(RoleSlug::Eic, $this->journal);
    $this->reviewer  = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Dr. Budi Rahasia']));
    $this->reviewer2 = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Prof. Siti Tersembunyi']));

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::AwaitingDecision,
        'current_stage'     => 'eic_decision',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
});

function authorReview(object $test, $reviewer, string $comment, string $file): Review
{
    $test->submission->update(['status' => SubmissionStatus::InReview]);
    $review = Review::factory()->accepted()->create(['review_round_id' => $test->round->id, 'reviewer_id' => $reviewer->id, 'invited_by' => $test->editor->id]);
    test()->actingAs($reviewer)->post(route('journal.review.attachments.store', [$test->journal, $review]), ['file' => UploadedFile::fake()->create($file, 50, 'application/pdf')]);
    test()->actingAs($reviewer)->post(route('journal.review.submit', [$test->journal, $review]), [
        'recommendation' => 'major_revision', 'comments_to_author' => $comment, 'comments_to_editor' => 'RAHASIA-UNTUK-EDITOR '.$comment,
    ])->assertSessionHasNoErrors();
    $test->submission->update(['status' => SubmissionStatus::AwaitingDecision]);

    return $review->fresh();
}

/** Dua review, EIC meneruskan hanya yang pertama beserta lampirannya. */
function decidedWithForwarding(object $test): array
{
    $first  = authorReview($test, $test->reviewer, 'Komentar pertama yang boleh dibaca author.', 'catatan-budi-rahasia.pdf');
    $second = authorReview($test, $test->reviewer2, 'Komentar kedua yang tidak diteruskan.', 'catatan-siti.pdf');
    EditorRecommendation::factory()->create(['submission_id' => $test->submission->id, 'review_round_id' => $test->round->id, 'section_editor_id' => $test->editor->id, 'comments_to_eic' => 'REKOMENDASI-SE-RAHASIA']);

    test()->actingAs($test->eic)->post(route('journal.editorial.submissions.decide', [$test->journal, $test->submission]), [
        'decision'           => 'accept', 'comments_to_author' => 'Surat resmi editor kepada author.', 'internal_notes' => 'CATATAN-INTERNAL-EIC',
        'forward_review_ids' => [$first->id], 'forward_file_ids' => [$first->files->first()->id],
    ])->assertSessionHasNoErrors();
    test()->flushSession();

    return [$first, $second];
}

describe('blok Keputusan', function () {
    it('menampilkan jenis, surat, komentar reviewer yang diteruskan dengan label anonim, dan lampiran', function () {
        [$first] = decidedWithForwarding($this);

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertSee('Keputusan: Diterima')
            ->assertSee('Surat resmi editor kepada author.')
            ->assertSee('Reviewer 1')
            ->assertSee('Komentar pertama yang boleh dibaca author.')
            ->assertSee('Lampiran Reviewer 1 1')
            ->assertDontSee('Reviewer 2')
            ->assertDontSee('Komentar kedua yang tidak diteruskan.');
    });

    it('tidak membocorkan reviewer, komentar rahasia, catatan internal, rekomendasi SE, atau nama berkas asli', function () {
        decidedWithForwarding($this);

        $body = $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))->assertOk()->getContent();

        foreach (['Budi Rahasia', 'Siti Tersembunyi', 'budi', 'RAHASIA-UNTUK-EDITOR', 'CATATAN-INTERNAL-EIC', 'REKOMENDASI-SE-RAHASIA', 'catatan-budi-rahasia.pdf', 'catatan-siti.pdf', 'Revisi mayor', 'Terima'] as $secret) {
            expect(str_contains($body, $secret))->toBeFalse("bocor: {$secret}");
        }
    });

    it('menampilkan surat saja bila tidak ada review yang diteruskan', function () {
        authorReview($this, $this->reviewer, 'Komentar yang tidak diteruskan sama sekali.', 'a.pdf');
        EditorRecommendation::factory()->create(['submission_id' => $this->submission->id, 'review_round_id' => $this->round->id, 'section_editor_id' => $this->editor->id]);
        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $this->submission]), ['decision' => 'reject', 'comments_to_author' => 'Mohon maaf, naskah belum layak terbit.'])->assertSessionHasNoErrors();
        $this->flushSession();

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertSee('Keputusan: Ditolak')
            ->assertSee('Mohon maaf, naskah belum layak terbit.')
            ->assertDontSee('Komentar yang tidak diteruskan sama sekali.')
            ->assertDontSee('Reviewer 1');
    });

    it('tidak menampilkan blok bila belum ada keputusan, dan menampilkan hanya milik naskahnya sendiri', function () {
        $other = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::Rejected]);
        EditorialDecision::factory()->create(['submission_id' => $other->id, 'decision_stage' => 'review', 'decision' => 'reject', 'comments_to_author' => 'Surat untuk naskah lain.']);

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertOk()->assertDontSee('Keputusan:')->assertDontSee('Surat untuk naskah lain.');

        $this->actingAs($this->submission->author)->get(route('submissions.show', $other))->assertForbidden();
    });

    it('memberi notifikasi decision_made dan menampilkannya di riwayat dengan label tetap', function () {
        decidedWithForwarding($this);

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertSee('Keputusan editorial');

        expect(UserNotification::where('user_id', $this->submission->author_id)->where('type', 'decision_made')->count())->toBe(1);
    });
});

describe('unduh lampiran yang diteruskan', function () {
    it('mengunduh dengan nama netral', function () {
        [$first] = decidedWithForwarding($this);

        $response = $this->actingAs($this->submission->author)
            ->get(route('submissions.decision-files.download', [$this->submission, $first->files->first()]));

        $response->assertOk();
        expect($response->headers->get('content-disposition'))->toContain('Lampiran Reviewer 1 1.pdf')->not->toContain('budi');
    });

    it('menolak lampiran yang tidak diteruskan, milik naskah lain, atau diakses orang lain', function () {
        [$first, $second] = decidedWithForwarding($this);

        $this->actingAs($this->submission->author)->get(route('submissions.decision-files.download', [$this->submission, $second->files->first()]))->assertNotFound();

        $stranger = userWithRole(RoleSlug::Author, $this->journal);
        $this->actingAs($stranger)->get(route('submissions.decision-files.download', [$this->submission, $first->files->first()]))->assertForbidden();

        $this->actingAs($this->reviewer)->get(route('submissions.decision-files.download', [$this->submission, $first->files->first()]))->assertForbidden();
    });

    it('menolak berkas naskah biasa lewat rute lampiran keputusan', function () {
        decidedWithForwarding($this);
        $manuscript = SubmissionFile::factory()->create(['submission_id' => $this->submission->id]);

        $this->actingAs($this->submission->author)->get(route('submissions.decision-files.download', [$this->submission, $manuscript]))->assertNotFound();
    });

    it('mengarahkan tamu ke login', function () {
        [$first] = decidedWithForwarding($this);
        auth()->logout();

        $this->get(route('submissions.decision-files.download', [$this->submission, $first->files->first()]))->assertRedirect(route('login'));
    });
});

describe('keputusan revisi untuk author', function () {
    function requestRevision(object $test, string $decision = 'minor_revision', ?string $due = null): void
    {
        EditorRecommendation::factory()->create(['submission_id' => $test->submission->id, 'review_round_id' => $test->round->id, 'section_editor_id' => $test->editor->id]);
        test()->actingAs($test->eic)->post(route('journal.editorial.submissions.decide', [$test->journal, $test->submission]), [
            'decision'          => $decision, 'comments_to_author' => 'Mohon perbaiki bagian metode penelitian.',
            'revision_due_date' => $due ?? now()->addDays(14)->toDateString(),
        ])->assertSessionHasNoErrors();
        test()->flushSession();
    }

    it('menampilkan jenis revisi, surat, dan tenggat', function () {
        requestRevision($this, 'major_revision', now()->addDays(14)->toDateString());

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertSee('Keputusan: Revisi major')
            ->assertSee('Mohon perbaiki bagian metode penelitian.')
            ->assertSee('Tenggat revisi:')
            ->assertSee(now()->addDays(14)->translatedFormat('j F Y'))
            ->assertDontSee('Terlambat');
    });

    it('menandai terlambat bila tenggat lewat dan revisi belum dikirim', function () {
        requestRevision($this);
        SubmissionRevision::sole()->update(['due_date' => now()->subDays(3)]);

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertOk()->assertSee('Terlambat');
    });

    it('tidak menampilkan tenggat lagi setelah revisi dikirim', function () {
        requestRevision($this);
        SubmissionRevision::sole()->update(['status' => 'submitted']);

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertOk()->assertSee('Keputusan: Revisi minor')->assertDontSee('Tenggat revisi:');
    });

    it('tidak membocorkan data rahasia pada keputusan revisi', function () {
        $review = authorReview($this, $this->reviewer, 'Komentar yang boleh dibaca author.', 'rahasia-budi.pdf');
        EditorRecommendation::factory()->create(['submission_id' => $this->submission->id, 'review_round_id' => $this->round->id, 'section_editor_id' => $this->editor->id, 'comments_to_eic' => 'REKOMENDASI-SE-RAHASIA']);
        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $this->submission]), [
            'decision'           => 'minor_revision', 'comments_to_author' => 'Mohon perbaiki bagian metode penelitian.', 'internal_notes' => 'CATATAN-INTERNAL-EIC',
            'forward_review_ids' => [$review->id],
        ])->assertSessionHasNoErrors();
        $this->flushSession();

        $body = $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))->assertOk()->getContent();

        expect($body)->toContain('Komentar yang boleh dibaca author.')->toContain('Reviewer 1');
        foreach (['Budi Rahasia', 'RAHASIA-UNTUK-EDITOR', 'CATATAN-INTERNAL-EIC', 'REKOMENDASI-SE-RAHASIA', 'rahasia-budi.pdf'] as $secret) {
            expect(str_contains($body, $secret))->toBeFalse("bocor: {$secret}");
        }
    });

    it('menampilkan kartu Perlu Revisi di dasbor yang menaut ke daftar terfilter dengan jumlah yang sama', function () {
        requestRevision($this);
        $author = $this->submission->author;
        grantRole($author, RoleSlug::Author, $this->journal);

        $this->actingAs($author)->get(route('submissions.index'))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee(route('submissions.index', ['status' => 'revision_required']), false);

        $this->actingAs($author)->get(route('submissions.index', ['status' => 'revision_required']))
            ->assertOk()->assertSee($this->submission->display_title);
    });

    it('menjadikan kartu dan daftar milik masing-masing author saja', function () {
        requestRevision($this);
        $stranger = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($stranger)->get(route('submissions.index', ['status' => 'revision_required']))
            ->assertOk()->assertDontSee($this->submission->display_title);
    });
});
