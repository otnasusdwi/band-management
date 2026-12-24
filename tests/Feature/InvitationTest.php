<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Band;
use App\Models\Invitation;
use App\Models\Management;
use App\Models\ManagementMember;
use App\Models\User;
use App\Notifications\ApprovalDecisionNotification;
use App\Notifications\InvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private Management $management;

    private User $manager;

    private Band $bandA;

    private Band $bandB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->management = Management::factory()->create();
        $this->manager = User::factory()->create();
        ManagementMember::factory()->manager()->create([
            'management_id' => $this->management->id,
            'user_id' => $this->manager->id,
        ]);
        $this->bandA = Band::factory()->create(['management_id' => $this->management->id, 'name' => 'Band A']);
        $this->bandB = Band::factory()->create(['management_id' => $this->management->id, 'name' => 'Band B']);
    }

    private function actingAsManager(): static
    {
        return $this->actingAs($this->manager)
            ->withSession(['management_id' => $this->management->id]);
    }

    private function inviteGuitarist(): string
    {
        $token = null;
        Notification::fake();
        $this->actingAsManager()->post('/invitations', [
            'email' => 'gitaris@contoh.id',
            'role' => 'personnel',
            'bands' => [$this->bandA->id, $this->bandB->id],
            'positions' => [$this->bandA->id => 'Gitaris', $this->bandB->id => 'Gitaris'],
        ])->assertSessionHasNoErrors();

        Notification::assertSentOnDemand(InvitationNotification::class,
            function ($notification) use (&$token) {
                $token = $notification->token;

                return true;
            });

        return $token;
    }

    public function test_manager_can_add_band_and_invite_personnel_to_two_bands(): void
    {
        Notification::fake();
        $this->actingAsManager()->post('/bands', ['name' => 'Band C'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bands', ['name' => 'Band C', 'management_id' => $this->management->id]);

        $token = $this->inviteGuitarist();

        $invitation = Invitation::firstOrFail();
        $this->assertSame(InvitationStatus::Pending, $invitation->status);
        $this->assertCount(2, $invitation->invitationBands);
        $this->assertTrue($invitation->expires_at->between(now()->addHours(47), now()->addHours(49)));

        auth()->logout();
        $this->get('/invitations/'.$token)
            ->assertOk()
            ->assertSee($this->management->name)
            ->assertSee('gitaris@contoh.id')
            ->assertSee('Band A (Gitaris)');
    }

    public function test_accept_then_approve_copies_band_assignments_and_allows_login(): void
    {
        $token = $this->inviteGuitarist();
        auth()->logout();

        $this->post('/invitations/'.$token, [
            'name' => 'Gitaris Hebat',
            'password' => 'kata-sandi-yang-panjang',
            'password_confirmation' => 'kata-sandi-yang-panjang',
        ])->assertRedirect(route('invitations.pending'));

        $user = User::where('email', 'gitaris@contoh.id')->firstOrFail();
        $member = $user->managementMembers()->firstOrFail();
        $this->assertSame(MemberStatus::PendingApproval, $member->status);
        $this->assertNotNull($user->email_verified_at);

        // Belum disetujui: tidak bisa masuk.
        $this->post('/login', ['email' => 'gitaris@contoh.id', 'password' => 'kata-sandi-yang-panjang'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        Notification::fake();
        $this->actingAsManager()
            ->post("/join-requests/{$member->id}/approve")
            ->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ApprovalDecisionNotification::class);

        $this->assertSame(MemberStatus::Active, $member->fresh()->status);
        $this->assertCount(2, $member->bandMembers()->get());

        auth()->logout();
        $this->post('/login', ['email' => 'gitaris@contoh.id', 'password' => 'kata-sandi-yang-panjang'])
            ->assertRedirect(route('my-schedule'));
    }

    public function test_rejected_applicant_cannot_login(): void
    {
        $token = $this->inviteGuitarist();
        auth()->logout();
        $this->post('/invitations/'.$token, [
            'name' => 'Gitaris Hebat',
            'password' => 'kata-sandi-yang-panjang',
            'password_confirmation' => 'kata-sandi-yang-panjang',
        ]);
        $member = ManagementMember::where('role', MemberRole::Personnel)->firstOrFail();

        Notification::fake();
        $this->actingAsManager()->post("/join-requests/{$member->id}/reject");
        $this->assertSame(MemberStatus::Rejected, $member->fresh()->status);

        auth()->logout();
        $this->post('/login', ['email' => 'gitaris@contoh.id', 'password' => 'kata-sandi-yang-panjang'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_resend_invalidates_old_token_and_expired_token_is_rejected(): void
    {
        $oldToken = $this->inviteGuitarist();
        $invitation = Invitation::firstOrFail();

        $newToken = null;
        Notification::fake();
        $this->actingAsManager()->post("/invitations/{$invitation->id}/resend");
        Notification::assertSentOnDemand(InvitationNotification::class,
            function ($notification) use (&$newToken) {
                $newToken = $notification->token;

                return true;
            });

        auth()->logout();
        $this->get('/invitations/'.$oldToken)->assertSee('Undangan tidak berlaku');
        $this->get('/invitations/'.$newToken)->assertOk()->assertSee('Bergabung ke');

        Invitation::where('status', InvitationStatus::Pending)
            ->update(['expires_at' => now()->subHour()]);
        $this->get('/invitations/'.$newToken)->assertSee('Undangan tidak berlaku');
    }

    public function test_manager_of_other_management_cannot_approve_or_see_members(): void
    {
        $token = $this->inviteGuitarist();
        auth()->logout();
        $this->post('/invitations/'.$token, [
            'name' => 'Gitaris Hebat',
            'password' => 'kata-sandi-yang-panjang',
            'password_confirmation' => 'kata-sandi-yang-panjang',
        ]);
        $member = ManagementMember::where('role', MemberRole::Personnel)->firstOrFail();

        $otherManagement = Management::factory()->create();
        $otherManager = User::factory()->create();
        ManagementMember::factory()->manager()->create([
            'management_id' => $otherManagement->id,
            'user_id' => $otherManager->id,
        ]);

        $this->actingAs($otherManager)
            ->withSession(['management_id' => $otherManagement->id])
            ->post("/join-requests/{$member->id}/approve")
            ->assertNotFound();
        $this->assertSame(MemberStatus::PendingApproval, $member->fresh()->status);

        $this->actingAs($otherManager)
            ->withSession(['management_id' => $otherManagement->id])
            ->get('/members')
            ->assertOk()
            ->assertDontSee('gitaris@contoh.id');
    }

    public function test_personnel_cannot_access_member_management(): void
    {
        $personnel = User::factory()->create();
        ManagementMember::factory()->create([
            'management_id' => $this->management->id,
            'user_id' => $personnel->id,
            'role' => MemberRole::Personnel,
        ]);

        $this->actingAs($personnel)
            ->withSession(['management_id' => $this->management->id])
            ->get('/members')
            ->assertForbidden();
    }

    public function test_invite_requires_band_and_position_for_personnel(): void
    {
        Notification::fake();
        $this->actingAsManager()->post('/invitations', [
            'email' => 'baru@contoh.id',
            'role' => 'personnel',
        ])->assertSessionHasErrors('bands');

        $this->actingAsManager()->post('/invitations', [
            'email' => 'baru@contoh.id',
            'role' => 'personnel',
            'bands' => [$this->bandA->id],
            'positions' => [$this->bandA->id => ''],
        ])->assertSessionHasErrors('bands');

        // Finance tidak perlu band.
        $this->actingAsManager()->post('/invitations', [
            'email' => 'finance@contoh.id',
            'role' => 'finance',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invitations', ['email' => 'finance@contoh.id', 'role' => 'finance']);
    }
}
