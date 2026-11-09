<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\JournalAccreditation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Journal>
 */
class JournalFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Jurnal '.fake()->unique()->words(3, true);

        return [
            'name'                       => Str::title($name),
            'abbreviation'               => Str::upper(Str::substr(Str::slug($name, ''), 0, 6)),
            'slug'                       => Str::slug($name),
            'contact_email'              => fake()->safeEmail(),
            'allow_author_self_register' => true,
            'accepting_submissions'      => true,
            'status'                     => Journal::STATUS_ACTIVE,
            'is_featured'                => false,
        ];
    }

    /** Terakreditasi SINTA pada peringkat ini, berlaku sampai beberapa tahun ke depan. */
    public function accredited(int $rank = 3): static
    {
        return $this->has(JournalAccreditation::factory()->rank($rank), 'accreditations');
    }

    /** Prefix DOI dan kredensial Crossref terisi (mode uji). */
    public function withCrossref(string $mode = 'test'): static
    {
        return $this->state([
            'doi_prefix'        => '10.12345',
            'crossref_username' => 'depositor',
            'crossref_password' => 'rahasia-crossref',
            'crossref_mode'     => $mode,
        ]);
    }

    public function pending(): static
    {
        return $this->state(['status' => Journal::STATUS_PENDING]);
    }

    public function archived(): static
    {
        return $this->state(['status' => Journal::STATUS_ARCHIVED]);
    }

    /** Pendaftaran Author butuh persetujuan Admin Jurnal. */
    public function closedAuthorRegistration(): static
    {
        return $this->state(['allow_author_self_register' => false]);
    }
}
