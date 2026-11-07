<?php

namespace Database\Factories;

use App\Models\ProductionFile;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Hanya baris database; berkas di disk harus dibuat sendiri oleh tes yang membutuhkannya.
 *
 * @extends Factory<ProductionFile>
 */
class ProductionFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'uploaded_by'   => User::factory(),
            'file_type'     => ProductionFile::TYPE_PDF,
            'label'         => 'PDF',
            'file_name'     => 'artikel.pdf',
            'disk'          => 's3',
            'storage_path'  => 'journals/1/production/'.fake()->uuid().'.pdf',
            'file_size'     => 120000,
            'is_public'     => false,
        ];
    }

    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }
}
