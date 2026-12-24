<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Management;
use App\Models\ManagementMember;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordAndDeactivationTest extends TestCase
{
    use RefreshDatabase;

    private Management $management;

    private User $manager;

    private User $personnel;

    private ManagementMember $personnelMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->management = Management::factory()->create();
        $this->manager = User::factory()->create(['password' => Hash::make('kata-sandi-manajer-panjang')]);
        ManagementMember::factory()->manager()->create([
            'management_id' => $this->management->id,
            'user_id' => $this->manager->id,
        ]);

        $this->personnel = User::factory()->create([
            'email' => 'personel@contoh.id',
            'password' => Hash::make('kata-sandi-lama-panjang'),
        ]);
        $this->personnelMember = ManagementMember::factory()->create([
            'management_id' => $this->management->id,
            'user_id' => $this->personnel->id,
            'role' => MemberRole::Personnel,
        ]);
    }

    public function test_forgot_password_response_is_generic_and_only_active_accounts_get_link(): void
    {
        Notification::fake();

        foreach (['personel@contoh.id', 'tidakada@contoh.id'] as $email) {
            $this->post('/forgot-password', ['email' => $email])
                ->assertSessionHas('status',
                    'Jika email tersebut terdaftar sebagai akun aktif, tautan atur ulang kata sandi sudah kami kirim.');
        }

        Notification::assertSentToTimes($this->personnel, ResetPasswordNotification::class, 1);
    }

    public function test_reset_password_with_valid_token_then_login_with_new_password(): void
    {
        $token = null;
        Notification::fake();
        $this->post('/forgot-password', ['email' => 'personel@contoh.id']);
        Notification::assertSentTo($this->personnel, ResetPasswordNotification::class,
            function ($notification) use (&$token) {
                $token = $notification->token;

                return true;
            });

        DB::table('sessions')->insert([
            'id' => 'sesi-lama',
            'user_id' => $this->personnel->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->get('/reset-password/'.$token.'?email=personel@contoh.id')->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'personel@contoh.id',
            'password' => 'kata-sandi-baru-panjang',
            'password_confirmation' => 'kata-sandi-baru-panjang',
        ])->assertRedirect(route('login'));

        // Token sekali pakai dan sesi lama dicabut.
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'personel@contoh.id']);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);

        $this->post('/login', ['email' => 'personel@contoh.id', 'password' => 'kata-sandi-lama-panjang'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'personel@contoh.id', 'password' => 'kata-sandi-baru-panjang'])
            ->assertRedirect(route('my-schedule'));
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => 'personel@contoh.id']);
        DB::table('password_reset_tokens')->update(['created_at' => now()->subMinutes(61)]);

        $token = null;
        Notification::assertSentTo($this->personnel, ResetPasswordNotification::class,
            function ($notification) use (&$token) {
                $token = $notification->token;

                return true;
            });

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'personel@contoh.id',
            'password' => 'kata-sandi-baru-panjang',
            'password_confirmation' => 'kata-sandi-baru-panjang',
        ])->assertSessionHasErrors('email');
    }

    public function test_manager_can_deactivate_member_revoking_sessions_and_login(): void
    {
        DB::table('sessions')->insert([
            'id' => 'sesi-personel',
            'user_id' => $this->personnel->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->actingAs($this->manager)
            ->withSession(['management_id' => $this->management->id])
            ->post("/members/{$this->personnelMember->id}/deactivate")
            ->assertSessionHasNoErrors();

        $this->assertSame(MemberStatus::Deactivated, $this->personnelMember->fresh()->status);
        $this->assertNotNull($this->personnel->fresh()->deactivated_at);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-personel']);

        auth()->logout();
        $this->post('/login', ['email' => 'personel@contoh.id', 'password' => 'kata-sandi-lama-panjang'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Aktifkan kembali.
        $this->actingAs($this->manager)
            ->withSession(['management_id' => $this->management->id])
            ->post("/members/{$this->personnelMember->id}/activate")
            ->assertSessionHasNoErrors();
        $this->assertSame(MemberStatus::Active, $this->personnelMember->fresh()->status);
        $this->assertNull($this->personnel->fresh()->deactivated_at);

        auth()->logout();
        $this->post('/login', ['email' => 'personel@contoh.id', 'password' => 'kata-sandi-lama-panjang'])
            ->assertRedirect(route('my-schedule'));
    }

    public function test_manager_cannot_deactivate_self_or_member_of_other_management(): void
    {
        $ownMember = $this->manager->managementMembers()->firstOrFail();
        $this->actingAs($this->manager)
            ->withSession(['management_id' => $this->management->id])
            ->post("/members/{$ownMember->id}/deactivate")
            ->assertSessionHasErrors('member');

        $otherManagement = Management::factory()->create();
        $otherUser = User::factory()->create();
        $otherMember = ManagementMember::factory()->create([
            'management_id' => $otherManagement->id,
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($this->manager)
            ->withSession(['management_id' => $this->management->id])
            ->post("/members/{$otherMember->id}/deactivate")
            ->assertNotFound();
        $this->assertSame(MemberStatus::Active, $otherMember->fresh()->status);
    }
}
