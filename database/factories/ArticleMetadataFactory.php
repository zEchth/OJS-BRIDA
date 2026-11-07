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
            'doi_status'    => ArticleMetadata::DOI_NONE,
        ];
    }

    public function withDoi(string $doi = '10.12345/jti.2026.0001', string $status = ArticleMetadata::DOI_NONE): static
    {
        return $this->state(['doi' => $doi, 'doi_status' => $status]);
    }

    public function registered(string $doi = '10.12345/jti.2026.0001'): static
    {
        return $this->withDoi($doi, ArticleMetadata::DOI_REGISTERED)->state(['doi_deposited_at' => now()]);
    }

    public function failed(string $doi = '10.12345/jti.2026.0001'): static
    {
        return $this->withDoi($doi, ArticleMetadata::DOI_FAILED)->state(['doi_last_error' => 'Crossref menolak deposit (401).']);
    }
}
