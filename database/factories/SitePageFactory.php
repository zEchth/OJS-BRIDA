<?php

namespace Database\Factories;

use App\Models\SitePage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SitePage>
 */
class SitePageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug'       => fake()->unique()->slug(2),
            'title'      => ucfirst(fake()->unique()->word()),
            'content'    => '<p>'.fake()->sentence().'</p>',
            'is_active'  => true,
            'sort_order' => 1,
        ];
    }
}
