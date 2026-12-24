<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Enums\MemberRole;
use App\Models\Band;
use App\Models\BandMember;
use App\Models\Invitation;
use App\Models\Management;
use App\Models\ManagementMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UturnModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_personnel_can_belong_to_two_bands_with_one_account(): void
    {
        $management = Management::factory()->create();
        $bandA = Band::factory()->create(['management_id' => $management->id]);
        $bandB = Band::factory()->create(['management_id' => $management->id]);
        $member = ManagementMember::factory()->create([
            'management_id' => $management->id,
            'role' => MemberRole::Personnel,
        ]);

        BandMember::factory()->create([
            'band_id' => $bandA->id,
            'management_member_id' => $member->id,
            'position' => 'Gitaris',
        ]);
        BandMember::factory()->create([
            'band_id' => $bandB->id,
            'management_member_id' => $member->id,
            'position' => 'Gitaris',
        ]);

        $this->assertCount(2, $member->bandMembers);
        $this->assertTrue($member->isActive());
        $this->assertFalse($member->isManager());
    }

    public function test_bands_are_scoped_to_their_management(): void
    {
        $managementA = Management::factory()->create();
        $managementB = Management::factory()->create();
        Band::factory()->create(['management_id' => $managementA->id]);
        Band::factory()->create(['management_id' => $managementB->id]);

        $this->assertCount(1, Band::forManagement($managementA)->get());
        $this->assertSame(
            $managementA->id,
            Band::forManagement($managementA)->first()->management_id,
        );
    }

    public function test_invitation_token_is_stored_hashed_and_usable_until_expiry(): void
    {
        $token = Invitation::generateToken();
        $invitation = Invitation::factory()->create([
            'token_hash' => Invitation::hashToken($token),
        ]);

        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertTrue($invitation->isUsable());

        $invitation->update(['status' => InvitationStatus::Revoked]);
        $this->assertFalse($invitation->fresh()->isUsable());

        $expired = Invitation::factory()->expired()->create();
        $this->assertFalse($expired->isUsable());
    }

    public function test_user_active_account_requires_verification_and_no_deactivation(): void
    {
        $user = User::factory()->create();
        $this->assertTrue($user->isActiveAccount());

        $user->forceFill(['deactivated_at' => now()])->save();
        $this->assertFalse($user->fresh()->isActiveAccount());

        $unverified = User::factory()->unverified()->create();
        $this->assertFalse($unverified->isActiveAccount());
    }
}
