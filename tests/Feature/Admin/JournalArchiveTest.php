<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;

/**
 * @param  list<string>  $statuses
 */
function journalWithSubmissions(array $statuses): Journal
{
    $journal = Journal::factory()->create();

    foreach ($statuses as $status) {
        insertSubmission(['journal_id' => $journal->id, 'status' => $status]);
    }

    return $journal;
}

/**
 * @return array<string, mixed>
 */
function journalFormPayload(Journal $journal, string $status): array
{
    return [
        'name'          => $journal->name,
        'slug'          => $journal->slug,
        'contact_email' => $journal->contact_email,
        'status'        => $status,
    ];
}

beforeEach(function () {
    $this->admin = userWithRole(RoleSlug::SystemAdmin);
});

describe('jalur satuan', function () {
    it('menolak mengarsipkan jurnal dengan naskah dalam review', function (Closure $archive, string $errorKey) {
        $journal = journalWithSubmissions(['in_review', 'in_review', 'draft']);

        $archive($this->actingAs($this->admin)->from(route('admin.journals.show', $journal)), $journal)
            ->assertRedirect(route('admin.journals.show', $journal))
            ->assertSessionHasErrors([$errorKey => "{$journal->name} masih punya 2 naskah berjalan dan belum dapat diarsipkan."]);

        expect($journal->fresh()->status)->toBe(Journal::STATUS_ACTIVE);
    })->with([
        'ubah status' => [fn ($request, Journal $journal) => $request->patch(route('admin.journals.status', $journal), ['status' => 'archived']), 'general'],
        'form edit'   => [fn ($request, Journal $journal) => $request->put(route('admin.journals.update', $journal), journalFormPayload($journal, 'archived')), 'status'],
    ]);

    it('menampilkan alasan penolakan pengarsipan di halaman daftar jurnal', function () {
        $journal = journalWithSubmissions(['in_review']);

        $this->actingAs($this->admin)
            ->from(route('admin.journals.index'))
            ->followingRedirects()
            ->patch(route('admin.journals.status', $journal), ['status' => 'archived'])
            ->assertOk()
            ->assertSee("{$journal->name} masih punya 1 naskah berjalan dan belum dapat diarsipkan.");
    });

    it('mengarsipkan jurnal yang hanya punya draft atau naskah berstatus akhir', function () {
        $journal = journalWithSubmissions(['draft', 'published', 'rejected', 'desk_rejected', 'withdrawn']);

        $this->actingAs($this->admin)
            ->patch(route('admin.journals.status', $journal), ['status' => 'archived'])
            ->assertSessionHasNoErrors();

        expect($journal->fresh()->status)->toBe(Journal::STATUS_ARCHIVED);
    });

    it('tetap mengizinkan perubahan selain pengarsipan pada jurnal dengan naskah berjalan', function () {
        $journal = journalWithSubmissions(['in_review']);

        $this->actingAs($this->admin)
            ->patch(route('admin.journals.status', $journal), ['status' => 'pending_config'])
            ->assertSessionHasNoErrors();

        expect($journal->fresh()->status)->toBe(Journal::STATUS_PENDING);
    });
});

it('membatasi aksi status jurnal hanya untuk Admin Sistem', function () {
    $journal = journalWithSubmissions([]);

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.journals.status', $journal), ['status' => 'archived'])
        ->assertForbidden();
});
