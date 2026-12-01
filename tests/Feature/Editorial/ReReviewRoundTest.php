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
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);

    $this->first  = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Reviewer Pertama']));
    $this->second = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Reviewer Kedua']));
    $this->third  = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Reviewer Ketiga']));
    $this->fourth = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Reviewer Keempat']));
    $this->fresh  = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['name' => 'Reviewer Baru']));

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::RevisionSubmitted,
        'current_stage'     => 'revision_check',
        'section_editor_id' => $this->editor->id,
    ]);

    $this->original = SubmissionFile::factory()->create(['submission_id' => $this->submission->id, 'file_name' => 'naskah-awal.docx']);

    $this->round1  = ReviewRound::factory()->closed()->create(['submission_id' => $this->submission->id, 'started_at' => now()->subDays(30)]);
    $this->review1 = Review::factory()->completed()->create(['review_round_id' => $this->round1->id, 'reviewer_id' => $this->first->id, 'invited_by' => $this->editor->id, 'comments_to_author' => 'Komentar reviewer pertama ronde satu.']);
    $this->review2 = Review::factory()->completed()->create(['review_round_id' => $this->round1->id, 'reviewer_id' => $this->second->id, 'invited_by' => $this->editor->id, 'comments_to_author' => 'Komentar reviewer kedua ronde satu.']);
    Review::factory()->declined()->create(['review_round_id' => $this->round1->id, 'reviewer_id' => $this->third->id, 'invited_by' => $this->editor->id]);
    Review::factory()->cancelled()->create(['review_round_id' => $this->round1->id, 'reviewer_id' => $this->fourth->id, 'invited_by' => $this->editor->id]);

    EditorRecommendation::factory()->create(['submission_id' => $this->submission->id, 'review_round_id' => $this->round1->id, 'section_editor_id' => $this->editor->id, 'recommendation' => 'major_revision']);
    $decision = EditorialDecision::factory()->create([
        'submission_id'  => $this->submission->id, 'review_round_id' => $this->round1->id,
        'decision_stage' => 'review', 'decision' => 'major_revision',
    ]);
    $this->revision = SubmissionRevision::factory()->submitted()->create([
        'submission_id'   => $this->submission->id, 'editorial_decision_id' => $decision->id,
        'author_response' => 'Kami telah menulis ulang bagian metode sesuai saran reviewer.',
    ]);
    $this->revisionFile = SubmissionFile::factory()->create([
        'submission_id' => $this->submission->id, 'revision_id' => $this->revision->id,
        'file_stage'    => 'revision', 'file_name' => 'naskah-revisi.docx', 'visible_to_reviewer' => true,
    ]);
    $this->revisionSupplement = SubmissionFile::factory()->supplementary()->create([
        'submission_id' => $this->submission->id, 'revision_id' => $this->revision->id,
        'file_stage'    => 'revision', 'file_name' => 'data-pendukung.csv',
    ]);
    foreach ([$this->original, $this->revisionFile, $this->revisionSupplement] as $file) {
        Storage::disk('s3')->put($file->storage_path, 'isi');
    }
});

function startReReview(object $test, array $data = [], $as = null)
{
    return test()->actingAs($as ?? $test->editor)->post(
        route('journal.editorial.assigned.revision-check', [$test->journal, $test->submission]),
        $data + ['needs_re_review' => '1', 'confirm_anonymized' => '1', 'check_notes' => 'Revisi besar, perlu ditelaah ulang.']
    );
}

it('menolak ronde ulang tanpa konfirmasi berkas revisi bebas identitas author', function () {
    startReReview($this, ['confirm_anonymized' => ''])->assertSessionHasErrors('confirm_anonymized');

    expect(ReviewRound::where('submission_id', $this->submission->id)->where('round_number', 2)->exists())->toBeFalse()
        ->and($this->submission->fresh()->status->value)->toBe('revision_submitted');
});

it('meneruskan berkas pendukung revisi pilihan Section Editor ke reviewer ronde ulang', function () {
    startReReview($this, ['forward_supplementary_ids' => [$this->revisionSupplement->id]])->assertSessionHasNoErrors();

    $review = round2($this)->reviews()->where('reviewer_id', $this->first->id)->sole();
    $this->actingAs($this->first)->post(route('journal.review.invitations.accept', [$this->journal, $review]));

    expect($this->revisionSupplement->fresh()->visible_to_reviewer)->toBeTrue();

    $this->actingAs($this->first)->get(route('journal.review.show', [$this->journal, $review]))
        ->assertSee("Berkas pendukung 1 BR-{$this->submission->id}.csv")
        ->assertDontSee('data-pendukung.csv');
    $this->get(route('journal.review.files.download', [$this->journal, $review, $this->revisionSupplement]))
        ->assertDownload("Berkas pendukung 1 BR-{$this->submission->id}.csv");
});

it('menolak berkas yang bukan pendukung revisi ini saat meneruskan', function () {
    startReReview($this, ['forward_supplementary_ids' => [$this->original->id]])->assertSessionHasErrors('forward_supplementary_ids');

    expect(ReviewRound::where('submission_id', $this->submission->id)->where('round_number', 2)->exists())->toBeFalse();
});

it('mengabaikan pilihan berkas bila revisi tidak direview ulang', function () {
    startReReview($this, ['needs_re_review' => '0', 'recommendation' => 'accept', 'forward_supplementary_ids' => [$this->revisionSupplement->id]])->assertSessionHasNoErrors();

    expect($this->revisionSupplement->fresh()->visible_to_reviewer)->toBeFalse();
});

function round2(object $test): ReviewRound
{
    return ReviewRound::where('submission_id', $test->submission->id)->where('round_number', 2)->firstOrFail();
}

describe('memulai ronde ulang', function () {
    it('membuat ronde 2, menandai revisi, memindahkan naskah ke respons reviewer, tanpa rekomendasi baru', function () {
        startReReview($this)->assertRedirect()->assertSessionHasNoErrors();

        $round = round2($this);
        expect($round->status)->toBe('open')->and($round->started_at)->not->toBeNull()->and($round->closed_at)->toBeNull();

        $revision = $this->revision->fresh();
        expect($revision->status)->toBe('checked')
            ->and($revision->needs_re_review)->toBeTrue()
            ->and($revision->check_notes)->toBe('Revisi besar, perlu ditelaah ulang.')
            ->and($revision->checked_by)->toBe($this->editor->id);

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::InReview)
            ->and($submission->current_stage)->toBe('reviewer_response')
            ->and($submission->due_at)->not->toBeNull();

        expect(EditorRecommendation::count())->toBe(1)
            ->and($this->round1->fresh()->status)->toBe('closed')
            ->and(UserNotification::where('user_id', $this->eic->id)->count())->toBe(0);

        $log = SubmissionLog::where('action', 'revision_checked')->sole();
        expect($log->from_status)->toBe('revision_submitted')->and($log->to_status)->toBe('in_review')
            ->and($log->meta['needs_re_review'])->toBeTrue()->and($log->meta['carried_over_reviewers'])->toBe(2);
    });

    it('mengundang kembali otomatis reviewer ronde 1 yang review-nya selesai, tidak yang menolak atau dibatalkan', function () {
        startReReview($this);

        $reviews = Review::where('review_round_id', round2($this)->id)->orderBy('reviewer_id')->get();
        expect($reviews->pluck('reviewer_id')->sort()->values()->all())->toBe(collect([$this->first->id, $this->second->id])->sort()->values()->all());

        foreach ($reviews as $review) {
            expect($review->status)->toBe('invited')
                ->and($review->invited_by)->toBe($this->editor->id)
                ->and($review->response_due_at)->not->toBeNull()
                ->and($review->recommendation)->toBeNull();
        }

        foreach ([$this->first, $this->second] as $reviewer) {
            expect(UserNotification::where('user_id', $reviewer->id)->where('type', 'reviewer_invited')->count())->toBe(1);
        }
        foreach ([$this->third, $this->fourth] as $reviewer) {
            expect(UserNotification::where('user_id', $reviewer->id)->count())->toBe(0);
        }

        expect(SubmissionLog::where('action', 'reviewer_invited')->get()->every(fn ($log) => $log->meta['carried_over'] === true))->toBeTrue()
            ->and(SubmissionLog::where('action', 'reviewer_invited')->count())->toBe(2);
    });

    it('tidak menyentuh review ronde 1', function () {
        startReReview($this);

        expect($this->review1->fresh()->status)->toBe('completed')
            ->and($this->review1->fresh()->comments_to_author)->toBe('Komentar reviewer pertama ronde satu.')
            ->and(Review::where('review_round_id', $this->round1->id)->count())->toBe(4);
    });

    it('melewati reviewer yang tidak lagi memenuhi syarat', function (string $case) {
        match ($case) {
            'akun nonaktif'       => $this->first->update(['is_active' => false]),
            'peran dinonaktifkan' => $this->first->journalRoles()->update(['status' => 'inactive']),
            'jadi penulis'        => $this->submission->update(['author_id' => $this->first->id]),
        };

        startReReview($this)->assertSessionHasNoErrors();

        $ids = Review::where('review_round_id', round2($this)->id)->pluck('reviewer_id')->all();
        expect($ids)->toBe([$this->second->id]);
    })->with(['akun nonaktif', 'peran dinonaktifkan', 'jadi penulis']);

    it('tetap membuat ronde bila tidak ada reviewer yang bisa dibawa, dan naskah muncul sebagai perlu reviewer', function () {
        $this->review1->update(['status' => 'cancelled']);
        $this->review2->update(['status' => 'cancelled']);

        startReReview($this)->assertSessionHasNoErrors();

        expect(Review::where('review_round_id', round2($this)->id)->count())->toBe(0)
            ->and(Submission::needsReviewer()->whereKey($this->submission->id)->exists())->toBeTrue();
    });

    it('membuat ronde 1 bila belum pernah ada ronde (diputuskan EIC sebelum review)', function () {
        EditorRecommendation::query()->delete();
        Review::query()->delete();
        $this->round1->delete();

        startReReview($this)->assertSessionHasNoErrors();

        $round = ReviewRound::where('submission_id', $this->submission->id)->sole();
        expect($round->round_number)->toBe(1)->and($round->status)->toBe('open')
            ->and($round->triggeringRevision()?->id)->toBe($this->revision->id)
            ->and(Review::count())->toBe(0);
    });

    it('bersifat final: pemeriksaan kedua tidak membuat ronde lagi', function () {
        startReReview($this)->assertSessionHasNoErrors();
        startReReview($this)->assertForbidden();

        expect(ReviewRound::where('submission_id', $this->submission->id)->count())->toBe(2)
            ->and(SubmissionLog::where('action', 'revision_checked')->count())->toBe(1);
    });

    it('menolak pilihan review ulang yang tidak valid atau kosong', function (mixed $value) {
        startReReview($this, ['needs_re_review' => $value])->assertSessionHasErrors('needs_re_review');

        expect(ReviewRound::where('submission_id', $this->submission->id)->count())->toBe(1)
            ->and($this->revision->fresh()->status)->toBe('submitted');
    })->with(['', 'mungkin']);

    it('tidak butuh rekomendasi saat review ulang, dan mengabaikannya bila dikirim', function () {
        startReReview($this, ['recommendation' => 'accept'])->assertSessionHasNoErrors();

        expect(EditorRecommendation::count())->toBe(1);
    });

    it('tanpa review ulang tetap butuh rekomendasi', function () {
        startReReview($this, ['needs_re_review' => '0'])->assertSessionHasErrors('recommendation');
    });

    it('hanya SE yang bertugas yang boleh memulai ronde ulang', function (string $who) {
        $user = match ($who) {
            'SE lain'  => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'EIC'      => $this->eic,
            'reviewer' => $this->first,
            'author'   => $this->submission->author,
        };

        startReReview($this, [], $user)->assertForbidden();

        expect(ReviewRound::where('submission_id', $this->submission->id)->count())->toBe(1);
    })->with(['SE lain', 'EIC', 'reviewer', 'author']);
});

describe('SE mengelola ronde ulang', function () {
    it('membatalkan undangan otomatis dan mengundang reviewer lain', function () {
        startReReview($this);
        $auto = Review::where('review_round_id', round2($this)->id)->where('reviewer_id', $this->second->id)->sole();

        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.reviews.cancel', [$this->journal, $this->submission, $auto]))->assertSessionHasNoErrors();
        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.reviewers.invite', [$this->journal, $this->submission]), ['reviewer_id' => $this->fresh->id])->assertSessionHasNoErrors();

        expect($auto->fresh()->status)->toBe('cancelled')
            ->and(Review::where('review_round_id', round2($this)->id)->where('reviewer_id', $this->fresh->id)->value('status'))->toBe('invited')
            ->and(Review::where('review_round_id', round2($this)->id)->count())->toBe(3)
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::InReview);
    });

    it('menampilkan ronde terpisah dan boleh mengundang ulang reviewer yang dibatalkan di ronde ini', function () {
        startReReview($this);
        $auto = Review::where('review_round_id', round2($this)->id)->where('reviewer_id', $this->second->id)->sole();
        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.reviews.cancel', [$this->journal, $this->submission, $auto]));

        $page = $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission, 'cari_reviewer' => 'Reviewer Kedua']));
        $page->assertOk()->assertSee('Ronde 1')->assertSee('Ronde 2 (berjalan)')->assertSee('Undang ulang');

        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.reviewers.invite', [$this->journal, $this->submission]), ['reviewer_id' => $this->second->id])->assertSessionHasNoErrors();
        expect($auto->fresh()->status)->toBe('invited');
    });

    it('tidak menampilkan tombol batal untuk review ronde yang sudah ditutup', function () {
        startReReview($this);

        $html = $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))->getContent();

        expect(substr_count($html, 'Batalkan undangan reviewer ini?'))->toBe(2);
    });
});

describe('reviewer di ronde ulang', function () {
    beforeEach(function () {
        startReReview($this);
        $this->flushSession();
        $this->newReview = Review::where('review_round_id', round2($this)->id)->where('reviewer_id', $this->first->id)->sole();
    });

    it('menerima undangan ronde ulang seperti undangan biasa', function () {
        $this->actingAs($this->first)->get(route('journal.review.invitations', $this->journal))->assertOk()->assertSee($this->submission->display_title);

        $this->actingAs($this->first)->post(route('journal.review.invitations.accept', [$this->journal, $this->newReview]))->assertSessionHasNoErrors();

        expect($this->newReview->fresh()->status)->toBe('accepted');
    });

    it('melihat balasan author dan berkas revisi saja, bukan naskah awal atau berkas pendukung revisi', function () {
        $this->actingAs($this->first)->post(route('journal.review.invitations.accept', [$this->journal, $this->newReview]));

        $this->actingAs($this->first)->get(route('journal.review.show', [$this->journal, $this->newReview]))
            ->assertOk()
            ->assertSee('Balasan author')
            ->assertSee('Kami telah menulis ulang bagian metode sesuai saran reviewer.')
            ->assertSee("Naskah revisi BR-{$this->submission->id}.docx")->assertDontSee('naskah-revisi.docx')
            ->assertDontSee('naskah-awal.docx')
            ->assertDontSee('data-pendukung.csv');
    });

    it('menampilkan balasan author di atas kartu review, sebelum dan sesudah review dikirim', function () {
        $this->actingAs($this->first)->post(route('journal.review.invitations.accept', [$this->journal, $this->newReview]));
        $url = route('journal.review.show', [$this->journal, $this->newReview]);

        $this->actingAs($this->first)->get($url)->assertSeeInOrder(['Balasan author', 'Kirim review', 'Abstrak']);

        $this->newReview->refresh()->update(['status' => 'completed', 'recommendation' => 'accept', 'comments_to_author' => 'Sudah baik sekali.', 'submitted_at' => now()]);

        $this->actingAs($this->first)->get($url)->assertSeeInOrder(['Balasan author', 'Review Anda', 'Abstrak']);
    });

    it('mengunduh berkas revisi tetapi tidak naskah awal atau berkas pendukung di ronde ulang', function () {
        $this->actingAs($this->first)->post(route('journal.review.invitations.accept', [$this->journal, $this->newReview]));

        $this->actingAs($this->first)->get(route('journal.review.files.download', [$this->journal, $this->newReview, $this->revisionFile]))->assertOk();
        $this->actingAs($this->first)->get(route('journal.review.files.download', [$this->journal, $this->newReview, $this->original]))->assertForbidden();
        $this->actingAs($this->first)->get(route('journal.review.files.download', [$this->journal, $this->newReview, $this->revisionSupplement]))->assertForbidden();
    });

    it('di ronde 1 hanya melihat naskah awal, bukan berkas revisi', function () {
        $this->actingAs($this->first)->get(route('journal.review.show', [$this->journal, $this->review1]))
            ->assertOk()
            ->assertSee("Naskah utama BR-{$this->submission->id}.docx")->assertDontSee('naskah-awal.docx')
            ->assertDontSee("Naskah revisi BR-{$this->submission->id}")
            ->assertDontSee('Balasan author');

        $this->actingAs($this->first)->get(route('journal.review.files.download', [$this->journal, $this->review1, $this->original]))->assertOk();
        $this->actingAs($this->first)->get(route('journal.review.files.download', [$this->journal, $this->review1, $this->revisionFile]))->assertForbidden();
    });

    it('tidak melihat review reviewer lain maupun identitas author', function () {
        $this->actingAs($this->first)->post(route('journal.review.invitations.accept', [$this->journal, $this->newReview]));

        $page = $this->actingAs($this->first)->get(route('journal.review.show', [$this->journal, $this->newReview]))->assertOk();
        $body = $page->getContent();

        foreach (['Komentar reviewer kedua ronde satu.', 'Reviewer Kedua', $this->submission->author->name, $this->submission->author->email] as $secret) {
            expect(str_contains($body, $secret))->toBeFalse("bocor: {$secret}");
        }
    });

    it('tidak bisa membuka review ronde baru milik reviewer lain', function () {
        $this->actingAs($this->fresh)->get(route('journal.review.show', [$this->journal, $this->newReview]))->assertNotFound();
    });

    it('tidak bisa lagi mengedit review ronde 1 yang sudah ditutup', function () {
        $this->actingAs($this->first)->put(route('journal.review.update', [$this->journal, $this->review1]), [
            'recommendation' => 'accept', 'comments_to_author' => 'Diubah setelah ronde satu ditutup oleh reviewer.',
        ]);

        expect($this->review1->fresh()->comments_to_author)->toBe('Komentar reviewer pertama ronde satu.');
    });

    it('menyelesaikan siklus: review ronde 2, rekomendasi SE, lalu keputusan EIC', function () {
        $this->actingAs($this->first)->post(route('journal.review.invitations.accept', [$this->journal, $this->newReview]))->assertSessionHasNoErrors();
        attachReviewFile($this->newReview);
        $this->actingAs($this->first)->post(route('journal.review.submit', [$this->journal, $this->newReview]), [
            'recommendation' => 'accept', 'comments_to_author' => 'Revisi sudah memadai, layak diterima.', 'comments_to_editor' => 'Catatan rahasia ronde dua.',
        ])->assertSessionHasNoErrors();

        $secondInvite = Review::where('review_round_id', round2($this)->id)->where('reviewer_id', $this->second->id)->sole();
        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.reviews.cancel', [$this->journal, $this->submission, $secondInvite]));

        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.recommendation.store', [$this->journal, $this->submission]), [
            'recommendation' => 'accept', 'comments_to_eic' => 'Layak diterima setelah ronde dua.',
        ])->assertSessionHasNoErrors();

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::AwaitingDecision)
            ->and(round2($this)->status)->toBe('closed')
            ->and(EditorRecommendation::latest('id')->first()->review_round_id)->toBe(round2($this)->id);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()->assertSee('Putuskan naskah')->assertDontSee('belum mengirim rekomendasi');

        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $this->submission]), [
            'decision'           => 'accept', 'comments_to_author' => 'Naskah diterima setelah dua ronde review.',
            'forward_review_ids' => [$this->newReview->id],
        ])->assertSessionHasNoErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InCopyediting)
            ->and($this->newReview->fresh()->forward_to_author)->toBeTrue()
            ->and($this->review1->fresh()->forward_to_author)->toBeFalse();
    });

    it('EIC memutuskan tanpa rekomendasi di ronde baru perlu konfirmasi', function () {
        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $this->submission]), [
            'decision' => 'reject', 'comments_to_author' => 'Naskah ditolak pada ronde dua.',
        ])->assertSessionHasErrors('confirm_without_recommendation');
    });
});

describe('revisi pemicu ronde', function () {
    it('ronde pertama tidak punya revisi pemicu, ronde ulang menunjuk revisi yang memicunya', function () {
        startReReview($this);

        expect($this->round1->triggeringRevision())->toBeNull()
            ->and(round2($this)->triggeringRevision()?->id)->toBe($this->revision->id);
    });

    it('revisi yang diperiksa tanpa review ulang tidak menjadi pemicu', function () {
        $this->revision->update(['status' => 'checked', 'needs_re_review' => false, 'checked_at' => now()->subHour()]);
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round_number' => 2, 'started_at' => now()]);

        expect($round->triggeringRevision())->toBeNull();
    });
});
