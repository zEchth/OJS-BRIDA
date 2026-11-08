<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\JournalTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalTemplate>
 */
class JournalTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_id'   => Journal::factory(),
            'label'        => 'Template '.fake()->words(2, true),
            'language'     => 'id',
            'file_name'    => 'template.docx',
            'disk'         => JournalTemplate::DISK,
            'storage_path' => 'journals/0/templates/'.fake()->uuid().'.docx',
            'mime_type'    => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size'    => 1024,
            'is_active'    => true,
        ];
    }

    public function link(string $url = 'https://docs.google.com/document/d/contoh/edit'): static
    {
        return $this->state(['url' => $url, 'file_name' => null, 'storage_path' => null, 'mime_type' => null, 'file_size' => null]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
