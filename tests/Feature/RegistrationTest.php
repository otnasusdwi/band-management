<?php

namespace Tests\Feature;

use App\Enums\ManagementStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Management;
use App\Models\User;
use App\Notifications\VerifyManagementEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'management_name' => 'Manajemen Senja',
            'name' => 'Septi Manajer',
            'email' => 'manajer@senja.id',
            'password' => 'kata-sandi-yang-panjang',
            'password_confirmation' => 'kata-sandi-yang-panjang',
        ], $overrides);
    }

    public function test_register_page_shows_invitation_hint(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Buat manajemen baru')
            ->assertSee('Sudah diundang sebagai personel atau finance?');
    }

    public function test_manager_can_register_and_receives_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload())
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'manajer@senja.id')->firstOrFail();
        $this->assertNull($user->email_verified_at);

        $management = Management::firstOrFail();
        $this->assertSame('Manajemen Senja', $management->name);
        $this->assertSame(ManagementStatus::PendingVerification, $management->status);

        $member = $user->managementMembers()->firstOrFail();
        $this->assertSame(MemberRole::Manager, $member->role);
        $this->assertSame(MemberStatus::PendingApproval, $member->status);

        Notification::assertSentTo($user, VerifyManagementEmail::class);
    }

    public function test_verification_activates_management_and_manager_then_login_works(): void
    {
        Notification::fake();
        $this->post('/register', $this->payload());
        $user = User::firstOrFail();

        // Belum terverifikasi: tidak bisa masuk.
        $this->post('/login', [
            'email' => 'manajer@senja.id',
            'password' => 'kata-sandi-yang-panjang',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertRedirect(route('login'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame(ManagementStatus::Active, Management::firstOrFail()->status);
        $this->assertSame(MemberStatus::Active, $user->managementMembers()->firstOrFail()->status);

        $this->post('/login', [
            'email' => 'manajer@senja.id',
            'password' => 'kata-sandi-yang-panjang',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')->assertOk()->assertSee('Manajemen Senja');
    }

    public function test_register_rejects_short_password_and_duplicate_verified_email(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload([
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]))->assertSessionHasErrors('password');

        User::factory()->create(['email' => 'manajer@senja.id']);
        $this->post('/register', $this->payload())
            ->assertSessionHasErrors('email');
        $this->assertSame(0, Management::count());
    }

    public function test_reregistering_unverified_email_resends_link_without_duplicates(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload());
        $this->post('/register', $this->payload())
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(1, User::count());
        $this->assertSame(1, Management::count());
        Notification::assertSentTimes(VerifyManagementEmail::class, 2);
    }

    public function test_login_failure_message_is_generic(): void
    {
        User::factory()->create(['email' => 'ada@contoh.id']);

        foreach (['ada@contoh.id', 'tidakada@contoh.id'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'sandi-yang-salah-sekali'])
                ->assertSessionHasErrors([
                    'email' => 'Tidak dapat masuk. Periksa email dan kata sandi atau hubungi manajer.',
                ]);
        }
        $this->assertGuest();
    }
}
