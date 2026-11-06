<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'journal_id'  => Journal::factory(),
            'name'        => 'Seksi '.fake()->unique()->word(),
            'description' => null,
            'is_active'   => true,
        ];
    }
}
