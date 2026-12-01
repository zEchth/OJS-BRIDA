<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;

beforeEach(function () {
    $this->journal    = Journal::factory()->create();
    $this->eic        = userWithRole(RoleSlug::Eic, $this->journal);
    $this->submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);
    $this->reason     = 'Naskah di luar fokus dan ruang lingkup jurnal ini.';
});

function rejectUrl(object $test, ?Submission $submission = null): string
{
    return route('journal.editorial.submissions.desk-reject', [$test->journal, $submission ?? $test->submission]);
}

function rejectDetailUrl(object $test): string
{
    return route('journal.editorial.submissions.show', [$test->journal, $test->submission]);
}

describe('menolak naskah', function () {
    it('mengubah naskah menjadi desk_rejected final dan mengosongkan tahap dan tenggat', function () {
        $this->actingAs($this->eic)
            ->post(rejectUrl($this), ['comments_to_author' => $this->reason, 'reject_notes' => 'Terlalu umum.'])
            ->assertRedirect(rejectDetailUrl($this))
            ->assertSessionHasNoErrors();

        $fresh = $this->submission->fresh();
        expect($fresh->status)->toBe(SubmissionStatus::DeskRejected)
            ->and($fresh->current_stage)->toBeNull()
            ->and($fresh->due_at)->toBeNull()
            ->and($fresh->section_editor_id)->toBeNull();
    });

    it('mencatat satu keputusan dan satu log tanpa alasan di log', function () {
        $this->actingAs($this->eic)->post(rejectUrl($this), ['comments_to_author' => $this->reason, 'reject_notes' => 'Terlalu umum.']);

        $decision = EditorialDecision::sole();
        expect($decision->editor_id)->toBe($this->eic->id)
            ->and($decision->decision_stage)->toBe('screening')
            ->and($decision->decision)->toBe('desk_reject')
            ->and($decision->comments_to_author)->toBe($this->reason)
            ->and($decision->internal_notes)->toBe('Terlalu umum.');

        $log = SubmissionLog::where('action', 'desk_rejected')->sole();
        expect($log->user_id)->toBe($this->eic->id)
            ->and($log->from_status)->toBe('submitted')
            ->and($log->to_status)->toBe('desk_rejected')
            ->and($log->description)->toBeNull();
    });

    it('tetap bisa walau seksi belum punya Section Editor', function () {
        $this->submission->section->editors()->detach();

        $this->actingAs($this->eic)->post(rejectUrl($this), ['comments_to_author' => $this->reason])->assertSessionHasNoErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::DeskRejected);
    });

    it('mewajibkan alasan untuk author dan membatasi panjangnya', function (array $input) {
        $this->actingAs($this->eic)->post(rejectUrl($this), $input)->assertSessionHasErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Submitted)
            ->and(EditorialDecision::count())->toBe(0);
    })->with([
        'kosong'          => [[]],
        'hanya spasi'     => [['comments_to_author' => '      ']],
        'terlalu pendek'  => [['comments_to_author' => 'singkat']],
        'terlalu panjang' => [['comments_to_author' => str_repeat('a', 5001)]],
        'catatan panjang' => [['comments_to_author' => 'Alasan yang cukup panjang.', 'reject_notes' => str_repeat('a', 2001)]],
    ]);

    it('menampilkan form tolak dengan konfirmasi pada naskah submitted', function () {
        $this->actingAs($this->eic)->get(rejectDetailUrl($this))
            ->assertSee('Tolak naskah')
            ->assertSee('Keputusan desk reject bersifat final', false);
    });

    it('tidak menyediakan pembatalan: keputusan kedua ditolak dengan pesan sudah diputuskan', function () {
        $this->actingAs($this->eic)->post(rejectUrl($this), ['comments_to_author' => $this->reason]);
        $this->actingAs($this->eic)->get(rejectDetailUrl($this))->assertDontSee('Tolak naskah')->assertDontSee('Teruskan ke review');

        $this->actingAs($this->eic)->post(rejectUrl($this), ['comments_to_author' => $this->reason])->assertSessionHasErrors('screening');

        expect(EditorialDecision::count())->toBe(1)
            ->and(SubmissionLog::where('action', 'desk_rejected')->count())->toBe(1);
    });
});

describe('konflik kepentingan dan keputusan ganda', function () {
    it('melarang EIC yang pengirim atau co-author dengan akun', function (string $case) {
        match ($case) {
            'pengirim'  => $this->submission->update(['author_id' => $this->eic->id]),
            'co-author' => SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $this->eic->id]),
        };

        $this->actingAs($this->eic)->post(rejectUrl($this), ['comments_to_author' => $this->reason])->assertForbidden();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Submitted)
            ->and(EditorialDecision::count())->toBe(0);
    })->with(['pengirim', 'co-author']);

    it('mengizinkan EIC lain untuk naskah EIC', function () {
        $this->submission->update(['author_id' => $this->eic->id]);
        $other = userWithRole(RoleSlug::Eic, $this->journal);

        $this->actingAs($other)->post(rejectUrl($this), ['comments_to_author' => $this->reason])->assertSessionHasNoErrors();

        expect(EditorialDecision::sole()->editor_id)->toBe($other->id);
    });

    it('membiarkan hanya satu EIC menang bila naskah sudah diteruskan ke review lebih dulu', function () {
        $section = Section::factory()->for($this->journal)->create();
        $editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $section->editors()->attach($editor->id);
        $this->submission->update(['section_id' => $section->id]);
        $second = userWithRole(RoleSlug::Eic, $this->journal);

        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.send-to-review', [$this->journal, $this->submission]), ['section_editor_id' => $editor->id, 'confirm_anonymized' => '1']);
        $this->actingAs($second)->post(rejectUrl($this), ['comments_to_author' => $this->reason])->assertSessionHasErrors('screening');

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InReview)
            ->and(EditorialDecision::sole()->decision)->toBe('send_to_review');
    });
});

describe('otorisasi', function () {
    it('menolak 403 sebelum validasi untuk pengguna tak berhak', function (string $case) {
        $user = match ($case) {
            'author'          => $this->submission->author,
            'section editor'  => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'admin jurnal'    => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'admin sistem'    => userWithRole(RoleSlug::SystemAdmin),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic),
            'EIC nonaktif'    => userWithRole(RoleSlug::Eic, $this->journal, 'inactive'),
        };

        $this->actingAs($user)->post(rejectUrl($this), [])->assertForbidden();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Submitted);
    })->with(['author', 'section editor', 'admin jurnal', 'admin sistem', 'EIC jurnal lain', 'EIC nonaktif']);

    it('memberi 404 untuk naskah jurnal lain', function () {
        $foreign = Submission::factory()->submitted()->create();

        $this->actingAs($this->eic)->post(rejectUrl($this, $foreign), ['comments_to_author' => $this->reason])->assertNotFound();
    });
});

describe('tampilan author', function () {
    beforeEach(function () {
        $this->actingAs($this->eic)->post(rejectUrl($this), ['comments_to_author' => $this->reason, 'reject_notes' => 'RAHASIA-INTERNAL']);
        $this->author = $this->submission->author;
        grantRole($this->author, RoleSlug::Author, $this->journal);
    });

    it('menampilkan alasan desk reject dan riwayat tanpa catatan internal atau identitas EIC', function () {
        $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertSee($this->reason)
            ->assertSee('Ditolak pada tahap screening')
            ->assertDontSee('RAHASIA-INTERNAL')
            ->assertDontSee($this->eic->name)
            ->assertDontSee($this->eic->email);
    });

    it('tidak menampilkan blok keputusan pada naskah yang tidak ditolak', function () {
        $other = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);

        $this->actingAs($this->author)->get(route('submissions.show', $other))->assertDontSee('Keputusan editor');
    });

    it('tidak membuka alasan ke author lain', function () {
        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->get(route('submissions.show', $this->submission))->assertForbidden();
    });

    it('tidak lagi bisa ditarik oleh author', function () {
        $this->actingAs($this->author)->get(route('submissions.show', $this->submission))->assertDontSee('Tarik naskah');
        $this->actingAs($this->author)->post(route('submissions.withdraw', $this->submission))->assertForbidden();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::DeskRejected);
    });
});
