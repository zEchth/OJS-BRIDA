<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Edisi draft dengan volume dan nomor berurutan unik. Gunakan state untuk status lain.
 *
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'volume'     => (string) fake()->unique()->numberBetween(1, 5000),
            'number'     => (string) fake()->numberBetween(1, 4),
            'year'       => 2026,
            'title'      => null,
            'status'     => Issue::STATUS_DRAFT,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => Issue::STATUS_DRAFT]);
    }

    public function scheduled(?\DateTimeInterface $at = null): static
    {
        return $this->state(['status' => Issue::STATUS_SCHEDULED, 'published_at' => $at ?? now()->addWeek()]);
    }

    public function published(): static
    {
        return $this->state(['status' => Issue::STATUS_PUBLISHED, 'published_at' => now()]);
    }

    public function archived(): static
    {
        return $this->state(['status' => Issue::STATUS_ARCHIVED]);
    }
}
