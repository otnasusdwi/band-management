<?php

namespace Database\Seeders;

use App\Enums\ManagementStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Band;
use App\Models\BandMember;
use App\Models\Management;
use App\Models\ManagementMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data demo uturn: satu manajemen, dua band, tiga peran.
     * Idempotent — aman dijalankan berulang.
     */
    public function run(): void
    {
        $management = Management::updateOrCreate(
            ['name' => 'Manajemen Demo'],
            ['status' => ManagementStatus::Active],
        );

        $bandA = Band::updateOrCreate(
            ['management_id' => $management->id, 'name' => 'Band A'],
        );
        $bandB = Band::updateOrCreate(
            ['management_id' => $management->id, 'name' => 'Band B'],
        );

        $manager = $this->demoUser('Manajer Demo', 'manajer@contoh.id');
        $guitarist = $this->demoUser('Gitaris Demo', 'gitaris@contoh.id');
        $finance = $this->demoUser('Finance Demo', 'finance@contoh.id');

        $this->member($management, $manager, MemberRole::Manager);
        $guitaristMember = $this->member($management, $guitarist, MemberRole::Personnel);
        $this->member($management, $finance, MemberRole::Finance);

        // Satu akun personel tampil di dua band.
        foreach ([$bandA, $bandB] as $band) {
            BandMember::updateOrCreate(
                ['band_id' => $band->id, 'management_member_id' => $guitaristMember->id],
                ['position' => 'Gitaris'],
            );
        }
    }

    private function demoUser(string $name, string $email): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'email_verified_at' => now(),
                // Kata sandi demo lokal: "kata-sandi-demo-uturn" (21 karakter).
                'password' => Hash::make('kata-sandi-demo-uturn'),
            ],
        );
    }

    private function member(Management $management, User $user, MemberRole $role): ManagementMember
    {
        return ManagementMember::updateOrCreate(
            ['management_id' => $management->id, 'user_id' => $user->id],
            ['role' => $role, 'status' => MemberStatus::Active],
        );
    }
}
