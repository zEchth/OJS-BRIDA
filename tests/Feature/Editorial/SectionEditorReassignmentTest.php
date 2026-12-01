<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Mail\NotificationMail;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Services\ReviewBlockedException;
use App\Services\ReviewSubmitter;
use App\Services\SectionEditorReassigner;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();

    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->section = Section::factory()->for($this->journal)->create();
    $this->oldSe   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->newSe   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->section->editors()->attach([$this->oldSe->id, $this->newSe->id]);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'section_id'        => $this->section->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'review',
        'due_at'            => now()->addDays(10),
        'section_editor_id' => $this->oldSe->id,
    ]);
});

function reassignAsEic(object $test, ?User $as = null, ?int $to = null, ?Submission $submission = null)
{
    $submission ??= $test->submission;

    return test()->actingAs($as ?? $test->eic)
        ->post(route('journal.editorial.submissions.section-editor', [$test->journal, $submission]), ['section_editor_id' => $to ?? $test->newSe->id]);
}

function reassignAsAdmin(object $test, ?User $as = null, ?int $to = null, ?Submission $submission = null)
{
    $submission ??= $test->submission;

    return test()->actingAs($as ?? $test->admin)
        ->post(route('journal.manage.editors.update', [$test->journal, $submission]), ['section_editor_id' => $to ?? $test->newSe->id]);
}

describe('mengganti', function () {
    it('oleh EIC: Section Editor baru bertugas, yang lama kehilangan akses, tahap tidak berubah', function () {
        reassignAsEic($this)->assertSessionHasNoErrors();

        $fresh = $this->submission->fresh();
        expect($fresh->section_editor_id)->toBe($this->newSe->id)
            ->and($fresh->status)->toBe(SubmissionStatus::InReview)
            ->and($fresh->current_stage)->toBe('review')
            ->and($fresh->section_editor_assigned_at)->not->toBeNull();

        $this->actingAs($this->newSe)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))->assertOk();
        $this->actingAs($this->oldSe)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))->assertForbidden();
    });

    it('oleh Admin Jurnal dari halaman Penugasan Editor', function () {
        $this->actingAs($this->admin)->get(route('journal.manage.editors.index', $this->journal))
            ->assertOk()->assertSee($this->submission->display_title)->assertSee('Ganti');

        reassignAsAdmin($this)->assertSessionHasNoErrors()->assertRedirect(route('journal.manage.editors.index', $this->journal));

        expect($this->submission->fresh()->section_editor_id)->toBe($this->newSe->id);
    });

    it('mencatat log internal dan memberi tahu kedua Section Editor lewat notifikasi dan email', function () {
        reassignAsEic($this);

        $log = SubmissionLog::where('submission_id', $this->submission->id)->where('action', 'editor_reassigned')->sole();
        expect($log->user_id)->toBe($this->eic->id)
            ->and($log->meta)->toMatchArray(['from_editor_id' => $this->oldSe->id, 'to_editor_id' => $this->newSe->id])
            ->and(SubmissionLog::visibleToAuthor()->where('action', 'editor_reassigned')->exists())->toBeFalse();

        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->newSe->id, 'type' => 'editor_assigned', 'submission_id' => $this->submission->id]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->oldSe->id, 'type' => 'editor_reassigned']);
        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->newSe->email));
        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->oldSe->email));
    });

    it('membiarkan review yang berjalan utuh dan menyerahkannya ke Section Editor baru', function () {
        $round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $review = Review::factory()->accepted()->create(['review_round_id' => $round->id, 'invited_by' => $this->oldSe->id]);

        reassignAsEic($this);

        $fresh = $review->fresh();
        expect($fresh->status)->toBe(Review::STATUS_ACCEPTED)->and($fresh->invited_by)->toBe($this->oldSe->id);

        $this->actingAs($this->newSe)
            ->post(route('journal.editorial.assigned.reviews.cancel', [$this->journal, $this->submission, $review]))
            ->assertSessionHasNoErrors();
        expect($review->fresh()->status)->toBe(Review::STATUS_CANCELLED);
    });

    it('berlaku di semua tahap berjalan, termasuk copyediting dan production', function () {
        foreach ([SubmissionStatus::AwaitingDecision, SubmissionStatus::InCopyediting, SubmissionStatus::InProduction] as $status) {
            Submission::whereKey($this->submission->id)->update(['status' => $status->value, 'section_editor_id' => $this->oldSe->id]);

            reassignAsEic($this)->assertSessionHasNoErrors();

            expect($this->submission->fresh()->section_editor_id)->toBe($this->newSe->id);
        }
    });
});

describe('penolakan', function () {
    it('menolak naskah berstatus akhir', function () {
        foreach ([SubmissionStatus::Published, SubmissionStatus::Rejected, SubmissionStatus::Withdrawn] as $status) {
            $this->submission->update(['status' => $status]);

            reassignAsEic($this)->assertForbidden();
            reassignAsAdmin($this)->assertForbidden();
        }

        expect($this->submission->fresh()->section_editor_id)->toBe($this->oldSe->id);
    });

    it('menolak kandidat yang bukan Section Editor aktif di seksi itu', function () {
        $otherSection = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $inactive     = userWithRole(RoleSlug::SectionEditor, $this->journal, 'inactive');
        $this->section->editors()->attach($inactive->id);
        $reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);
        $foreign  = userWithRole(RoleSlug::SectionEditor, Journal::factory()->create());

        foreach ([$otherSection, $inactive, $reviewer, $foreign, $this->oldSe] as $candidate) {
            reassignAsEic($this, null, $candidate->id)->assertSessionHasErrors('section_editor_id');
        }

        expect($this->submission->fresh()->section_editor_id)->toBe($this->oldSe->id);
    });

    it('menolak kandidat yang penulis atau co-author naskah', function () {
        $this->submission->update(['author_id' => $this->newSe->id]);

        reassignAsEic($this)->assertSessionHasErrors('section_editor_id');

        $coauthor = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->section->editors()->attach($coauthor->id);
        SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $coauthor->id]);

        reassignAsEic($this, null, $coauthor->id)->assertSessionHasErrors('section_editor_id');
    });

    it('menolak SE, reviewer, author, Copy Editor, EIC jurnal lain, dan EIC yang menulis naskah', function () {
        $others = [
            $this->oldSe,
            userWithRole(RoleSlug::Reviewer, $this->journal),
            $this->submission->author,
            userWithRole(RoleSlug::CopyEditor, $this->journal),
            userWithRole(RoleSlug::Eic, Journal::factory()->create()),
        ];

        foreach ($others as $user) {
            reassignAsEic($this, $user)->assertForbidden();
        }

        $this->submission->update(['author_id' => $this->eic->id]);
        reassignAsEic($this)->assertForbidden();

        expect($this->submission->fresh()->section_editor_id)->toBe($this->oldSe->id);
    });

    it('menolak Admin Jurnal jurnal lain dan peran selain Admin Jurnal di jalur manage', function () {
        $otherAdmin = userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create());

        reassignAsAdmin($this, $otherAdmin)->assertForbidden();
        reassignAsAdmin($this, $this->eic)->assertForbidden();
        reassignAsAdmin($this, $this->oldSe)->assertForbidden();

        expect($this->submission->fresh()->section_editor_id)->toBe($this->oldSe->id);
    });

    it('tidak menampilkan naskah tanpa Section Editor di daftar Admin Jurnal', function () {
        $screening = Submission::factory()->submitted()->create([
            'journal_id' => $this->journal->id, 'status' => SubmissionStatus::Submitted, 'section_editor_id' => null,
        ]);

        $this->actingAs($this->admin)->get(route('journal.manage.editors.index', $this->journal))
            ->assertOk()->assertDontSee($screening->display_title);
    });
});

describe('tampilan EIC', function () {
    it('menampilkan Section Editor dan tombol Ganti di detail naskah EIC', function () {
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()->assertSee($this->oldSe->name)->assertSee('Ganti Section Editor');
    });
});

describe('reviewer naskah tidak boleh menjadi Section Editornya (temuan audit F03)', function () {
    it('menolak reviewer aktif naskah sebagai Section Editor baru, lewat EIC maupun Admin Jurnal', function (string $status) {
        grantRole($this->newSe, RoleSlug::Reviewer, $this->journal);
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        Review::factory()->create(['review_round_id' => $round->id, 'reviewer_id' => $this->newSe->id, 'status' => $status]);

        expect(app(SectionEditorReassigner::class)->candidates($this->submission)->pluck('id'))->not->toContain($this->newSe->id);

        reassignAsEic($this)->assertSessionHasErrors('section_editor_id');
        reassignAsAdmin($this)->assertSessionHasErrors('section_editor_id');

        expect($this->submission->fresh()->section_editor_id)->toBe($this->oldSe->id);
    })->with([Review::STATUS_INVITED, Review::STATUS_ACCEPTED, Review::STATUS_COMPLETED]);

    it('membolehkan bila undangan reviewnya ditolak atau dibatalkan', function (string $status) {
        grantRole($this->newSe, RoleSlug::Reviewer, $this->journal);
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        Review::factory()->create(['review_round_id' => $round->id, 'reviewer_id' => $this->newSe->id, 'status' => $status]);

        reassignAsEic($this)->assertSessionHasNoErrors();

        expect($this->submission->fresh()->section_editor_id)->toBe($this->newSe->id);
    })->with([Review::STATUS_DECLINED, Review::STATUS_CANCELLED]);

    it('menolak Section Editor naskah mengirim review sebagai reviewer', function () {
        grantRole($this->oldSe, RoleSlug::Reviewer, $this->journal);
        $round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $review = Review::factory()->accepted()->create(['review_round_id' => $round->id, 'reviewer_id' => $this->oldSe->id]);

        expect(fn () => app(ReviewSubmitter::class)->submit($review, $this->oldSe, ['recommendation' => 'accept']))
            ->toThrow(ReviewBlockedException::class, 'Anda Section Editor naskah ini, sehingga tidak dapat sekaligus mengirim review.');
    });
});

describe('penjelasan saat belum ada pengganti', function () {
    beforeEach(function () {
        $this->section->editors()->detach($this->newSe->id);
    });

    it('mengarahkan EIC ke Admin Jurnal tanpa tautan Kelola Jurnal', function () {
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Belum ada pengganti.')
            ->assertSee("di seksi {$this->section->name}")
            ->assertSee('Minta Admin Jurnal')
            ->assertDontSee(route('journal.manage.structure', $this->journal), false)
            ->assertDontSee('Ganti Section Editor');
    });

    it('memberi Admin Jurnal tautan untuk menambahkan pengganti di daftar penugasan', function () {
        $this->actingAs($this->admin)->get(route('journal.manage.editors.index', $this->journal))
            ->assertOk()
            ->assertSee('Belum ada pengganti.')
            ->assertSee(route('journal.manage.members.index', $this->journal), false)
            ->assertSee(route('journal.manage.structure', $this->journal), false)
            ->assertDontSee('Minta Admin Jurnal');
    });

    it('memberi EIC yang juga Admin Jurnal tautan yang sama di detail naskah', function () {
        grantRole($this->eic, RoleSlug::JournalAdmin, $this->journal);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()
            ->assertSee('Belum ada pengganti.')
            ->assertSee(route('journal.manage.structure', $this->journal), false);
    });

    it('menyembunyikan penjelasan di popover yang dibuka lewat ikon tanda seru', function () {
        $id = "tanpa-pengganti-{$this->submission->id}";

        $this->actingAs($this->admin)->get(route('journal.manage.editors.index', $this->journal))
            ->assertSee('popovertarget="'.$id.'"', false)
            ->assertSee('<div id="'.$id.'" popover', false)
            ->assertSee('aria-label="Belum ada pengganti Section Editor, lihat penjelasan"', false)
            ->assertSeeInOrder(['popovertarget="'.$id.'"', 'Belum ada pengganti.', 'Beri perannya di'], false);
    });

    it('tidak muncul bila ada pengganti', function () {
        $this->section->editors()->attach($this->newSe->id);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()->assertSee('Ganti Section Editor')->assertDontSee('Belum ada pengganti.');
        $this->actingAs($this->admin)->get(route('journal.manage.editors.index', $this->journal))
            ->assertOk()->assertDontSee('Belum ada pengganti.');
    });

    it('tidak muncul di halaman Section Editor, meski ia juga EIC', function () {
        grantRole($this->oldSe, RoleSlug::Eic, $this->journal);

        $this->actingAs($this->oldSe)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()->assertDontSee('Belum ada pengganti.');
    });
});
