<?php

namespace Database\Factories;

use App\Models\EditorialDecision;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubmissionRevision>
 */
class SubmissionRevisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id'         => Submission::factory(),
            'editorial_decision_id' => fn (array $attributes) => EditorialDecision::factory()->create([
                'submission_id'  => $attributes['submission_id'],
                'decision_stage' => EditorialDecision::STAGE_REVIEW,
                'decision'       => EditorialDecision::MINOR_REVISION,
            ])->id,
            'revision_number' => 1,
            'status'          => SubmissionRevision::STATUS_AWAITING_AUTHOR,
            'due_date'        => now()->addDays(14),
        ];
    }

    public function submitted(): static
    {
        return $this->state([
            'status'          => SubmissionRevision::STATUS_SUBMITTED,
            'author_response' => 'Semua masukan reviewer telah ditindaklanjuti.',
            'submitted_at'    => now(),
        ]);
    }
}
