<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Mail\NotificationMail;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Mail;

describe('undangan reviewer', function () {
    it('mengirim notifikasi in-app dan email ke reviewer yang diundang', function () {
        Mail::fake();

        $journal  = Journal::factory()->create();
        $editor   = userWithRole(RoleSlug::SectionEditor, $journal);
        $reviewer = userWithRole(RoleSlug::Reviewer, $journal);

        $submission = Submission::factory()->submitted()->create([
            'journal_id'        => $journal->id,
            'status'            => SubmissionStatus::InReview,
            'current_stage'     => 'editor_assignment',
            'section_editor_id' => $editor->id,
        ]);

        $this->actingAs($editor)
            ->post(route('journal.editorial.assigned.reviewers.invite', [$journal, $submission]), ['reviewer_id' => $reviewer->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_notifications', ['user_id' => $reviewer->id, 'type' => 'reviewer_invited']);

        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($reviewer->email)
            && $mail->notification->type === 'reviewer_invited');
    });
});

describe('permintaan peran baru', function () {
    it('memberi tahu Admin Jurnal aktif jurnal itu saja, lewat notifikasi dan email', function () {
        Mail::fake();

        $journal    = Journal::factory()->create(['allow_author_self_register' => false]);
        $otherAdmin = userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create());
        $admin      = userWithRole(RoleSlug::JournalAdmin, $journal);
        $inactive   = userWithRole(RoleSlug::JournalAdmin, $journal, 'inactive');
        $requester  = User::factory()->create();

        $this->actingAs($requester)
            ->post(route('settings.roles.store'), ['journal_id' => $journal->id, 'role' => 'reviewer'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_notifications', ['user_id' => $admin->id, 'journal_id' => $journal->id, 'type' => 'role_requested']);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $otherAdmin->id, 'type' => 'role_requested']);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $inactive->id, 'type' => 'role_requested']);

        Mail::assertQueued(NotificationMail::class, 1);
        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($admin->email));
    });

    it('tidak memberi tahu bila Author langsung aktif lewat pendaftaran mandiri', function () {
        Mail::fake();

        $journal = Journal::factory()->create(['allow_author_self_register' => true]);
        userWithRole(RoleSlug::JournalAdmin, $journal);

        $this->actingAs(User::factory()->create())
            ->post(route('settings.roles.store'), ['journal_id' => $journal->id, 'role' => 'author']);

        $this->assertDatabaseMissing('user_notifications', ['type' => 'role_requested']);
        Mail::assertNothingQueued();
    });

    it('menautkan notifikasi ke daftar permintaan pending hanya untuk Admin Jurnal', function () {
        Mail::fake();

        $journal = Journal::factory()->create(['allow_author_self_register' => false]);
        $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

        $this->actingAs(User::factory()->create())
            ->post(route('settings.roles.store'), ['journal_id' => $journal->id, 'role' => 'reviewer']);

        Mail::assertQueued(NotificationMail::class, function (NotificationMail $mail) use ($journal) {
            $html = $mail->render();

            return str_contains($html, route('journal.manage.members.index', [$journal, 'status' => 'pending']));
        });
        expect($admin->is_active)->toBeTrue();
    });
});

describe('aturan pengiriman email', function () {
    it('tidak mengirim email untuk notifikasi informatif', function () {
        Mail::fake();
        $user = User::factory()->create();

        UserNotification::create(['user_id' => $user->id, 'type' => 'review_submitted', 'title' => 'Review masuk']);

        $this->assertDatabaseHas('user_notifications', ['user_id' => $user->id, 'type' => 'review_submitted']);
        Mail::assertNothingQueued();
    });

    it('tidak mengirim email ke akun nonaktif', function () {
        Mail::fake();
        $user = User::factory()->create(['is_active' => false]);

        UserNotification::create(['user_id' => $user->id, 'type' => 'decision_made', 'title' => 'Keputusan']);

        Mail::assertNothingQueued();
    });

    it('mengantrekan email, bukan mengirimnya sinkron', function () {
        Mail::fake();
        $user = User::factory()->create();

        UserNotification::create(['user_id' => $user->id, 'type' => 'decision_made', 'title' => 'Keputusan', 'message' => 'Isi']);

        Mail::assertQueued(NotificationMail::class);
        Mail::assertNotSent(NotificationMail::class);
    });

    it('tidak menggagalkan aksi bila email gagal diantrekan', function () {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('antrean mati'));
        $user = User::factory()->create();

        $notification = UserNotification::create(['user_id' => $user->id, 'type' => 'decision_made', 'title' => 'Keputusan']);

        expect($notification->exists)->toBeTrue();
    });
});

describe('isi email', function () {
    it('memuat judul dan pesan notifikasi dalam bahasa Indonesia', function () {
        $user = User::factory()->create(['name' => 'Budi']);

        $notification = UserNotification::create([
            'user_id' => $user->id, 'type' => 'decision_made',
            'title'   => 'Naskah Anda diterima', 'message' => 'Buka detail naskah.',
        ]);

        $html = (new NotificationMail($notification))->render();

        expect($html)->toContain('Halo, Budi!')->toContain('Naskah Anda diterima')->toContain('Buka detail naskah.');
    });

    it('menampilkan sintaks Markdown dari nama atau judul sebagai teks, bukan tautan atau gambar (temuan audit F08)', function () {
        $user = User::factory()->create(['name' => '[Verifikasi akun](https://attacker.invalid/login)']);

        $notification = UserNotification::create([
            'user_id' => $user->id, 'type' => 'decision_made',
            'title'   => 'Naskah [unduh](https://attacker.invalid/t)',
            'message' => 'Studi ![p](https://attacker.invalid/p.png) dan [unduh naskah](https://attacker.invalid/naskah) <b>tebal</b>',
        ]);

        $html = (new NotificationMail($notification))->render();

        expect($html)->not->toContain('href="https://attacker.invalid')
            ->not->toContain('src="https://attacker.invalid')
            ->not->toContain('<b>tebal</b>')
            ->toContain('unduh naskah');
    });
});
