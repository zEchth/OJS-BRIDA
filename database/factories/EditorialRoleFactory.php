<?php

namespace Database\Factories;

use App\Models\EditorialRole;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditorialRole>
 */
class EditorialRoleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'name'       => 'Peran '.fake()->unique()->word(),
            'sort_order' => 1,
        ];
    }
}
