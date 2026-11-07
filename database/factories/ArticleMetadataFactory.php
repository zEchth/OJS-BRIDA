<?php

namespace Database\Factories;

use App\Models\ArticleMetadata;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleMetadata>
 */
class ArticleMetadataFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'keywords'      => 'riset, teknologi, daerah',
            'language'      => 'id',
            'license_url'   => 'https://creativecommons.org/licenses/by/4.0/',
        ];
    }

    public function withDoi(string $doi = '10.12345/jti.2026.0001'): static
    {
        return $this->state(['doi' => $doi]);
    }
}
