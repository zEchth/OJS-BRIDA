<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Gate::forUser tidak bergantung pada sesi: bukti bahwa Policy tidak membaca peran aktif sesi. */
function can(User $user, string $ability, Submission $submission): bool
{
    return Gate::forUser($user)->allows($ability, $submission);
}

beforeEach(function () {
    $this->owner      = User::factory()->create();
    $this->stranger   = User::factory()->create();
    $this->submission = Submission::factory()->create(['author_id' => $this->owner->id]);
});

describe('pemilik', function () {
    it('boleh melihat, mengunduh berkas, mengubah, dan menghapus draft', function (string $ability) {
        expect(can($this->owner, $ability, $this->submission))->toBeTrue();
    })->with(['view', 'downloadFile', 'update', 'delete']);

    it('tidak boleh menarik draft (draft dihapus, bukan ditarik)', function () {
        expect(can($this->owner, 'withdraw', $this->submission))->toBeFalse();
    });

    it('tidak boleh mengubah atau menghapus naskah yang sudah dikirim, tetapi boleh melihat dan mengunduh', function () {
        $submitted = Submission::factory()->submitted()->create(['author_id' => $this->owner->id]);

        expect(can($this->owner, 'view', $submitted))->toBeTrue()
            ->and(can($this->owner, 'downloadFile', $submitted))->toBeTrue()
            ->and(can($this->owner, 'update', $submitted))->toBeFalse()
            ->and(can($this->owner, 'delete', $submitted))->toBeFalse();
    });

    it('boleh menarik naskah hanya pada status yang mengizinkan Withdrawn', function (SubmissionStatus $status) {
        $submission = Submission::factory()->withStatus($status)->create(['author_id' => $this->owner->id]);

        expect(can($this->owner, 'withdraw', $submission))->toBe($status->canTransitionTo(SubmissionStatus::Withdrawn) && $status !== SubmissionStatus::Draft);
    })->with(SubmissionStatus::cases());

    it('tidak boleh menarik naskah yang sudah diterima atau berstatus akhir', function (SubmissionStatus $status) {
        $submission = Submission::factory()->withStatus($status)->create(['author_id' => $this->owner->id]);

        expect(can($this->owner, 'withdraw', $submission))->toBeFalse();
    })->with([
        SubmissionStatus::InCopyediting, SubmissionStatus::InProduction, SubmissionStatus::Scheduled,
        SubmissionStatus::Published, SubmissionStatus::Rejected, SubmissionStatus::DeskRejected, SubmissionStatus::Withdrawn,
    ]);
});

describe('bukan pemilik', function () {
    it('ditolak untuk semua aksi, termasuk pada naskah yang sudah dikirim', function (string $ability) {
        $submitted = Submission::factory()->submitted()->create(['author_id' => $this->owner->id]);

        expect(can($this->stranger, $ability, $this->submission))->toBeFalse()
            ->and(can($this->stranger, $ability, $submitted))->toBeFalse();
    })->with(['view', 'downloadFile', 'update', 'delete', 'withdraw']);

    it('ditolak walau punya peran Author aktif di jurnal naskah itu', function () {
        grantRole($this->stranger, RoleSlug::Author, $this->submission->journal);

        expect(can($this->stranger, 'view', $this->submission))->toBeFalse();
    });

    it('ditolak walau Admin Jurnal atau Admin Sistem (akses editorial menunggu Fase 5)', function () {
        $admin  = userWithRole(RoleSlug::JournalAdmin, $this->submission->journal);
        $system = userWithRole(RoleSlug::SystemAdmin);

        expect(can($admin, 'view', $this->submission))->toBeFalse()
            ->and(can($system, 'view', $this->submission))->toBeFalse();
    });
});
