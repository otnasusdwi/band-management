<?php

namespace Database\Factories;

use App\Enums\ManagementStatus;
use App\Models\Management;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Management>
 */
class ManagementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'status' => ManagementStatus::Active,
        ];
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ManagementStatus::PendingVerification,
        ]);
    }
}
