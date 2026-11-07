<?php

namespace Database\Factories;

use App\Models\Review;
use App\Models\ReviewRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewRevision>
 */
class ReviewRevisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'review_id'          => Review::factory()->completed(),
            'version_number'     => 1,
            'recommendation'     => 'minor_revision',
            'comments_to_author' => 'Naskah layak dengan perbaikan minor pada bagian metode.',
            'comments_to_editor' => 'Catatan rahasia untuk editor.',
            'files'              => [],
        ];
    }
}
