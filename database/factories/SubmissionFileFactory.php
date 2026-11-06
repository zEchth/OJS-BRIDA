<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Hanya baris database; berkas di disk harus dibuat sendiri oleh tes yang membutuhkannya.
 *
 * @extends Factory<SubmissionFile>
 */
class SubmissionFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id'       => Submission::factory(),
            'uploaded_by'         => User::factory(),
            'file_stage'          => 'submission',
            'file_type'           => SubmissionFile::TYPE_MANUSCRIPT,
            'version_number'      => 1,
            'visible_to_reviewer' => true,
            'file_name'           => 'naskah.docx',
            'disk'                => SubmissionFile::DISK,
            'storage_path'        => 'journals/0/submissions/0/'.fake()->uuid().'.docx',
            'mime_type'           => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size'           => 2048,
        ];
    }

    public function supplementary(): static
    {
        return $this->state([
            'file_type'           => SubmissionFile::TYPE_SUPPLEMENTARY,
            'visible_to_reviewer' => false,
        ]);
    }
}
