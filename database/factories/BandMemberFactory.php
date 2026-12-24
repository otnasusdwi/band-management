<?php

namespace Database\Factories;

use App\Models\Band;
use App\Models\BandMember;
use App\Models\ManagementMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BandMember>
 */
class BandMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'band_id' => Band::factory(),
            'management_member_id' => ManagementMember::factory(),
            'position' => fake()->randomElement(['Vokalis', 'Gitaris', 'Bassis', 'Drummer', 'Keyboardis']),
        ];
    }
}
