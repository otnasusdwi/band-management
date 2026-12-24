<?php

namespace Database\Factories;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Management;
use App\Models\ManagementMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ManagementMember>
 */
class ManagementMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'management_id' => Management::factory(),
            'user_id' => User::factory(),
            'role' => MemberRole::Personnel,
            'status' => MemberStatus::Active,
        ];
    }

    public function manager(): static
    {
        return $this->state(fn (array $attributes) => ['role' => MemberRole::Manager]);
    }

    public function finance(): static
    {
        return $this->state(fn (array $attributes) => ['role' => MemberRole::Finance]);
    }

    public function pendingApproval(): static
    {
        return $this->state(fn (array $attributes) => ['status' => MemberStatus::PendingApproval]);
    }
}
