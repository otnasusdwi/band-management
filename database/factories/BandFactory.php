<?php

namespace Database\Factories;

use App\Models\Band;
use App\Models\Management;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Band>
 */
class BandFactory extends Factory
{
    public function definition(): array
    {
        return [
            'management_id' => Management::factory(),
            'name' => fake()->words(2, true),
        ];
    }
}
