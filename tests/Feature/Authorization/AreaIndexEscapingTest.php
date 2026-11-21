<?php

use App\Enums\RoleSlug;
use App\Models\Journal;

/*
| Nama jurnal diisi Admin Jurnal; halaman indeks area editorial dan reviewer harus menampilkannya
| sebagai teks, bukan HTML, agar Admin Jurnal tidak bisa menjalankan skrip di sesi EIC atau Reviewer.
*/

it('meng-escape nama jurnal di halaman indeks area', function (RoleSlug $role, string $route) {
    $journal = Journal::factory()->create(['name' => 'Jurnal <img src=x onerror=alert(1)>']);

    $this->actingAs(userWithRole($role, $journal))
        ->get(route($route, $journal))
        ->assertOk()
        ->assertSee('&lt;img', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
})->with([
    'area editorial' => [RoleSlug::Eic, 'journal.editorial.index'],
    'area reviewer'  => [RoleSlug::Reviewer, 'journal.review.index'],
]);
