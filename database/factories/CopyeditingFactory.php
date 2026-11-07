<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Penugasan baru (status assigned) pada naskah in_copyediting. Gunakan state untuk tahap lain.
 *
 * @extends Factory<Copyediting>
 */
class CopyeditingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory()->withStatus(SubmissionStatus::InCopyediting),
            'copyeditor_id' => User::factory(),
            'assigned_by'   => User::factory(),
            'status'        => Copyediting::STATUS_ASSIGNED,
            'due_date'      => now()->addDays(7),
            'notes'         => fake()->sentence(),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['status' => Copyediting::STATUS_IN_PROGRESS]);
    }

    /** Hasil sunting sudah dikirim ke author, belum dijawab. */
    public function sentToAuthor(): static
    {
        return $this->state([
            'status'            => Copyediting::STATUS_IN_PROGRESS,
            'copyeditor_notes'  => 'Perubahan utama pada tata bahasa abstrak.',
            'sent_to_author_at' => now(),
        ]);
    }

    public function approvedByAuthor(): static
    {
        return $this->sentToAuthor()->state([
            'author_response'     => Copyediting::RESPONSE_APPROVED,
            'author_responded_at' => now(),
        ]);
    }

    public function changesRequested(): static
    {
        return $this->sentToAuthor()->state([
            'author_response'       => Copyediting::RESPONSE_CHANGES_REQUESTED,
            'author_response_notes' => 'Mohon periksa kembali istilah teknis di bagian metode.',
            'author_responded_at'   => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->approvedByAuthor()->state([
            'status'       => Copyediting::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
    }
}
