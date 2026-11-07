<?php

namespace Database\Factories;

use App\Models\EditorialDecision;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditorialDecision>
 */
class EditorialDecisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id'  => Submission::factory(),
            'editor_id'      => User::factory(),
            'decision_stage' => EditorialDecision::STAGE_SCREENING,
            'decision'       => EditorialDecision::SEND_TO_REVIEW,
        ];
    }
}
