<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IssueArticle>
 */
class IssueArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'issue_id'      => Issue::factory(),
            'submission_id' => fn (array $attributes) => Submission::factory()->create([
                'journal_id' => Issue::find($attributes['issue_id'])->journal_id,
            ])->id,
            'sequence'   => 1,
            'page_start' => '1',
            'page_end'   => '10',
        ];
    }
}
