<?php

namespace Database\Factories;

use App\Models\SiteContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteContact>
 */
class SiteContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'address'       => fake()->address(),
            'email'         => fake()->safeEmail(),
            'phone'         => null,
            'service_hours' => null,
        ];
    }
}
