<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\EditorRecommendation;
use App\Models\Journal;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\UserNotification;
use App\Services\RevisionBlockedException;
use App\Services\RevisionChecker;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::RevisionSubmitted,
        'current_stage'     => 'revision_check',
        'section_editor_id' => $this->editor->id,
    ]);

    $this->round = ReviewRound::factory()->closed()->create(['submission_id' => $this->submission->id]);
    EditorRecommendation::factory()->create(['submission_id' => $this->submission->id, 'review_round_id' => $this->round->id, 'section_editor_id' => $this->editor->id, 'recommendation' => 'major_revision']);

    $decision = EditorialDecision::factory()->create([
        'submission_id'  => $this->submission->id, 'review_round_id' => $this->round->id,
        'decision_stage' => 'review', 'decision' => 'major_revision',
    ]);
    $this->revision     = SubmissionRevision::factory()->submitted()->create(['submission_id' => $this->submission->id, 'editorial_decision_id' => $decision->id]);
    $this->revisionFile = SubmissionFile::factory()->create([
        'submission_id' => $this->submission->id, 'revision_id' => $this->revision->id,
        'file_stage'    => 'revision', 'file_name' => 'naskah-revisi.docx',
    ]);
    Storage::disk('s3')->put($this->revisionFile->storage_path, 'isi revisi');
});

function checkUrl(object $test): string
{
    return route('journal.editorial.assigned.revision-check', [$test->journal, $test->submission]);
}

function checkRevision(object $test, array $data = [], $as = null)
{
    return test()->actingAs($as ?? $test->editor)->post(checkUrl($test), $data + [
        'needs_re_review' => '0', 'recommendation' => 'accept', 'check_notes' => 'Semua masukan sudah ditindaklanjuti.', 'comments_to_eic' => 'Layak diterima.',
    ]);
}

describe('melihat revisi', function () {
    it('menampilkan revisi, balasan author, berkas, dan form pemeriksaan kepada SE', function () {
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Revisi ke-1 (Revisi major)')
            ->assertSee('Semua masukan reviewer telah ditindaklanjuti.')
            ->assertSee('naskah-revisi.docx')
            ->assertSee('Periksa revisi')
            ->assertSee('Revisi major biasanya perlu review ulang');
    });

    it('tidak mengulang balasan author dan berkas di kartu Periksa revisi bila sudah ada kartu Revisi naskah', function () {
        $html = $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertSee('Lihat revisi &amp; komentar', false)
            ->assertSee('Revisi naskah')
            ->assertSee('href="#revisi-ronde-1"', false)
            ->assertSee('id="revisi-ronde-1"', false)
            ->getContent();

        expect(substr_count($html, 'Semua masukan reviewer telah ditindaklanjuti.'))->toBe(1);
    });

    it('menampilkan balasan dan berkas di kartu Periksa revisi bila revisi diminta sebelum ada ronde review', function () {
        $this->revision->decision->update(['review_round_id' => null]);
        $this->submission->recommendations()->delete();
        $this->round->delete();

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertDontSee('Revisi naskah')
            ->assertDontSee('Lihat revisi &amp; komentar', false)
            ->assertSee('Semua masukan reviewer telah ditindaklanjuti.')
            ->assertSee('naskah-revisi.docx');
    });

    it('mengunduh berkas revisi sebagai SE dan EIC', function () {
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.files.download', [$this->journal, $this->submission, $this->revisionFile]))->assertOk();
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.files.download', [$this->journal, $this->submission, $this->revisionFile]))->assertOk();
    });

    it('tidak memberi SE lain, reviewer, atau jurnal lain akses ke berkas revisi', function () {
        $otherSe = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->actingAs($otherSe)->get(route('journal.editorial.assigned.files.download', [$this->journal, $this->submission, $this->revisionFile]))->assertForbidden();

        $reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);
        $this->actingAs($reviewer)->get(route('journal.editorial.assigned.files.download', [$this->journal, $this->submission, $this->revisionFile]))->assertForbidden();
    });

    it('menampilkan revisi baca-saja kepada EIC tanpa form pemeriksaan', function () {
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Revisi ke-1')
            ->assertSee('naskah-revisi.docx')
            ->assertDontSee('Periksa revisi');
    });

    it('tidak menampilkan revisi kepada author lain atau reviewer', function () {
        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))->assertForbidden();
    });
});

describe('memeriksa revisi tanpa review ulang', function () {
    it('menandai revisi diperiksa, mengirim rekomendasi baru, dan memindahkan naskah ke menunggu keputusan', function () {
        checkRevision($this, ['recommendation' => 'accept'])->assertRedirect()->assertSessionHasNoErrors();

        $revision = $this->revision->fresh();
        expect($revision->status)->toBe('checked')
            ->and($revision->needs_re_review)->toBeFalse()
            ->and($revision->check_notes)->toBe('Semua masukan sudah ditindaklanjuti.')
            ->and($revision->checked_by)->toBe($this->editor->id)
            ->and($revision->checked_at)->not->toBeNull();

        $recommendations = EditorRecommendation::orderBy('id')->get();
        expect($recommendations)->toHaveCount(2);
        $latest = $recommendations->last();
        expect($latest->recommendation)->toBe('accept')
            ->and($latest->review_round_id)->toBe($this->round->id)
            ->and($latest->section_editor_id)->toBe($this->editor->id)
            ->and($latest->comments_to_eic)->toBe('Layak diterima.');

        $submission = $this->submission->fresh();
        expect($submission->status)->toBe(SubmissionStatus::AwaitingDecision)
            ->and($submission->current_stage)->toBe('eic_decision')
            ->and($submission->due_at)->not->toBeNull();

        $log = SubmissionLog::where('action', 'revision_checked')->sole();
        expect($log->user_id)->toBe($this->editor->id)
            ->and($log->from_status)->toBe('revision_submitted')
            ->and($log->to_status)->toBe('awaiting_decision')
            ->and($log->meta['needs_re_review'])->toBeFalse();

        expect(UserNotification::where('user_id', $this->eic->id)->where('type', 'recommendation_sent')->count())->toBe(1);
    });

    it('menerima keempat nilai rekomendasi', function (string $value) {
        checkRevision($this, ['recommendation' => $value])->assertSessionHasNoErrors();

        expect(EditorRecommendation::latest('id')->first()->recommendation)->toBe($value);
    })->with(['accept', 'minor_revision', 'major_revision', 'reject']);

    it('menolak rekomendasi kosong atau tidak dikenal, dan tidak mengubah apa pun', function (string $value) {
        checkRevision($this, ['recommendation' => $value])->assertSessionHasErrors('recommendation');

        expect($this->revision->fresh()->status)->toBe('submitted')
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::RevisionSubmitted)
            ->and(EditorRecommendation::count())->toBe(1);
    })->with(['', 'request_revision', 'sembarang']);

    it('catatan dan komentar boleh kosong', function () {
        checkRevision($this, ['check_notes' => null, 'comments_to_eic' => null])->assertSessionHasNoErrors();

        expect($this->revision->fresh()->check_notes)->toBeNull();
    });

    it('bersifat final: pemeriksaan kedua ditolak', function () {
        checkRevision($this)->assertSessionHasNoErrors();
        checkRevision($this, ['recommendation' => 'reject'])->assertForbidden();

        expect(EditorRecommendation::count())->toBe(2)
            ->and(SubmissionLog::where('action', 'revision_checked')->count())->toBe(1);
    });

    it('menolak pemeriksaan kedua walau pemeriksaan kebijakan terlewati (penjaga di transaksi)', function () {
        $checker = app(RevisionChecker::class);
        $checker->check($this->submission, $this->editor, false, null, 'accept', null);

        expect(fn () => $checker->check($this->submission, $this->editor, false, null, 'accept', null))
            ->toThrow(RevisionBlockedException::class);
        expect(EditorRecommendation::count())->toBe(2);
    });

    it('membuat ronde penjangkar bila naskah diputuskan EIC sebelum ada ronde', function () {
        EditorRecommendation::query()->delete();
        $this->round->delete();

        checkRevision($this)->assertSessionHasNoErrors();

        $round = ReviewRound::where('submission_id', $this->submission->id)->sole();
        expect($round->round_number)->toBe(1)->and($round->status)->toBe('closed')
            ->and(EditorRecommendation::sole()->review_round_id)->toBe($round->id);
    });

    it('EIC dapat memutuskan setelah itu, tanpa peringatan rekomendasi', function () {
        checkRevision($this)->assertSessionHasNoErrors();

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()->assertSee('Putuskan naskah')->assertDontSee('belum mengirim rekomendasi');

        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $this->submission]), [
            'decision' => 'reject', 'comments_to_author' => 'Setelah revisi, naskah tetap belum memenuhi standar.',
        ])->assertSessionHasNoErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Rejected);
    });

    it('EIC dapat meminta putaran revisi berikutnya dengan nomor revisi bertambah', function () {
        checkRevision($this, ['recommendation' => 'minor_revision'])->assertSessionHasNoErrors();

        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $this->submission]), [
            'decision' => 'minor_revision', 'comments_to_author' => 'Masih ada perbaikan kecil pada daftar pustaka.',
        ])->assertSessionHasNoErrors();

        expect($this->submission->revisions()->pluck('revision_number')->all())->toBe([1, 2])
            ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::RevisionRequired);
    });
});

describe('otorisasi dan status', function () {
    it('menolak SE lain, EIC, reviewer, dan author', function (string $who) {
        $user = match ($who) {
            'SE lain'  => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'EIC'      => $this->eic,
            'reviewer' => userWithRole(RoleSlug::Reviewer, $this->journal),
            'author'   => $this->submission->author,
        };

        checkRevision($this, [], $user)->assertForbidden();

        expect($this->revision->fresh()->status)->toBe('submitted');
    })->with(['SE lain', 'EIC', 'reviewer', 'author']);

    it('mengarahkan tamu ke login', function () {
        $this->post(checkUrl($this), [])->assertRedirect(route('login'));
    });

    it('menolak SE yang peran SE-nya dinonaktifkan atau yang juga penulis naskah', function () {
        $this->editor->journalRoles()->update(['status' => 'inactive']);
        checkRevision($this)->assertForbidden();

        $this->editor->journalRoles()->update(['status' => 'active']);
        $this->submission->update(['author_id' => $this->editor->id]);
        checkRevision($this)->assertForbidden();

        expect($this->revision->fresh()->status)->toBe('submitted');
    });

    it('menolak bila naskah bukan revision_submitted', function (SubmissionStatus $status) {
        $this->submission->update(['status' => $status]);

        checkRevision($this)->assertForbidden();
    })->with([SubmissionStatus::RevisionRequired, SubmissionStatus::InReview, SubmissionStatus::AwaitingDecision, SubmissionStatus::Withdrawn]);

    it('memberi 404 untuk naskah jurnal lain di URL jurnal ini', function () {
        $foreign = Submission::factory()->submitted()->create(['status' => SubmissionStatus::RevisionSubmitted, 'section_editor_id' => $this->editor->id]);

        $this->actingAs($this->editor)->post(route('journal.editorial.assigned.revision-check', [$this->journal, $foreign]), ['needs_re_review' => '0', 'recommendation' => 'accept'])->assertNotFound();
    });
});
