<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use Illuminate\Support\Facades\Schema;

it('tidak lagi menyimpan dan menampilkan situs web jurnal', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $journal);

    expect(Schema::hasColumn('journals', 'website'))->toBeFalse();

    $this->actingAs($admin)->get(route('journal.manage.settings.edit', $journal))
        ->assertOk()
        ->assertSee('Email kontak')
        ->assertDontSee('Situs web')
        ->assertDontSee('name="website"', false);
});

it('tidak menampilkan situs web di halaman jurnal Admin Sistem', function () {
    $journal = Journal::factory()->create();
    $admin   = userWithRole(RoleSlug::SystemAdmin);

    foreach (['admin.journals.show', 'admin.journals.create'] as $name) {
        $this->actingAs($admin)->get(route($name, $journal))
            ->assertOk()
            ->assertDontSee('Situs web')
            ->assertDontSee('name="website"', false);
    }
});
