<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'journal_id'   => Journal::factory(),
            'title'        => 'Pengumuman '.fake()->unique()->words(3, true),
            'content'      => '<p>'.fake()->sentence().'</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
            'expires_at'   => null,
            'is_pinned'    => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(['is_published' => false, 'published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(['published_at' => now()->addWeek()]);
    }

    public function expired(): static
    {
        return $this->state(['published_at' => now()->subWeek(), 'expires_at' => now()->subDay()]);
    }

    public function pinned(): static
    {
        return $this->state(['is_pinned' => true]);
    }
}
