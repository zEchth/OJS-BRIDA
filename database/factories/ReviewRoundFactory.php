<?php

namespace Database\Factories;

use App\Models\ReviewRound;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewRound>
 */
class ReviewRoundFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'round_number'  => 1,
            'status'        => ReviewRound::STATUS_OPEN,
        ];
    }

    public function closed(): static
    {
        return $this->state(['status' => ReviewRound::STATUS_CLOSED, 'closed_at' => now()]);
    }
}
