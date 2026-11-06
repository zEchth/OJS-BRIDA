<?php

namespace Database\Factories;

use App\Enums\DeadlineStage;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Naskah dalam status draft. Seksi dan jenis naskah dibuat di jurnal yang sama dengan naskah
 * (FK komposit menolak jurnal berbeda). Gunakan state untuk status lain.
 *
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_id'         => Journal::factory(),
            'section_id'         => fn (array $attributes) => Section::factory()->create(['journal_id' => $attributes['journal_id']])->id,
            'manuscript_type_id' => fn (array $attributes) => ManuscriptType::factory()->create(['journal_id' => $attributes['journal_id']])->id,
            'author_id'          => User::factory(),
            'title'              => rtrim(fake()->sentence(6), '.'),
            'status'             => SubmissionStatus::Draft,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => SubmissionStatus::Draft]);
    }

    /** Draft baru yang belum diisi metadata (judul kosong, seperti hasil langkah 0 wizard). */
    public function untitled(): static
    {
        return $this->state(['title' => '']);
    }

    /** Naskah terkirim: status Submitted, tahap Screening berjalan. */
    public function submitted(): static
    {
        return $this->state(fn () => [
            'status'                 => SubmissionStatus::Submitted,
            'current_stage'          => DeadlineStage::Screening->value,
            'stage_entered_at'       => now(),
            'due_at'                 => now()->addDays(DeadlineStage::Screening->defaultDays()),
            'abstract'               => fake()->paragraph(),
            'keywords'               => ['riset', 'teknologi', 'daerah'],
            'requirements_agreed_at' => now(),
            'requirements_snapshot'  => [],
            'submitted_at'           => now(),
        ]);
    }

    public function withStatus(SubmissionStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
