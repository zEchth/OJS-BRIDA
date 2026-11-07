<?php

namespace Database\Factories;

use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'review_round_id' => ReviewRound::factory(),
            'reviewer_id'     => User::factory(),
            'invited_by'      => User::factory(),
            'status'          => Review::STATUS_INVITED,
            'invited_at'      => now(),
            'response_due_at' => now()->addDays(7),
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => [
            'status'       => Review::STATUS_ACCEPTED,
            'responded_at' => now(),
            'deadline'     => now()->addDays(21),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn () => [
            'status'         => Review::STATUS_DECLINED,
            'responded_at'   => now(),
            'decline_reason' => 'Sedang tidak dapat menelaah naskah ini.',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => Review::STATUS_CANCELLED]);
    }

    public function completed(): static
    {
        return $this->accepted()->state(fn () => [
            'status'             => Review::STATUS_COMPLETED,
            'recommendation'     => 'minor_revision',
            'comments_to_author' => 'Naskah layak dengan perbaikan minor pada bagian metode.',
            'comments_to_editor' => 'Catatan rahasia untuk editor.',
            'submitted_at'       => now(),
        ]);
    }
}
