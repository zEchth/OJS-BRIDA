<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\JournalAccreditation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalAccreditation>
 */
class JournalAccreditationFactory extends Factory
{
    protected $model = JournalAccreditation::class;

    public function definition(): array
    {
        return [
            'journal_id'  => Journal::factory(),
            'rank'        => fake()->numberBetween(1, 6),
            'sk_number'   => 'SK-'.fake()->numerify('####').'/E5/DT.05.00/2025',
            'valid_from'  => today()->subYear(),
            'valid_until' => today()->addYears(4),
            'sinta_url'   => 'https://sinta.kemdiktisaintek.go.id/journals/profile/'.fake()->numerify('####'),
        ];
    }

    public function rank(int $rank): static
    {
        return $this->state(['rank' => $rank]);
    }

    public function expired(): static
    {
        return $this->state(['valid_from' => today()->subYears(6), 'valid_until' => today()->subDay()]);
    }

    public function expiringIn(int $days): static
    {
        return $this->state(['valid_until' => today()->addDays($days)]);
    }
}
