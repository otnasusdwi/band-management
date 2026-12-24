<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ManagementStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterManagementRequest;
use App\Models\Management;
use App\Models\ManagementMember;
use App\Models\User;
use App\Notifications\VerifyManagementEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterManagementController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterManagementRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $existing = User::where('email', $data['email'])->first();

        if ($existing !== null) {
            // Pendaftaran yang belum terverifikasi: kirim ulang tautan,
            // jangan membuat akun/manajemen ganda (mis. koneksi terputus).
            if ($existing->email_verified_at === null && $existing->deactivated_at === null) {
                $existing->notify(new VerifyManagementEmail);

                return redirect()->route('verification.notice')
                    ->with('email', $existing->email)
                    ->with('status', 'Tautan verifikasi sudah kami kirim ulang ke email Anda.');
            }

            throw ValidationException::withMessages([
                'email' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            ]);
        }

        $user = DB::transaction(function () use ($data) {
            $management = Management::create([
                'name' => $data['management_name'],
                'status' => ManagementStatus::PendingVerification,
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            ManagementMember::create([
                'management_id' => $management->id,
                'user_id' => $user->id,
                'role' => MemberRole::Manager,
                'status' => MemberStatus::PendingApproval,
            ]);

            return $user;
        });

        $user->notify(new VerifyManagementEmail);

        return redirect()->route('verification.notice')
            ->with('email', $user->email)
            ->with('status', 'Manajemen berhasil dibuat. Periksa email Anda untuk memverifikasi dan mengaktifkannya.');
    }
}
