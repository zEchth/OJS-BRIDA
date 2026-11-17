<?php

use App\Enums\RoleSlug;
use App\Models\Journal;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
});

dataset('form jurnal', [
    'Atur Jurnal' => [
        fn (Journal $journal) => userWithRole(RoleSlug::JournalAdmin, $journal),
        fn (Journal $journal) => route('journal.manage.settings.edit', $journal),
        fn (Journal $journal) => route('journal.manage.settings.update', $journal),
        fn (Journal $journal) => [],
    ],
    'Admin Sistem' => [
        fn (Journal $journal) => userWithRole(RoleSlug::SystemAdmin),
        fn (Journal $journal) => route('admin.journals.edit', $journal),
        fn (Journal $journal) => route('admin.journals.update', $journal),
        fn (Journal $journal) => ['slug' => $journal->slug, 'status' => $journal->status],
    ],
]);

it('menampilkan kebijakan akses dan jenis review sebagai info, bukan pilihan', function (Closure $user, Closure $editUrl, Closure $updateUrl, Closure $extra) {
    $this->actingAs($user($this->journal))->get($editUrl($this->journal))
        ->assertOk()
        ->assertSee('Open access')
        ->assertSee('Double blind')
        ->assertDontSee('name="access_policy"', false)
        ->assertDontSee('name="review_type"', false);
})->with('form jurnal');

it('mengabaikan kebijakan akses dan jenis review yang dikirim lewat form', function (Closure $user, Closure $editUrl, Closure $updateUrl, Closure $extra) {
    $this->actingAs($user($this->journal))->put($updateUrl($this->journal), $extra($this->journal) + [
        'name'          => $this->journal->name,
        'contact_email' => 'redaksi@example.test',
        'access_policy' => 'subscription',
        'review_type'   => 'open',
    ])->assertSessionHasNoErrors();

    expect($this->journal->fresh())
        ->access_policy->toBe('open_access')
        ->review_type->toBe('double_blind');
})->with('form jurnal');

it('membuat jurnal baru dengan open access dan double blind', function () {
    $this->actingAs(userWithRole(RoleSlug::SystemAdmin))->post(route('admin.journals.store'), [
        'name'          => 'Jurnal Kebijakan Baru',
        'contact_email' => 'redaksi@example.test',
        'status'        => Journal::STATUS_PENDING,
    ])->assertSessionHasNoErrors();

    expect(Journal::where('name', 'Jurnal Kebijakan Baru')->sole())
        ->access_policy->toBe('open_access')
        ->review_type->toBe('double_blind');
});
