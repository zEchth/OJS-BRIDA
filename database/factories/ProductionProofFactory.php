<?php

namespace Database\Factories;

use App\Models\ProductionProof;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionProof>
 */
class ProductionProofFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'sent_by'       => User::factory(),
            'sent_at'       => now()->subDay(),
        ];
    }

    public function approved(): static
    {
        return $this->state(['response' => ProductionProof::RESPONSE_APPROVED, 'responded_at' => now()]);
    }

    public function changesRequested(?string $notes = 'Perbaiki nama penulis.'): static
    {
        return $this->state(['response' => ProductionProof::RESPONSE_CHANGES_REQUESTED, 'response_notes' => $notes, 'responded_at' => now()]);
    }

    public function revised(): static
    {
        return $this->changesRequested()->state(['revised_at' => now()]);
    }
}
