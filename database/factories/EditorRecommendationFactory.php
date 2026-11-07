<?php

namespace Database\Factories;

use App\Models\EditorRecommendation;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditorRecommendation>
 */
class EditorRecommendationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id'     => Submission::factory(),
            'review_round_id'   => fn (array $attributes) => ReviewRound::factory()->create(['submission_id' => $attributes['submission_id']])->id,
            'section_editor_id' => User::factory(),
            'recommendation'    => 'minor_revision',
            'comments_to_eic'   => fake()->sentence(),
        ];
    }
}
