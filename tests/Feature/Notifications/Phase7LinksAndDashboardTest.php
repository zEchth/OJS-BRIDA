<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\UserNotification;
use App\Support\Navigation;
use App\Support\NotificationLink;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::RevisionSubmitted,
        'section_editor_id' => $this->editor->id,
    ]);
    $this->author = $this->submission->author;
});

function notificationFor(object $test, $user, string $type): UserNotification
{
    return UserNotification::create([
        'user_id' => $user->id, 'submission_id' => $test->submission->id, 'type' => $type, 'title' => 'T', 'message' => 'M',
    ]);
}

describe('kartu Section Editor di halaman Naskah "Revisi Menunggu Diperiksa"', function () {
    it('sama persis dengan filter daftar Naskah', function () {
        $waiting = $this->submission;
        $other   = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::RevisionRequired, 'section_editor_id' => $this->editor->id, 'title' => 'Masih Menunggu Author']);
        $second  = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::RevisionSubmitted, 'section_editor_id' => $this->editor->id, 'title' => 'Revisi Kedua Menunggu']);
        Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::RevisionSubmitted, 'section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id, 'title' => 'Milik SE Lain']);

        $stats = collect($this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))->viewData('stats'))->keyBy('label');

        expect($stats['Revisi Menunggu Diperiksa']['value'])->toBe(2)
            ->and($stats['Revisi Menunggu Diperiksa']['href'])->toBe(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'revisi_diperiksa']));

        $this->actingAs($this->editor)->get($stats['Revisi Menunggu Diperiksa']['href'])
            ->assertOk()
            ->assertSee($waiting->display_title)->assertSee('Revisi Kedua Menunggu')
            ->assertDontSee('Masih Menunggu Author')->assertDontSee('Milik SE Lain')
            ->assertSee('Filter: Revisi menunggu diperiksa')
            ->assertSee('Menampilkan 1–2 dari 2');
    });

    it('bernilai nol dan tetap menaut bila tidak ada revisi menunggu', function () {
        $this->submission->update(['status' => SubmissionStatus::InReview]);

        $stats = collect($this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))->viewData('stats'))->keyBy('label');

        expect($stats['Revisi Menunggu Diperiksa']['value'])->toBe(0);
    });

    it('mengabaikan naskah yang ditulis SE itu sendiri', function () {
        $this->submission->update(['author_id' => $this->editor->id]);

        $stats = collect($this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))->viewData('stats'))->keyBy('label');

        expect($stats['Revisi Menunggu Diperiksa']['value'])->toBe(0);
    });
});

describe('menu sidebar Section Editor', function () {
    it('tidak punya menu Evaluasi Review dan Periksa Revisi, tetapi kartunya menaut ke Naskah dengan filter aktif', function () {
        $page = $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal));

        $page->assertDontSee('Evaluasi Review')->assertDontSee('Periksa Revisi')
            ->assertSee(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'siap_dievaluasi']), false)
            ->assertSee(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'revisi_diperiksa']), false);
    });

    it('menandai hanya satu menu aktif sesuai filter yang dipakai', function (?string $filter, string $expected) {
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', [$this->journal] + ($filter ? ['filter' => $filter] : [])))->assertOk();

        $assignment = $this->editor->journalRoles()->with(['role', 'journal'])->first();
        $active     = collect(Navigation::for($assignment))->where('active', true)->pluck('label')->all();

        expect($active)->toBe([$expected]);
    })->with([
        'tanpa filter'     => [null, 'Semua naskah'],
        'filter aktif'     => ['aktif', 'Semua naskah'],
        'siap dievaluasi'  => ['siap_dievaluasi', 'Semua naskah'],
        'revisi diperiksa' => ['revisi_diperiksa', 'Semua naskah'],
        'production'       => ['production', 'Production'],
    ]);
});

describe('tautan notifikasi Fase 7', function () {
    it('recommendation_sent menaut ke detail naskah EIC bagi EIC', function () {
        $notification = notificationFor($this, $this->eic, 'recommendation_sent');

        expect(NotificationLink::for($notification, $this->eic))
            ->toBe(route('journal.editorial.submissions.show', [$this->journal, $this->submission]));
    });

    it('decision_made dan revision_requested menaut ke detail naskah author', function (string $type) {
        $notification = notificationFor($this, $this->author, $type);

        expect(NotificationLink::for($notification, $this->author))->toBe(route('submissions.show', $this->submission));
    })->with(['decision_made', 'revision_requested']);

    it('revision_submitted menaut ke detail naskah SE yang bertugas', function () {
        $notification = notificationFor($this, $this->editor, 'revision_submitted');

        expect(NotificationLink::for($notification, $this->editor))
            ->toBe(route('journal.editorial.assigned.show', [$this->journal, $this->submission]));
    });

    it('tidak memberi tautan bila penerima tidak lagi berhak', function (string $type, string $who) {
        $user = match ($who) {
            'EIC nonaktif'    => tap($this->eic, fn ($eic) => $eic->journalRoles()->update(['status' => 'inactive'])),
            'SE diganti'      => tap($this->editor, fn () => $this->submission->update(['section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id])),
            'bukan pemilik'   => userWithRole(RoleSlug::Author, $this->journal),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
        };

        expect(NotificationLink::for(notificationFor($this, $user, $type), $user->fresh()))->toBeNull();
    })->with([
        ['recommendation_sent', 'EIC nonaktif'],
        ['recommendation_sent', 'EIC jurnal lain'],
        ['revision_submitted', 'SE diganti'],
        ['decision_made', 'bukan pemilik'],
        ['revision_requested', 'bukan pemilik'],
    ]);

    it('halaman notifikasi menampilkan tautan untuk tiap jenis kepada penerima yang berhak', function () {
        $forEditor = notificationFor($this, $this->editor, 'revision_submitted');
        $forEic    = notificationFor($this, $this->eic, 'recommendation_sent');
        $forAuthor = notificationFor($this, $this->author, 'revision_requested');

        foreach ([
            [$this->editor, $forEditor, route('journal.editorial.assigned.show', [$this->journal, $this->submission])],
            [$this->eic, $forEic, route('journal.editorial.submissions.show', [$this->journal, $this->submission])],
            [$this->author, $forAuthor, route('submissions.show', $this->submission)],
        ] as [$user, $notification, $destination]) {
            $this->actingAs($user)->get(route('notifications.index'))->assertSee(route('notifications.open', $notification), false);
            $this->actingAs($user)->get(route('notifications.open', $notification))->assertRedirect($destination);
            expect($notification->fresh()->is_read)->toBeTrue();
        }
    });
});

describe('riwayat naskah untuk author', function () {
    it('menampilkan keputusan dan revisi dikirim dengan label tetap, tanpa description rahasia', function () {
        SubmissionLog::create(['submission_id' => $this->submission->id, 'user_id' => $this->eic->id, 'action' => 'decision_made', 'from_status' => 'awaiting_decision', 'to_status' => 'revision_required', 'description' => 'DESKRIPSI-RAHASIA-KEPUTUSAN']);
        SubmissionLog::create(['submission_id' => $this->submission->id, 'user_id' => $this->author->id, 'action' => 'revision_uploaded', 'from_status' => 'revision_required', 'to_status' => 'revision_submitted']);

        $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertSee('Keputusan editorial')
            ->assertSee('Revisi dikirim')
            ->assertDontSee('DESKRIPSI-RAHASIA-KEPUTUSAN');
    });

    it('menyembunyikan aksi internal Fase 7 dari author', function (string $action) {
        SubmissionLog::create(['submission_id' => $this->submission->id, 'user_id' => $this->editor->id, 'action' => $action, 'description' => 'INTERNAL-'.$action, 'meta' => ['recommendation' => 'reject']]);

        $this->actingAs($this->author)->get(route('submissions.show', $this->submission))
            ->assertOk()
            ->assertDontSee('INTERNAL-'.$action)
            ->assertDontSee('Rekomendasi dikirim ke EIC')
            ->assertDontSee('Revisi diperiksa')
            ->assertDontSee('Reviewer diundang');
    })->with(['recommendation_sent', 'revision_checked', 'reviewer_invited']);

    it('menampilkan aksi internal tersebut di riwayat editorial dengan label tetap', function () {
        SubmissionLog::create(['submission_id' => $this->submission->id, 'user_id' => $this->editor->id, 'action' => 'revision_checked', 'from_status' => 'revision_submitted', 'to_status' => 'awaiting_decision']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertOk()->assertSee('Revisi diperiksa');
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertOk()->assertSee('Revisi diperiksa');
    });
});

it('menampilkan kartu ringkasan Section Editor di semua tab Naskah, termasuk Production', function () {
    $this->actingAs($this->editor)
        ->get(route('journal.editorial.assigned.index', [$this->journal, 'filter' => 'production']))
        ->assertOk()
        ->assertSee('Perlu Reviewer');

    $this->actingAs($this->editor)
        ->get(route('journal.editorial.assigned.index', $this->journal))
        ->assertSee('Perlu Reviewer');
});
