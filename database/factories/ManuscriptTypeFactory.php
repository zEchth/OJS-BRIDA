<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\ManuscriptType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ManuscriptType>
 */
class ManuscriptTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'journal_id'  => Journal::factory(),
            'name'        => 'Jenis '.fake()->unique()->word(),
            'description' => null,
            'is_active'   => true,
        ];
    }
}
