<?php

use App\Enums\RoleSlug;
use App\Models\Journal;

it('menerapkan filter otomatis tanpa tombol Terapkan', function (RoleSlug $role, string $routeName, bool $journalScoped) {
    $journal = Journal::factory()->create();
    $user    = userWithRole($role, $role === RoleSlug::SystemAdmin ? null : $journal);

    $this->actingAs($user)->get($journalScoped ? route($routeName, $journal) : route($routeName))
        ->assertOk()
        ->assertSee('data-auto-submit', false)
        ->assertDontSee('>Terapkan<', false);
})->with([
    'Admin Sistem: Jurnal'    => [RoleSlug::SystemAdmin, 'admin.journals.index', false],
    'Admin Sistem: Pengguna'  => [RoleSlug::SystemAdmin, 'admin.users.index', false],
    'Author: Naskah'          => [RoleSlug::Author, 'submissions.index', false],
    'Admin Jurnal: Pengguna'  => [RoleSlug::JournalAdmin, 'journal.manage.members.index', true],
    'Admin Jurnal: Diterima'  => [RoleSlug::JournalAdmin, 'journal.manage.accepted.index', true],
    'Admin Jurnal: Penugasan' => [RoleSlug::JournalAdmin, 'journal.manage.editors.index', true],
    'EIC: Screening'          => [RoleSlug::Eic, 'journal.editorial.screening', true],
    'EIC: Menunggu Keputusan' => [RoleSlug::Eic, 'journal.editorial.decisions', true],
    'EIC: Semua Naskah'       => [RoleSlug::Eic, 'journal.editorial.submissions.index', true],
    'EIC: Copyediting'        => [RoleSlug::Eic, 'journal.editorial.copyediting.index', true],
    'EIC: Edisi'              => [RoleSlug::Eic, 'journal.editorial.issues.index', true],
    'Section Editor: Naskah'  => [RoleSlug::SectionEditor, 'journal.editorial.assigned.index', true],
    'Copy Editor: Penugasan'  => [RoleSlug::CopyEditor, 'journal.copyediting.index', true],
]);
