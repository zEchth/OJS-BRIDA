<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Models\UserNotification;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
});

function readyDraft(object $test, ?User $author = null): Submission
{
    $author ??= $test->author;
    $draft = Submission::factory()->create([
        'journal_id'             => $test->journal->id,
        'author_id'              => $author->id,
        'title'                  => 'Mikrohidro untuk Desa',
        'abstract'               => 'Abstrak lengkap.',
        'keywords'               => ['energi', 'desa', 'mikrohidro'],
        'requirements_agreed_at' => now(),
        'requirements_snapshot'  => [],
    ]);
    SubmissionFile::factory()->for($draft)->create(['uploaded_by' => $author->id]);
    $draft->ensureSubmitterContributor();

    return $draft;
}

function notificationsFor(User $user, string $type): int
{
    return UserNotification::where('user_id', $user->id)->where('type', $type)->count();
}

describe('naskah baru masuk', function () {
    it('memberi tahu semua EIC aktif di jurnal itu saja', function () {
        $secondEic     = userWithRole(RoleSlug::Eic, $this->journal);
        $inactiveRole  = userWithRole(RoleSlug::Eic, $this->journal, 'inactive');
        $otherJournal  = userWithRole(RoleSlug::Eic);
        $sectionEditor = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $draft         = readyDraft($this);

        $this->actingAs($this->author)->post(route('wizard.submit', $draft))->assertSessionHasNoErrors();

        foreach ([$this->eic, $secondEic] as $eic) {
            expect(notificationsFor($eic, 'submission_received'))->toBe(1);
        }
        foreach ([$inactiveRole, $otherJournal, $sectionEditor, $this->author] as $other) {
            expect(UserNotification::where('user_id', $other->id)->count())->toBe(0);
        }

        $notification = UserNotification::where('user_id', $this->eic->id)->sole();
        expect($notification->submission_id)->toBe($draft->id)
            ->and($notification->message)->toContain('BR-'.$draft->id)->toContain('Mikrohidro untuk Desa');
    });

    it('tidak memberi tahu EIC yang adalah pengirim naskah itu sendiri', function () {
        $draft = readyDraft($this, $this->eic);
        grantRole($this->eic, RoleSlug::Author, $this->journal);

        $this->actingAs($this->eic)->post(route('wizard.submit', $draft))->assertSessionHasNoErrors();

        expect(notificationsFor($this->eic, 'submission_received'))->toBe(0);
    });

    it('tidak membuat notifikasi bila pengiriman gagal atau diulang', function () {
        $draft = readyDraft($this);
        $draft->update(['title' => '']);

        $this->actingAs($this->author)->post(route('wizard.submit', $draft));
        expect(UserNotification::count())->toBe(0);

        $draft->update(['title' => 'Judul Lengkap']);
        $this->actingAs($this->author)->post(route('wizard.submit', $draft));
        $this->actingAs($this->author)->post(route('wizard.submit', $draft));

        expect(notificationsFor($this->eic, 'submission_received'))->toBe(1);
    });
});

describe('keputusan screening', function () {
    beforeEach(function () {
        $this->section = Section::factory()->for($this->journal)->create();
        $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->section->editors()->attach($this->editor->id);
        $this->submission = Submission::factory()->submitted()->create([
            'journal_id' => $this->journal->id, 'section_id' => $this->section->id, 'author_id' => $this->author->id, 'title' => 'Judul Naskah',
        ]);
    });

    it('memberi tahu Section Editor dan author saat diteruskan ke review', function () {
        $this->actingAs($this->eic)->post(
            route('journal.editorial.submissions.send-to-review', [$this->journal, $this->submission]),
            ['section_editor_id' => $this->editor->id, 'confirm_anonymized' => '1', 'internal_notes' => 'RAHASIA-INTERNAL']
        );

        expect(notificationsFor($this->editor, 'editor_assigned'))->toBe(1)
            ->and(notificationsFor($this->author, 'submission_in_review'))->toBe(1)
            ->and(UserNotification::count())->toBe(2);

        $forAuthor = UserNotification::where('user_id', $this->author->id)->sole();
        expect($forAuthor->message)->not->toContain($this->eic->name)->not->toContain('RAHASIA-INTERNAL');
    });

    it('memberi tahu author saat desk reject tanpa membocorkan alasan atau identitas EIC', function () {
        $this->actingAs($this->eic)->post(
            route('journal.editorial.submissions.desk-reject', [$this->journal, $this->submission]),
            ['comments_to_author' => 'Di luar ruang lingkup jurnal.', 'reject_notes' => 'RAHASIA-INTERNAL']
        );

        $notification = UserNotification::where('user_id', $this->author->id)->sole();
        expect($notification->type)->toBe('desk_rejected')
            ->and($notification->submission_id)->toBe($this->submission->id)
            ->and($notification->message)->not->toContain($this->eic->name)->not->toContain('RAHASIA-INTERNAL')->not->toContain('ruang lingkup')
            ->and(UserNotification::count())->toBe(1);
    });

    it('tidak membuat notifikasi bila keputusan ditolak atau diulang', function () {
        $second = userWithRole(RoleSlug::Eic, $this->journal);
        $url    = route('journal.editorial.submissions.send-to-review', [$this->journal, $this->submission]);

        // Section Editor tidak sah: tidak ada notifikasi
        $this->actingAs($this->eic)->post($url, ['confirm_anonymized' => '1', 'section_editor_id' => User::factory()->create()->id]);
        expect(UserNotification::count())->toBe(0);

        $this->actingAs($this->eic)->post($url, ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id]);
        $this->actingAs($second)->post($url, ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id]);
        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.desk-reject', [$this->journal, $this->submission]), ['comments_to_author' => 'Alasan yang cukup panjang.']);

        expect(UserNotification::count())->toBe(2);
    });

    it('mencatat penulis konflik: EIC penulis tidak memicu notifikasi apa pun', function () {
        SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $this->eic->id]);

        $this->actingAs($this->eic)->post(
            route('journal.editorial.submissions.desk-reject', [$this->journal, $this->submission]),
            ['comments_to_author' => 'Alasan yang cukup panjang.']
        )->assertForbidden();

        expect(UserNotification::count())->toBe(0);
    });

    it('menampilkan notifikasi di halaman Notifikasi penerima', function () {
        $this->actingAs($this->eic)->post(route('journal.editorial.submissions.send-to-review', [$this->journal, $this->submission]), ['confirm_anonymized' => '1', 'section_editor_id' => $this->editor->id]);

        $this->actingAs($this->editor)->get(route('notifications.index'))->assertSee('Anda ditugaskan pada sebuah naskah');
        $this->actingAs($this->author)->get(route('notifications.index'))->assertSee('Naskah Anda diteruskan ke review');
    });
});

describe('kartu EIC di halaman Screening', function () {
    it('menghitung Terlambat di semua tahap sama dengan daftar Semua Naskah dan menautkannya', function () {
        Submission::factory()->submitted()->count(2)->create(['journal_id' => $this->journal->id]);
        Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'due_at' => now()->subDay()]);
        Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => 'in_review', 'current_stage' => 'review', 'due_at' => now()->subDay()]);
        Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => 'in_production', 'current_stage' => 'production', 'due_at' => now()->subDays(2)]);
        Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => 'published', 'current_stage' => null, 'due_at' => now()->subDay()]);
        Submission::factory()->submitted()->create(['due_at' => now()->subDay()]);

        $response = $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))->assertOk();

        $response->assertSee(e(route('journal.editorial.submissions.index', [$this->journal, 'terlambat' => 1])), false)
            ->assertDontSee('Screening Terlambat')
            ->assertDontSee('Menunggu Screening')
            ->assertSee('Menampilkan 1–3 dari 3');

        $card = collect($response->viewData('stats'))->firstWhere('label', 'Terlambat');
        expect($card['value'])->toBe(3);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.index', [$this->journal, 'terlambat' => 1]))
            ->assertSee('Menampilkan 1–3 dari 3');
    });

    it('mengarahkan /dashboard EIC ke Screening dan tidak menampilkan menu Dasbor', function () {
        $this->actingAs($this->eic)->get(route('dashboard'))->assertRedirect(route('journal.editorial.screening', $this->journal));

        $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))
            ->assertDontSee('href="'.route('dashboard').'"', false);
    });
});
