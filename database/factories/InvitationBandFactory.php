<?php

namespace Database\Factories;

use App\Models\Band;
use App\Models\Invitation;
use App\Models\InvitationBand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationBand>
 */
class InvitationBandFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'band_id' => Band::factory(),
            'position' => fake()->randomElement(['Vokalis', 'Gitaris', 'Bassis', 'Drummer', 'Keyboardis']),
        ];
    }
}
