<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Review;
use App\Models\Section;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
| Semua tes berjalan di MySQL `ojs_testing` (lihat phpunit.xml).
| Feature test selalu memakai RefreshDatabase; peran di-seed oleh Tests\TestCase.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

/**
 * Pengguna dengan satu penugasan peran.
 * Peran system (Admin Sistem) mengabaikan $journal. Peran jurnal tanpa $journal membuat jurnal aktif baru.
 *
 * @param  'active'|'pending'|'inactive'  $status
 */
function userWithRole(RoleSlug $role, ?Journal $journal = null, string $status = 'active', ?User $user = null): User
{
    $user ??= User::factory()->create();

    grantRole($user, $role, $journal, $status);

    return $user;
}

/**
 * Menambah penugasan peran ke pengguna yang sudah ada (misalnya agar punya dua peran).
 *
 * @param  'active'|'pending'|'inactive'  $status
 */
function grantRole(User $user, RoleSlug $role, ?Journal $journal = null, string $status = 'active'): UserJournalRole
{
    $attributes = ['user_id' => $user->id, 'status' => $status];

    if (! $role->isSystem()) {
        $attributes['journal_id'] = ($journal ?? Journal::factory()->create())->id;
    }

    return UserJournalRole::factory()->role($role)->create($attributes);
}

/**
 * Menyisipkan naskah langsung ke database (model Submission baru ada di Fase 4).
 * Seksi dan jenis naskah dibuat di jurnal yang sama bila tidak diberikan.
 *
 * @param  array<string, mixed>  $overrides  wajib berisi journal_id
 */
function insertSubmission(array $overrides): int
{
    $journal = Journal::findOrFail($overrides['journal_id']);

    $overrides['section_id'] ??= Section::factory()->for($journal)->create()->id;
    $overrides['manuscript_type_id'] ??= ManuscriptType::factory()->for($journal)->create()->id;

    return DB::table('submissions')->insertGetId(array_merge([
        'author_id' => User::factory()->create()->id,
        'title'     => 'Naskah uji',
        'status'    => 'draft',
    ], $overrides));
}

/** Memasang satu lampiran review pada review (syarat pengiriman review). */
function attachReviewFile(Review $review): SubmissionFile
{
    $review->loadMissing('round');

    return SubmissionFile::factory()->create([
        'submission_id'       => $review->round->submission_id,
        'review_round_id'     => $review->review_round_id,
        'review_id'           => $review->id,
        'uploaded_by'         => $review->reviewer_id,
        'file_stage'          => 'review',
        'file_type'           => SubmissionFile::TYPE_REVIEW_ATTACHMENT,
        'visible_to_reviewer' => false,
        'file_name'           => 'anotasi.pdf',
    ]);
}

/**
 * Tujuan setiap notifikasi milik pengguna, diperoleh dengan membuka notifikasi lewat halaman Notifikasi
 * (rute notifications.open menandai dibaca lalu mengarahkan ke tujuannya).
 *
 * @return list<string|null>
 */
function notificationDestinations(User $user): array
{
    return UserNotification::where('user_id', $user->id)->get()
        ->map(fn (UserNotification $notification) => test()->actingAs($user)->get(route('notifications.open', $notification))->headers->get('Location'))
        ->all();
}
