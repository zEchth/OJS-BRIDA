<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubmissionLog>
 */
class SubmissionLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'user_id'       => null,
            'action'        => 'submitted',
            'from_status'   => 'draft',
            'to_status'     => 'submitted',
            'description'   => null,
            'meta'          => null,
        ];
    }
}
