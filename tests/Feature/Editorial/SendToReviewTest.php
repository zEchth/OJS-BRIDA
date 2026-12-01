<?php

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->section = Section::factory()->for($this->journal)->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->section->editors()->attach($this->editor->id);
    $this->submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'section_id' => $this->section->id]);
});

function sendUrl(object $test, ?Submission $submission = null): string
{
    return route('journal.editorial.submissions.send-to-review', [$test->journal, $submission ?? $test->submission]);
}

function detailUrl(object $test, ?Submission $submission = null): string
{
    return route('journal.editorial.submissions.show', [$test->journal, $submission ?? $test->submission]);
}

describe('meneruskan ke review', function () {
    it('mengubah naskah menjadi in_review tahap editor_assignment dengan Section Editor dan tenggat', function () {
        DB::table('journal_stage_deadlines')->insert(['journal_id' => $this->journal->id, 'stage' => 'editor_assignment', 'duration_days' => 5, 'is_active' => true]);

        $this->actingAs($this->eic)
            ->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id, 'internal_notes' => 'Tolong cepat.'])
            ->assertRedirect(detailUrl($this))
            ->assertSessionHasNoErrors();

        $fresh = $this->submission->fresh();
        expect($fresh->status)->toBe(SubmissionStatus::InReview)
            ->and($fresh->current_stage)->toBe('editor_assignment')
            ->and($fresh->section_editor_id)->toBe($this->editor->id)
            ->and($fresh->section_editor_assigned_at)->not->toBeNull()
            ->and($fresh->stage_entered_at)->not->toBeNull()
            ->and((int) round(now()->diffInDays($fresh->due_at, false)))->toBe(5);
    });

    it('mencatat satu keputusan screening dan satu log', function () {
        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id, 'internal_notes' => 'Catatan']);

        $decision = EditorialDecision::sole();
        expect($decision->submission_id)->toBe($this->submission->id)
            ->and($decision->editor_id)->toBe($this->eic->id)
            ->and($decision->decision_stage)->toBe('screening')
            ->and($decision->decision)->toBe('send_to_review')
            ->and($decision->review_round_id)->toBeNull()
            ->and($decision->internal_notes)->toBe('Catatan')
            ->and($decision->comments_to_author)->toBeNull();

        $log = SubmissionLog::where('action', 'sent_to_review')->sole();
        expect($log->user_id)->toBe($this->eic->id)
            ->and($log->from_status)->toBe('submitted')
            ->and($log->to_status)->toBe('in_review')
            ->and($log->meta)->toBe(['section_editor_id' => $this->editor->id]);
    });

    it('menerima catatan internal kosong', function () {
        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertSessionHasNoErrors();

        expect(EditorialDecision::sole()->internal_notes)->toBeNull();
    });

    it('memakai durasi bawaan bila baris tenggat tidak ada dan NULL bila nonaktif', function (?bool $rowActive) {
        if ($rowActive !== null) {
            DB::table('journal_stage_deadlines')->where('journal_id', $this->journal->id)->where('stage', 'editor_assignment')->delete();
            DB::table('journal_stage_deadlines')->insert(['journal_id' => $this->journal->id, 'stage' => 'editor_assignment', 'duration_days' => 9, 'is_active' => $rowActive]);
        }

        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertSessionHasNoErrors();

        $due = $this->submission->fresh()->due_at;
        if ($rowActive === false) {
            expect($due)->toBeNull();
        } else {
            expect((int) round(now()->diffInDays($due, false)))->toBe(DeadlineStage::EditorAssignment->defaultDays());
        }
    })->with(['tanpa baris' => [null], 'nonaktif' => [false]]);

    it('menampilkan dua tombol keputusan yang membuka modal dengan konfirmasi', function () {
        $this->actingAs($this->eic)->get(detailUrl($this))
            ->assertOk()
            ->assertSee('forwardOpen = true', false)
            ->assertSee('rejectOpen = true', false)
            ->assertSee('data-confirm="Teruskan naskah ini ke review?', false)
            ->assertSee('data-confirm="Tolak naskah ini?', false);
    });

    it('tidak menampilkan form keputusan pada naskah yang bukan submitted', function () {
        $this->actingAs($this->eic)->get(detailUrl($this))->assertSee('Teruskan ke review');

        $this->submission->update(['status' => SubmissionStatus::InReview]);

        $this->actingAs($this->eic)->get(detailUrl($this))->assertDontSee('Teruskan ke review');
    });
});

describe('Section Editor', function () {
    it('menampilkan hanya kandidat yang sah di form', function () {
        $inactive = userWithRole(RoleSlug::SectionEditor, $this->journal, 'inactive');
        $this->section->editors()->attach($inactive->id);
        $elsewhere = userWithRole(RoleSlug::SectionEditor, $this->journal);

        $this->actingAs($this->eic)->get(detailUrl($this))
            ->assertSee($this->editor->name)
            ->assertDontSee($inactive->name)
            ->assertDontSee($elsewhere->name);
    });

    it('menolak Section Editor yang tidak sah dan tidak mengubah naskah', function (string $case) {
        $candidate = match ($case) {
            'terdaftar di seksi lain' => tap(userWithRole(RoleSlug::SectionEditor, $this->journal), fn ($u) => Section::factory()->for($this->journal)->create()->editors()->attach($u->id)),
            'peran nonaktif'          => tap(userWithRole(RoleSlug::SectionEditor, $this->journal, 'inactive'), fn ($u) => $this->section->editors()->attach($u->id)),
            'akun nonaktif'           => tap(userWithRole(RoleSlug::SectionEditor, $this->journal, user: User::factory()->inactive()->create()), fn ($u) => $this->section->editors()->attach($u->id)),
            'peran di jurnal lain'    => tap(userWithRole(RoleSlug::SectionEditor), fn ($u) => $this->section->editors()->attach($u->id)),
            'bukan Section Editor'    => tap(userWithRole(RoleSlug::Reviewer, $this->journal), fn ($u) => $this->section->editors()->attach($u->id)),
            'tidak ada'               => User::factory()->create(),
        };

        $this->actingAs($this->eic)
            ->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $candidate->id])
            ->assertSessionHasErrors('section_editor_id');

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Submitted)
            ->and(EditorialDecision::count())->toBe(0)
            ->and(SubmissionLog::where('action', 'sent_to_review')->count())->toBe(0);
    })->with(['terdaftar di seksi lain', 'peran nonaktif', 'akun nonaktif', 'peran di jurnal lain', 'bukan Section Editor', 'tidak ada']);

    it('memblokir dengan pesan jelas bila seksi belum punya Section Editor', function () {
        $this->section->editors()->detach();

        $this->actingAs($this->eic)->get(detailUrl($this))->assertSee('belum punya Section Editor aktif');

        $this->actingAs($this->eic)
            ->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])
            ->assertSessionHasErrors('section_editor_id');

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Submitted);
    });

    it('mewajibkan konfirmasi bahwa berkas untuk reviewer bebas identitas author', function () {
        $this->actingAs($this->eic)->post(sendUrl($this), ['section_editor_id' => $this->editor->id])
            ->assertSessionHasErrors('confirm_anonymized');

        expect($this->submission->fresh()->status->value)->toBe('submitted');

        // Modal terbuka lagi dengan pesan galat
        $this->followingRedirects()->from(detailUrl($this))->post(sendUrl($this), ['section_editor_id' => $this->editor->id])
            ->assertSee('forwardOpen: true', false)
            ->assertSee('Centang konfirmasi bahwa berkas untuk reviewer tidak memuat identitas penulis.');
    });

    it('mewajibkan pilihan Section Editor dan membatasi catatan internal', function () {
        $this->actingAs($this->eic)->post(sendUrl($this), [])->assertSessionHasErrors('section_editor_id');
        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id, 'internal_notes' => str_repeat('a', 2001)])->assertSessionHasErrors('internal_notes');
    });
});

describe('konflik kepentingan', function () {
    it('melarang EIC yang mengirim naskah itu', function () {
        $this->submission->update(['author_id' => $this->eic->id]);

        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertForbidden();
        $this->actingAs($this->eic)->get(detailUrl($this))->assertOk()->assertSee('penulis naskah ini')->assertDontSee('Teruskan ke review');

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Submitted);
    });

    it('melarang EIC yang tercatat sebagai co-author dengan akun tertaut', function () {
        SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $this->eic->id]);

        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertForbidden();

        expect(EditorialDecision::count())->toBe(0);
    });

    it('tetap mengizinkan EIC lain', function () {
        $this->submission->update(['author_id' => $this->eic->id]);
        $other = userWithRole(RoleSlug::Eic, $this->journal);

        $this->actingAs($other)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertSessionHasNoErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InReview)
            ->and(EditorialDecision::sole()->editor_id)->toBe($other->id);
    });
});

describe('keputusan ganda', function () {
    it('memberi pesan sudah diputuskan pada EIC kedua dan tidak membuat keputusan atau log kedua', function () {
        $second = userWithRole(RoleSlug::Eic, $this->journal);
        $other  = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->section->editors()->attach($other->id);

        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertSessionHasNoErrors();
        $this->actingAs($second)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $other->id])
            ->assertRedirect(detailUrl($this))
            ->assertSessionHasErrors('screening');

        expect($this->submission->fresh()->section_editor_id)->toBe($this->editor->id)
            ->and(EditorialDecision::count())->toBe(1)
            ->and(SubmissionLog::where('action', 'sent_to_review')->count())->toBe(1);
    });

    it('mengulang permintaan yang sama tidak menggandakan apa pun', function () {
        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id]);
        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertSessionHasErrors('screening');

        expect(EditorialDecision::count())->toBe(1)
            ->and(SubmissionLog::where('action', 'sent_to_review')->count())->toBe(1);
    });
});

describe('otorisasi', function () {
    it('menolak 403 sebelum validasi untuk pengguna tak berhak', function (string $case) {
        $user = match ($case) {
            'author'          => $this->submission->author,
            'section editor'  => $this->editor,
            'admin jurnal'    => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'admin sistem'    => userWithRole(RoleSlug::SystemAdmin),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic),
            'EIC nonaktif'    => userWithRole(RoleSlug::Eic, $this->journal, 'inactive'),
        };

        $this->actingAs($user)->post(sendUrl($this), [])->assertForbidden();

        expect(EditorialDecision::count())->toBe(0);
    })->with(['author', 'section editor', 'admin jurnal', 'admin sistem', 'EIC jurnal lain', 'EIC nonaktif']);

    it('memberi 404 untuk naskah jurnal lain dan 403 untuk draft', function () {
        $other   = Journal::factory()->create();
        $foreign = Submission::factory()->submitted()->create(['journal_id' => $other->id]);
        $draft   = Submission::factory()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->eic)->post(sendUrl($this, $foreign), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertNotFound();
        $this->actingAs($this->eic)->post(sendUrl($this, $draft), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertForbidden();
    });

    it('tidak meloloskan naskah yang bukan submitted', function () {
        $this->submission->update(['status' => SubmissionStatus::Withdrawn]);

        $this->actingAs($this->eic)->post(sendUrl($this), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id])->assertSessionHasErrors('screening');

        expect(EditorialDecision::count())->toBe(0);
    });
});
