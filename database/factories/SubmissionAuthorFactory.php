<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionAuthor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubmissionAuthor>
 */
class SubmissionAuthorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id'    => Submission::factory(),
            'user_id'          => null,
            'author_name'      => fake()->name(),
            'email'            => fake()->unique()->safeEmail(),
            'affiliation'      => fake()->company(),
            'country'          => 'ID',
            'contributor_role' => 'author',
            'author_order'     => 1,
            'is_corresponding' => false,
        ];
    }

    public function corresponding(): static
    {
        return $this->state(['is_corresponding' => true]);
    }
}
