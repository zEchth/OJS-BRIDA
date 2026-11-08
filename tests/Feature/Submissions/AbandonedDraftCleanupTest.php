<?php

use App\Enums\SubmissionStatus;
use App\Mail\NotificationMail;
use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Mail::fake();
    Storage::fake('s3');
    Carbon::setTestNow('2026-11-10 08:00:00');
    config(['drafts.retention_days' => 90, 'drafts.warning_days' => 14]);
});

afterEach(fn () => Carbon::setTestNow());

function idleDraft(int $idleDays, array $attributes = []): Submission
{
    $draft = Submission::factory()->draft()->create($attributes);
    DB::table('submissions')->where('id', $draft->id)->update(['updated_at' => now()->subDays($idleDays), 'created_at' => now()->subDays($idleDays + 5)]);

    return $draft->fresh();
}

function draftFile(Submission $draft, ?Carbon $createdAt = null): SubmissionFile
{
    $path = "journals/{$draft->journal_id}/submissions/{$draft->id}/".fake()->uuid().'.pdf';
    Storage::disk('s3')->put($path, 'isi');
    $file = SubmissionFile::factory()->for($draft)->create(['uploaded_by' => $draft->author_id, 'storage_path' => $path]);
    DB::table('submission_files')->where('id', $file->id)->update(['created_at' => $createdAt ?? now()->subDays(200)]);

    return $file->fresh();
}

function cleanupDrafts(): void
{
    test()->artisan('drafts:cleanup')->assertSuccessful();
}

it('tidak menyentuh draft yang masih baru', function () {
    $draft = idleDraft(10);

    cleanupDrafts();

    expect($draft->fresh()->draft_warned_at)->toBeNull();
    $this->assertDatabaseMissing('user_notifications', ['type' => 'draft_expiring']);
});

it('memperingatkan author sekali saat draft idle mendekati batas, lewat notifikasi dan email', function () {
    $draft = idleDraft(80);

    cleanupDrafts();
    cleanupDrafts();

    expect($draft->fresh()->draft_warned_at)->not->toBeNull()
        ->and(DB::table('user_notifications')->where('user_id', $draft->author_id)->where('type', 'draft_expiring')->count())->toBe(1);
    Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($draft->author->email));
});

it('peringatan tidak menggeser penanda aktivitas draft', function () {
    $draft   = idleDraft(80);
    $updated = $draft->updated_at->copy();

    cleanupDrafts();

    expect($draft->fresh()->updated_at->equalTo($updated))->toBeTrue();
});

it('tidak menghapus draft yang idle melewati batas tapi baru diperingatkan', function () {
    $draft = idleDraft(120);

    cleanupDrafts();

    expect(Submission::whereKey($draft->id)->exists())->toBeTrue()
        ->and($draft->fresh()->draft_warned_at)->not->toBeNull();
});

it('menghapus draft beserta berkas S3-nya setelah masa peringatan lewat', function () {
    $draft = idleDraft(120);
    $file  = draftFile($draft);

    cleanupDrafts();
    expect(Submission::whereKey($draft->id)->exists())->toBeTrue();

    Carbon::setTestNow(now()->addDays(15));
    cleanupDrafts();

    expect(Submission::whereKey($draft->id)->exists())->toBeFalse()
        ->and(SubmissionFile::whereKey($file->id)->exists())->toBeFalse();
    Storage::disk('s3')->assertMissing($file->storage_path);
});

it('tidak menghapus draft yang disentuh sesudah diperingatkan, dan memperingatkan lagi bila idle kembali', function () {
    $draft = idleDraft(80);
    cleanupDrafts();

    Carbon::setTestNow(now()->addDays(10));
    DB::table('submissions')->where('id', $draft->id)->update(['updated_at' => now()]);
    cleanupDrafts();
    expect(Submission::whereKey($draft->id)->exists())->toBeTrue();

    Carbon::setTestNow(now()->addDays(80));
    cleanupDrafts();

    expect(DB::table('user_notifications')->where('type', 'draft_expiring')->count())->toBe(2);
});

it('menganggap unggahan berkas terbaru sebagai aktivitas draft', function () {
    $draft = idleDraft(120);
    draftFile($draft, now()->subDays(3));

    cleanupDrafts();

    expect($draft->fresh()->draft_warned_at)->toBeNull();
});

it('tidak pernah menyentuh naskah yang sudah dikirim', function () {
    $submitted = Submission::factory()->submitted()->create(['status' => SubmissionStatus::InReview]);
    DB::table('submissions')->where('id', $submitted->id)->update(['updated_at' => now()->subDays(400)]);

    cleanupDrafts();
    Carbon::setTestNow(now()->addDays(30));
    cleanupDrafts();

    expect(Submission::whereKey($submitted->id)->exists())->toBeTrue()->and($submitted->fresh()->draft_warned_at)->toBeNull();
});

it('menghormati batas waktu dari konfigurasi', function () {
    config(['drafts.retention_days' => 30, 'drafts.warning_days' => 7]);
    $draft = idleDraft(25);

    cleanupDrafts();

    expect($draft->fresh()->draft_warned_at)->not->toBeNull();
});

it('draft yang dihapus author sendiri tetap bersih seperti sebelumnya', function () {
    $draft = idleDraft(1);
    $file  = draftFile($draft);

    $this->actingAs($draft->author)->delete(route('submissions.destroy', $draft))->assertRedirect(route('submissions.index'));

    expect(Submission::whereKey($draft->id)->exists())->toBeFalse();
    Storage::disk('s3')->assertMissing($file->storage_path);
});
