<?php

use App\Enums\RoleSlug;
use App\Models\Journal;

it('menggabungkan peran Author di beberapa jurnal menjadi satu pilihan di pemilih peran', function () {
    $user = userWithRole(RoleSlug::Author, Journal::factory()->create());
    grantRole($user, RoleSlug::Author, Journal::factory()->create());
    grantRole($user, RoleSlug::Reviewer, Journal::factory()->create());

    $response = $this->actingAs($user)->get(route('submissions.index'));

    $options = $response->viewData('myAssignments');

    expect($options->pluck('role.slug')->all())->toEqualCanonicalizing(['author', 'reviewer']);
    $response->assertSee('Semua jurnal');
});

it('tidak menampilkan pemilih peran bila pengguna hanya Author di beberapa jurnal', function () {
    $user = userWithRole(RoleSlug::Author, Journal::factory()->create());
    grantRole($user, RoleSlug::Author, Journal::factory()->create());

    $response = $this->actingAs($user)->get(route('submissions.index'));

    expect($response->viewData('myAssignments'))->toHaveCount(1);
    $response->assertDontSee('Ganti peran');
});

it('tetap menampilkan satu pilihan per jurnal untuk peran yang terikat jurnal', function () {
    $first  = Journal::factory()->create();
    $second = Journal::factory()->create();
    $user   = userWithRole(RoleSlug::Reviewer, $first);
    grantRole($user, RoleSlug::Reviewer, $second);

    $response = $this->actingAs($user)->get(route('journal.review.invitations', $first));

    expect($response->viewData('myAssignments'))->toHaveCount(2);
    $response->assertSee('Ganti peran');
});
