<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\PublicationFlowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicationFlowStep>
 */
class PublicationFlowStepFactory extends Factory
{
    public function definition(): array
    {
        return [
            'journal_id'  => Journal::factory(),
            'title'       => ucfirst(fake()->unique()->word()),
            'description' => fake()->sentence(),
            'icon'        => 'file-text',
            'color'       => 'gold',
            'sort_order'  => 1,
        ];
    }
}
