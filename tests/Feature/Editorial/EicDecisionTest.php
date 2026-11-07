<?php

use App\Enums\DeadlineStage;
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
use App\Models\UserNotification;
use App\Services\EditorialDecider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic      = userWithRole(RoleSlug::Eic, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::AwaitingDecision,
        'current_stage'     => 'eic_decision',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round = ReviewRound::factory()->closed()->create(['submission_id' => $this->submission->id]);
});

/** Review yang dikirim lewat alur HTTP sungguhan (ronde sementara dibuka), dengan satu lampiran. */
function decisionReview(object $test, $reviewer = null, string $attachment = 'anotasi-budi.pdf'): Review
{
    $reviewer ??= $test->reviewer;
    $test->round->update(['status' => 'open', 'closed_at' => null]);
    $test->submission->update(['status' => SubmissionStatus::InReview]);

    $review = Review::factory()->accepted()->create(['review_round_id' => $test->round->id, 'reviewer_id' => $reviewer->id, 'invited_by' => $test->editor->id]);
    test()->actingAs($reviewer)->post(route('journal.review.attachments.store', [$test->journal, $review]), ['file' => UploadedFile::fake()->create($attachment, 50, 'application/pdf')]);
    test()->actingAs($reviewer)->post(route('journal.review.submit', [$test->journal, $review]), [
        'recommendation'     => 'minor_revision',
        'comments_to_author' => 'Komentar publik reviewer untuk author.',
        'comments_to_editor' => 'Catatan rahasia reviewer untuk editor.',
    ])->assertSessionHasNoErrors();

    $test->round->update(['status' => 'closed', 'closed_at' => now()]);
    $test->submission->update(['status' => SubmissionStatus::AwaitingDecision]);

    return $review->fresh();
}

function recommended(object $test): void
{
    EditorRecommendation::factory()->create([
        'submission_id'     => $test->submission->id, 'review_round_id' => $test->round->id,
        'section_editor_id' => $test->editor->id, 'recommendation' => 'accept',
    ]);
}

function decideUrl(object $test): string
{
    return route('journal.editorial.submissions.decide', [$test->journal, $test->submission]);
}

function decide(object $test, array $data = [], $as = null)
{
    return test()->actingAs($as ?? $test->eic)->post(decideUrl($test), $data + [
        'decision'           => 'accept',
        'comments_to_author' => 'Terima kasih, naskah Anda kami terima.',
    ]);
}

describe('halaman Menunggu Keputusan', function () {
    it('hanya memuat naskah awaiting_decision jurnal ini, dengan rekomendasi SE', function () {
        recommended($this);
        $inReview = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InReview, 'title' => 'Naskah Masih Direview']);
        $foreign  = Submission::factory()->submitted()->create(['status' => SubmissionStatus::AwaitingDecision, 'title' => 'Naskah Jurnal Lain']);

        $this->actingAs($this->eic)->get(route('journal.editorial.decisions', $this->journal))
            ->assertOk()
            ->assertSee($this->submission->display_title)
            ->assertSee('Terima')
            ->assertDontSee('Naskah Masih Direview')
            ->assertDontSee('Naskah Jurnal Lain');
    });

    it('menunjukkan "Belum ada" bila SE belum merekomendasikan, dan memenuhi pencarian', function () {
        $this->actingAs($this->eic)->get(route('journal.editorial.decisions', [$this->journal, 'q' => 'tidak-ada-judul-ini']))
            ->assertOk()->assertDontSee($this->submission->display_title);

        $this->actingAs($this->eic)->get(route('journal.editorial.decisions', $this->journal))
            ->assertOk()->assertSee('Belum ada');
    });

    it('hanya untuk EIC', function (RoleSlug $role) {
        $user = userWithRole($role, $this->journal);

        $this->actingAs($user)->get(route('journal.editorial.decisions', $this->journal))->assertForbidden();
    })->with([RoleSlug::SectionEditor, RoleSlug::Reviewer, RoleSlug::Author]);

    it('jumlah kartu dasbor EIC sama dengan daftar dan menaut ke halaman itu', function () {
        Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::AwaitingDecision]);

        $response = $this->actingAs($this->eic)->get(route('dashboard'))->assertOk();

        $response->assertSee('Menunggu Keputusan')->assertSee(route('journal.editorial.decisions', $this->journal), false);

        $list = $this->actingAs($this->eic)->get(route('journal.editorial.decisions', $this->journal));
        $list->assertSee('Menampilkan 1–2 dari 2');
    });

    it('menautkan menu Menunggu Keputusan di sidebar EIC', function () {
        $this->actingAs($this->eic)->get(route('journal.editorial.decisions', $this->journal))
            ->assertSee(route('journal.editorial.decisions', $this->journal), false);
    });
});

describe('keputusan accept dan reject', function () {
    it('menerima: menyimpan keputusan, menutup stage, mencatat log, dan memberi tahu author', function () {
        recommended($this);

        decide($this, ['internal_notes' => 'Catatan internal EIC.'])->assertRedirect()->assertSessionHasNoErrors();

        $decision = EditorialDecision::sole();
        expect($decision->submission_id)->toBe($this->submission->id)
            ->and($decision->review_round_id)->toBe($this->round->id)
            ->and($decision->editor_id)->toBe($this->eic->id)
            ->and($decision->decision_stage)->toBe('review')
            ->and($decision->decision)->toBe('accept')
            ->and($decision->comments_to_author)->toBe('Terima kasih, naskah Anda kami terima.')
            ->and($decision->internal_notes)->toBe('Catatan internal EIC.');

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::InCopyediting)
            ->and($submission->current_stage)->toBe('copyediting');

        $log = SubmissionLog::where('action', 'decision_made')->sole();
        expect($log->user_id)->toBe($this->eic->id)
            ->and($log->from_status)->toBe('awaiting_decision')
            ->and($log->to_status)->toBe('in_copyediting')
            ->and($log->meta['without_recommendation'])->toBeFalse();

        $notification = UserNotification::where('user_id', $this->submission->author_id)->where('type', 'decision_made')->sole();
        expect($notification->title)->toBe('Naskah Anda diterima');
    });

    it('menolak: status rejected tanpa tahap dan tenggat', function () {
        recommended($this);

        decide($this, ['decision' => 'reject', 'comments_to_author' => 'Mohon maaf, naskah belum memenuhi standar.'])->assertSessionHasNoErrors();

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::Rejected)
            ->and($submission->current_stage)->toBeNull()
            ->and($submission->due_at)->toBeNull()
            ->and(UserNotification::where('type', 'decision_made')->sole()->title)->toBe('Naskah Anda ditolak');
    });

    it('memutuskan tanpa rekomendasi SE hanya setelah konfirmasi', function () {
        decide($this)->assertSessionHasErrors('confirm_without_recommendation');
        expect(EditorialDecision::count())->toBe(0)->and($this->submission->fresh()->status)->toBe(SubmissionStatus::AwaitingDecision);

        decide($this, ['confirm_without_recommendation' => '1'])->assertSessionHasNoErrors();

        expect(SubmissionLog::where('action', 'decision_made')->sole()->meta['without_recommendation'])->toBeTrue();
    });

    it('boleh memutuskan dari in_review dan menutup ronde yang masih terbuka', function () {
        $this->submission->update(['status' => SubmissionStatus::InReview, 'current_stage' => 'review']);
        $this->round->update(['status' => 'open', 'closed_at' => null]);
        $pending = Review::factory()->accepted()->create(['review_round_id' => $this->round->id]);

        decide($this, ['decision' => 'reject', 'confirm_without_recommendation' => '1', 'comments_to_author' => 'Naskah di luar ruang lingkup jurnal.'])->assertSessionHasNoErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Rejected)
            ->and($this->round->fresh()->status)->toBe('closed')
            ->and($this->round->fresh()->closed_at)->not->toBeNull()
            ->and($pending->fresh()->status)->toBe('accepted');
    });

    it('boleh memutuskan dari in_review tanpa ronde sama sekali', function () {
        $this->round->delete();
        $this->submission->update(['status' => SubmissionStatus::InReview]);

        decide($this, ['confirm_without_recommendation' => '1'])->assertSessionHasNoErrors();

        expect(EditorialDecision::sole()->review_round_id)->toBeNull()
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::InCopyediting);
    });

    it('menolak masukan tidak valid', function (array $data, string $field) {
        recommended($this);

        decide($this, $data)->assertSessionHasErrors($field);

        expect(EditorialDecision::count())->toBe(0);
    })->with([
        'keputusan kosong'      => [['decision' => ''], 'decision'],
        'keputusan tak dikenal' => [['decision' => 'publish'], 'decision'],
        'surat kosong'          => [['comments_to_author' => ''], 'comments_to_author'],
        'surat terlalu pendek'  => [['comments_to_author' => 'ok'], 'comments_to_author'],
    ]);

    it('hanya satu keputusan walau dikirim dua kali', function () {
        recommended($this);

        decide($this)->assertSessionHasNoErrors();
        $this->actingAs($this->eic)->post(decideUrl($this), ['decision' => 'reject', 'comments_to_author' => 'Keputusan kedua yang seharusnya ditolak.'])->assertForbidden();

        expect(EditorialDecision::count())->toBe(1)
            ->and(EditorialDecision::sole()->decision)->toBe('accept')
            ->and(UserNotification::where('type', 'decision_made')->count())->toBe(1);
    });

    it('mengabaikan keputusan dari EIC kedua bila naskah sudah diputuskan di antara pemeriksaan dan transaksi', function () {
        recommended($this);
        $decider = app(EditorialDecider::class);
        $this->submission->update(['status' => SubmissionStatus::Rejected]);

        expect($decider->decide($this->submission, $this->eic, 'accept', 'Surat keputusan kedua untuk author.', null, [], [], false))->toBeFalse();
        expect(EditorialDecision::count())->toBe(0);
    });

    it('menolak status yang tidak bisa diputuskan', function (SubmissionStatus $status) {
        recommended($this);
        $this->submission->update(['status' => $status]);

        decide($this)->assertForbidden();

        expect(EditorialDecision::count())->toBe(0);
    })->with([SubmissionStatus::Submitted, SubmissionStatus::RevisionRequired, SubmissionStatus::InCopyediting, SubmissionStatus::Rejected]);
});

describe('otorisasi dan isolasi', function () {
    it('menolak SE, reviewer, author, EIC jurnal lain, dan EIC yang menulis naskah itu', function (string $who) {
        recommended($this);
        $user = match ($who) {
            'SE'              => $this->editor,
            'reviewer'        => $this->reviewer,
            'author'          => $this->submission->author,
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
            'EIC penulis'     => tap($this->submission->author, fn ($author) => grantRole($author, RoleSlug::Eic, $this->journal)),
        };

        $this->actingAs($user)->post(decideUrl($this), ['decision' => 'accept', 'comments_to_author' => 'Terima kasih, naskah diterima.'])->assertForbidden();

        expect(EditorialDecision::count())->toBe(0);
    })->with(['SE', 'reviewer', 'author', 'EIC jurnal lain', 'EIC penulis']);

    it('mengarahkan tamu ke login', function () {
        $this->post(decideUrl($this), ['decision' => 'accept'])->assertRedirect(route('login'));
    });

    it('menolak EIC yang peran EIC-nya dinonaktifkan', function () {
        recommended($this);
        $this->eic->journalRoles()->update(['status' => 'inactive']);

        decide($this)->assertForbidden();

        expect(EditorialDecision::count())->toBe(0);
    });

    it('memberi 404 untuk naskah jurnal lain di URL jurnal ini', function () {
        $foreign = Submission::factory()->submitted()->create(['status' => SubmissionStatus::AwaitingDecision]);

        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $foreign]), ['decision' => 'accept', 'comments_to_author' => 'Terima kasih, naskah diterima.'])->assertNotFound();
    });
});

describe('kurasi komentar dan lampiran untuk author', function () {
    it('hanya meneruskan review dan lampiran yang dipilih EIC', function () {
        recommended($this);
        $second = userWithRole(RoleSlug::Reviewer, $this->journal);
        $first  = decisionReview($this);
        $other  = decisionReview($this, $second, 'anotasi-siti.pdf');

        $firstFile = $first->files->first();

        decide($this, ['forward_review_ids' => [$first->id], 'forward_file_ids' => [$firstFile->id]])->assertSessionHasNoErrors();

        expect($first->fresh()->forward_to_author)->toBeTrue()
            ->and($other->fresh()->forward_to_author)->toBeFalse()
            ->and($firstFile->fresh()->visible_to_author)->toBeTrue()
            ->and($other->files->first()->fresh()->visible_to_author)->toBeFalse()
            ->and(SubmissionLog::where('action', 'decision_made')->sole()->meta['forwarded_reviews'])->toBe(1);
    });

    it('tidak meneruskan apa pun bila tidak ada yang dipilih', function () {
        recommended($this);
        $review = decisionReview($this);

        decide($this)->assertSessionHasNoErrors();

        expect($review->fresh()->forward_to_author)->toBeFalse()
            ->and($review->files->first()->fresh()->visible_to_author)->toBeFalse();
    });

    it('menolak review dari naskah atau ronde lain, review belum selesai, dan lampiran dari review yang tidak diteruskan', function (string $case) {
        recommended($this);
        $own     = decisionReview($this);
        $foreign = Review::factory()->completed()->create();
        $pending = Review::factory()->accepted()->create(['review_round_id' => $this->round->id]);

        $data = match ($case) {
            'review naskah lain'    => ['forward_review_ids' => [$foreign->id]],
            'review belum selesai'  => ['forward_review_ids' => [$pending->id]],
            'lampiran tanpa review' => ['forward_file_ids' => [$own->files->first()->id]],
            'lampiran asing'        => ['forward_review_ids' => [$own->id], 'forward_file_ids' => [SubmissionFile::factory()->create()->id]],
        };

        decide($this, $data)->assertSessionHasErrors();

        expect(EditorialDecision::count())->toBe(0)
            ->and($own->fresh()->forward_to_author)->toBeFalse()
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::AwaitingDecision);
    })->with(['review naskah lain', 'review belum selesai', 'lampiran tanpa review', 'lampiran asing']);

    it('menolak meneruskan review bila tidak ada ronde', function () {
        $this->round->delete();
        $this->submission->update(['status' => SubmissionStatus::InReview]);

        decide($this, ['confirm_without_recommendation' => '1', 'forward_review_ids' => [1]])->assertSessionHasErrors('forward_review_ids');
    });
});

describe('tampilan detail EIC', function () {
    it('menampilkan rekomendasi SE, form keputusan, dan peringatan bila belum ada rekomendasi', function () {
        decisionReview($this);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Putuskan naskah')
            ->assertSee('belum mengirim rekomendasi')
            ->assertSee('anotasi-budi.pdf')
            ->assertSee('Catatan rahasia reviewer untuk editor.');

        recommended($this);
        EditorRecommendation::first()->update(['comments_to_eic' => 'Menurut saya layak diterima.']);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Menurut saya layak diterima.')
            ->assertDontSee('belum mengirim rekomendasi');
    });

    it('menampilkan keputusan dan catatan internal tanpa form setelah diputuskan', function () {
        recommended($this);
        decide($this, ['internal_notes' => 'Catatan internal EIC.']);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Keputusan: Diterima')
            ->assertSee('Catatan internal EIC.')
            ->assertDontSee('Putuskan naskah');
    });
});

describe('keputusan revisi minor dan major', function () {
    it('membuat revisi naskah, memindahkan status ke perlu revisi, dan memberi tahu author', function (string $decision, string $label) {
        recommended($this);
        $due = now()->addDays(20)->toDateString();

        decide($this, ['decision' => $decision, 'revision_due_date' => $due, 'comments_to_author' => 'Mohon perbaiki bagian metode dan pembahasan.'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $record = EditorialDecision::sole();
        expect($record->decision)->toBe($decision)->and($record->decision_stage)->toBe('review');

        $revision = $record->revision;
        expect($revision->submission_id)->toBe($this->submission->id)
            ->and($revision->revision_number)->toBe(1)
            ->and($revision->status)->toBe('awaiting_author')
            ->and($revision->due_date->toDateString())->toBe($due)
            ->and($revision->needs_re_review)->toBeNull();

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::RevisionRequired)
            ->and($submission->current_stage)->toBe('revision')
            ->and($submission->due_at->toDateString())->toBe($due)
            ->and($this->round->fresh()->status)->toBe('closed');

        $log = SubmissionLog::where('action', 'decision_made')->sole();
        expect($log->to_status)->toBe('revision_required')->and($log->meta['decision'])->toBe($decision);

        $notification = UserNotification::where('user_id', $this->submission->author_id)->sole();
        expect($notification->type)->toBe('revision_requested')->and($notification->title)->toContain($label);
    })->with([['minor_revision', 'revisi minor'], ['major_revision', 'revisi major']]);

    it('menutup ronde yang masih terbuka bila diputuskan dari in_review', function () {
        $this->submission->update(['status' => SubmissionStatus::InReview]);
        $this->round->update(['status' => 'open', 'closed_at' => null]);

        decide($this, ['decision' => 'major_revision', 'confirm_without_recommendation' => '1'])->assertSessionHasNoErrors();

        expect($this->round->fresh()->status)->toBe('closed')
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::RevisionRequired);
    });

    it('boleh tanpa tenggat', function () {
        recommended($this);

        decide($this, ['decision' => 'minor_revision', 'revision_due_date' => ''])->assertSessionHasNoErrors();

        expect(EditorialDecision::sole()->revision->due_date)->toBeNull()
            ->and($this->submission->fresh()->due_at)->toBeNull();
    });

    it('menolak tenggat yang sudah lewat atau bukan tanggal', function (string $value) {
        recommended($this);

        decide($this, ['decision' => 'minor_revision', 'revision_due_date' => $value])->assertSessionHasErrors('revision_due_date');

        expect(EditorialDecision::count())->toBe(0)->and($this->submission->fresh()->status)->toBe(SubmissionStatus::AwaitingDecision);
    })->with([now()->subDay()->toDateString(), 'bukan-tanggal']);

    it('mengabaikan tenggat pada keputusan terima atau tolak', function (string $decision) {
        recommended($this);

        decide($this, ['decision' => $decision, 'revision_due_date' => now()->addDays(10)->toDateString()])->assertSessionHasNoErrors();

        expect(SubmissionRevision::count())->toBe(0)
            ->and($this->submission->fresh()->due_at?->toDateString())->not->toBe(now()->addDays(10)->toDateString());
    })->with(['accept', 'reject']);

    it('menaikkan nomor revisi pada putaran berikutnya', function () {
        recommended($this);
        SubmissionRevision::factory()->create([
            'submission_id' => $this->submission->id, 'status' => 'checked', 'revision_number' => 1,
        ]);

        decide($this, ['decision' => 'minor_revision'])->assertSessionHasNoErrors();

        expect($this->submission->revisions->pluck('revision_number')->all())->toBe([1, 2]);
    });

    it('meneruskan komentar dan lampiran terpilih pada keputusan revisi', function () {
        recommended($this);
        $review = decisionReview($this);

        decide($this, ['decision' => 'major_revision', 'forward_review_ids' => [$review->id], 'forward_file_ids' => [$review->files->first()->id]])->assertSessionHasNoErrors();

        expect($review->fresh()->forward_to_author)->toBeTrue()
            ->and($review->files->first()->fresh()->visible_to_author)->toBeTrue();
    });

    it('hanya bisa sekali: setelah revision_required keputusan baru ditolak', function () {
        recommended($this);
        decide($this, ['decision' => 'minor_revision'])->assertSessionHasNoErrors();

        decide($this, ['decision' => 'reject'])->assertForbidden();

        expect(EditorialDecision::count())->toBe(1)->and(SubmissionRevision::count())->toBe(1);
    });

    it('menampilkan empat pilihan dan tenggat bawaan dari pengaturan tahap pada form', function () {
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Revisi minor')
            ->assertSee('Revisi major')
            ->assertSee('name="revision_due_date"', false)
            ->assertSee('value="'.now()->addDays(DeadlineStage::Revision->defaultDays())->toDateString().'"', false);
    });

    it('menampilkan tenggat revisi pada keputusan yang sudah dibuat', function () {
        recommended($this);
        decide($this, ['decision' => 'minor_revision', 'revision_due_date' => now()->addDays(9)->toDateString()]);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Keputusan: Revisi minor')
            ->assertSee(now()->addDays(9)->translatedFormat('j F Y'));
    });
});
