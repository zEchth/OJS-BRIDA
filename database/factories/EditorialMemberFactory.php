<?php

namespace Database\Factories;

use App\Models\EditorialMember;
use App\Models\EditorialRole;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditorialMember>
 */
class EditorialMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'journal_id'        => Journal::factory(),
            'editorial_role_id' => fn (array $attributes) => EditorialRole::factory()->create(['journal_id' => $attributes['journal_id']])->id,
            'name'              => fake()->name(),
            'affiliation'       => fake()->company(),
            'orcid'             => null,
            'email'             => fake()->safeEmail(),
            'show_email'        => false,
            'sort_order'        => 1,
        ];
    }
}
