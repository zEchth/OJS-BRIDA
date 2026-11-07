<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorRecommendation;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\UserNotification;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'review',
        'section_editor_id' => $this->editor->id,
    ]);
    $this->round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
});

function recommendUrl(object $test, ?Submission $submission = null): string
{
    return route('journal.editorial.assigned.recommendation.store', [$test->journal, $submission ?? $test->submission]);
}

function recommend(object $test, array $data = [], $as = null)
{
    return test()->actingAs($as ?? $test->editor)->post(recommendUrl($test), $data + ['recommendation' => 'minor_revision', 'comments_to_eic' => 'Layak dengan perbaikan.']);
}

describe('mengirim rekomendasi', function () {
    it('menyimpan rekomendasi, menutup ronde, memindahkan naskah ke menunggu keputusan, mencatat log, dan memberi tahu EIC', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        Review::factory()->cancelled()->create(['review_round_id' => $this->round->id]);

        recommend($this)->assertRedirect()->assertSessionHasNoErrors();

        $row = EditorRecommendation::sole();
        expect($row->submission_id)->toBe($this->submission->id)
            ->and($row->review_round_id)->toBe($this->round->id)
            ->and($row->section_editor_id)->toBe($this->editor->id)
            ->and($row->recommendation)->toBe('minor_revision')
            ->and($row->comments_to_eic)->toBe('Layak dengan perbaikan.');

        $round = $this->round->fresh();
        expect($round->status)->toBe('closed')->and($round->closed_at)->not->toBeNull();

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::AwaitingDecision)
            ->and($submission->current_stage)->toBe('eic_decision')
            ->and($submission->due_at)->not->toBeNull();

        $log = SubmissionLog::where('action', 'recommendation_sent')->sole();
        expect($log->user_id)->toBe($this->editor->id)
            ->and($log->from_status)->toBe('in_review')
            ->and($log->to_status)->toBe('awaiting_decision');

        $notification = UserNotification::where('user_id', $this->eic->id)->sole();
        expect($notification->type)->toBe('recommendation_sent')
            ->and($notification->submission_id)->toBe($this->submission->id);
    });

    it('menerima keempat nilai rekomendasi dan komentar kosong', function (string $value) {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);

        recommend($this, ['recommendation' => $value, 'comments_to_eic' => null])->assertSessionHasNoErrors();

        expect(EditorRecommendation::sole()->recommendation)->toBe($value)
            ->and(EditorRecommendation::sole()->comments_to_eic)->toBeNull();
    })->with(['accept', 'minor_revision', 'major_revision', 'reject']);

    it('menolak nilai rekomendasi yang tidak dikenal atau kosong', function (mixed $value) {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);

        recommend($this, ['recommendation' => $value])->assertSessionHasErrors('recommendation');

        expect(EditorRecommendation::count())->toBe(0)
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::InReview);
    })->with(['request_revision', 'sembarang', '']);

    it('menolak bila belum ada review selesai di ronde terbuka', function (string $state) {
        Review::factory()->{$state}()->create(['review_round_id' => $this->round->id]);

        recommend($this)->assertSessionHasErrors('recommendation');

        expect(EditorRecommendation::count())->toBe(0)
            ->and($this->round->fresh()->status)->toBe('open');
    })->with(['accepted', 'declined', 'cancelled']);

    it('menolak bila belum ada ronde sama sekali', function () {
        $this->round->delete();

        recommend($this)->assertSessionHasErrors('recommendation');

        expect(EditorRecommendation::count())->toBe(0);
    });

    it('meminta konfirmasi bila masih ada undangan aktif, lalu mengirim setelah dikonfirmasi', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        $pending = Review::factory()->accepted()->create(['review_round_id' => $this->round->id]);

        recommend($this)->assertSessionHasErrors('confirm_active');
        expect(EditorRecommendation::count())->toBe(0)->and($this->round->fresh()->status)->toBe('open');

        recommend($this, ['confirm_active' => '1'])->assertSessionHasNoErrors();

        expect(EditorRecommendation::count())->toBe(1)
            ->and($this->round->fresh()->status)->toBe('closed')
            ->and($pending->fresh()->status)->toBe('accepted')
            ->and(SubmissionLog::where('action', 'recommendation_sent')->sole()->meta['active_invitations'])->toBe(1);
    });

    it('bersifat final: klik ganda tidak membuat rekomendasi kedua', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);

        recommend($this)->assertSessionHasNoErrors();
        $this->actingAs($this->editor)->post(recommendUrl($this), ['recommendation' => 'reject'])->assertForbidden();

        expect(EditorRecommendation::count())->toBe(1)
            ->and(EditorRecommendation::sole()->recommendation)->toBe('minor_revision')
            ->and(UserNotification::where('type', 'recommendation_sent')->count())->toBe(1);
    });

    it('mengunci review dan undangan di ronde yang sudah ditutup', function () {
        $done    = Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        $waiting = Review::factory()->create(['review_round_id' => $this->round->id]);

        recommend($this, ['confirm_active' => '1']);

        $this->actingAs($done->reviewer)->put(route('journal.review.update', [$this->journal, $done]), [
            'recommendation' => 'accept', 'comments_to_author' => 'Diubah setelah ronde ditutup oleh reviewer.',
        ]);
        $this->actingAs($waiting->reviewer)->post(route('journal.review.invitations.accept', [$this->journal, $waiting]));

        expect($done->fresh()->recommendation)->toBe('minor_revision')
            ->and($waiting->fresh()->status)->toBe('invited');
    });

    it('menolak bila naskah sudah bukan in_review', function (SubmissionStatus $status) {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        $this->submission->update(['status' => $status]);

        $this->actingAs($this->editor)->post(recommendUrl($this), ['recommendation' => 'accept'])->assertForbidden();

        expect(EditorRecommendation::count())->toBe(0);
    })->with([SubmissionStatus::AwaitingDecision, SubmissionStatus::Rejected, SubmissionStatus::RevisionRequired]);
});

describe('otorisasi dan isolasi', function () {
    beforeEach(fn () => Review::factory()->completed()->create(['review_round_id' => $this->round->id]));

    it('menolak SE lain, EIC, reviewer, author, dan tamu', function (string $who) {
        $user = match ($who) {
            'SE lain'  => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'EIC'      => $this->eic,
            'reviewer' => userWithRole(RoleSlug::Reviewer, $this->journal),
            'author'   => $this->submission->author,
        };

        $this->actingAs($user)->post(recommendUrl($this), ['recommendation' => 'accept'])->assertForbidden();

        expect(EditorRecommendation::count())->toBe(0);
    })->with(['SE lain', 'EIC', 'reviewer', 'author']);

    it('mengarahkan tamu ke login', function () {
        $this->post(recommendUrl($this), ['recommendation' => 'accept'])->assertRedirect(route('login'));
    });

    it('menolak SE yang peran SE-nya dinonaktifkan', function () {
        $this->editor->journalRoles()->update(['status' => 'inactive']);

        $this->actingAs($this->editor)->post(recommendUrl($this), ['recommendation' => 'accept'])->assertForbidden();

        expect(EditorRecommendation::count())->toBe(0);
    });

    it('menolak SE yang juga penulis naskah itu', function () {
        $this->submission->update(['author_id' => $this->editor->id]);

        $this->actingAs($this->editor)->post(recommendUrl($this), ['recommendation' => 'accept'])->assertForbidden();

        expect(EditorRecommendation::count())->toBe(0);
    });

    it('memberi 404 bila naskah milik jurnal lain', function () {
        $other      = Journal::factory()->create();
        $foreign    = Submission::factory()->submitted()->create(['journal_id' => $other->id, 'status' => SubmissionStatus::InReview, 'section_editor_id' => $this->editor->id]);
        $foreignUrl = route('journal.editorial.assigned.recommendation.store', [$this->journal, $foreign]);

        $this->actingAs($this->editor)->post($foreignUrl, ['recommendation' => 'accept'])->assertNotFound();
    });
});

describe('tampilan di detail naskah SE', function () {
    it('menampilkan form dan peringatan undangan aktif bila ada review selesai', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        Review::factory()->create(['review_round_id' => $this->round->id]);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Rekomendasi ke EIC')
            ->assertSee('Kirim rekomendasi')
            ->assertSee('1 undangan reviewer yang berjalan');
    });

    it('menjelaskan syarat bila belum ada review selesai dan tidak menampilkan tombol kirim', function () {
        Review::factory()->accepted()->create(['review_round_id' => $this->round->id]);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('minimal satu review selesai')
            ->assertDontSee('Kirim rekomendasi');
    });

    it('menampilkan rekomendasi terkirim tanpa form setelah naskah menunggu keputusan', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        recommend($this, ['comments_to_eic' => 'Catatan untuk ketua editor.']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Revisi minor')
            ->assertSee('Catatan untuk ketua editor.')
            ->assertDontSee('Kirim rekomendasi');
    });

    it('tidak menampilkan rekomendasi SE kepada author', function () {
        Review::factory()->completed()->create(['review_round_id' => $this->round->id]);
        recommend($this, ['comments_to_eic' => 'Rahasia untuk EIC saja.']);
        $this->flushSession();

        $this->actingAs($this->submission->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertDontSee('Rahasia untuk EIC saja.')
            ->assertDontSee('Rekomendasi dikirim ke EIC');
    });
});
