<?php

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Enums\MemberRole;
use App\Models\Invitation;
use App\Models\Management;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'management_id' => Management::factory(),
            'email' => fake()->unique()->safeEmail(),
            'role' => MemberRole::Personnel,
            'token_hash' => Invitation::hashToken(Str::random(64)),
            'status' => InvitationStatus::Pending,
            'invited_by' => User::factory(),
            'expires_at' => now()->addHours(48),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subHour(),
        ]);
    }
}
