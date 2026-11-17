<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Support\Navigation;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

it('menampilkan tab Penugasan Editor dan Naskah Diterima di kedua halaman', function (string $route) {
    $this->actingAs($this->admin)->get(route($route, $this->journal))
        ->assertOk()
        ->assertSee(route('journal.manage.editors.index', $this->journal), false)
        ->assertSee(route('journal.manage.accepted.index', $this->journal), false)
        ->assertSee('Penugasan Editor')
        ->assertSee('Naskah Diterima');
})->with(['journal.manage.editors.index', 'journal.manage.accepted.index']);

it('menyatukan kedua halaman menjadi satu menu Naskah di sidebar Admin Jurnal yang aktif di kedua tab', function (string $route) {
    $this->actingAs($this->admin)->get(route($route, $this->journal))->assertOk();

    $assignment = $this->admin->journalRoles()->with(['role', 'journal'])->first();
    $items      = collect(Navigation::for($assignment));

    expect($items->pluck('label')->all())->toContain('Naskah')->not->toContain('Naskah Diterima')->not->toContain('Penugasan Editor')
        ->and($items->where('active', true)->pluck('label')->all())->toBe(['Naskah']);
})->with(['journal.manage.editors.index', 'journal.manage.accepted.index']);
