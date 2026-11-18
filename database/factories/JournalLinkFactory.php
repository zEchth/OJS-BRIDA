<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\JournalLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalLink>
 */
class JournalLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'group'      => JournalLink::GROUP_INDEXING,
            'name'       => fake()->company(),
            'url'        => 'https://'.fake()->domainName(),
            'image_path' => null,
            'is_active'  => true,
            'sort_order' => 1,
        ];
    }

    public function tools(): static
    {
        return $this->state(['group' => JournalLink::GROUP_TOOLS]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
