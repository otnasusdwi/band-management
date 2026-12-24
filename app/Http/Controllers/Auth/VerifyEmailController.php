<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ManagementStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\VerifyManagementEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifyEmailController extends Controller
{
    public function notice(Request $request): View
    {
        return view('auth.verify-notice', [
            'email' => $request->session()->get('email'),
        ]);
    }

    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403);
        }

        if ($user->email_verified_at !== null) {
            return redirect()->route('login')
                ->with('status', 'Email Anda sudah terverifikasi. Silakan masuk.');
        }

        DB::transaction(function () use ($user) {
            $user->forceFill(['email_verified_at' => now()])->save();

            // Aktifkan manajemen dan keanggotaan manajer pertama.
            $member = $user->managementMembers()
                ->where('role', MemberRole::Manager)
                ->where('status', MemberStatus::PendingApproval)
                ->first();

            if ($member !== null) {
                $member->update([
                    'status' => MemberStatus::Active,
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);
                $member->management->update(['status' => ManagementStatus::Active]);
            }
        });

        return redirect()->route('login')
            ->with('status', 'Email terverifikasi dan manajemen Anda aktif. Silakan masuk, lalu tambahkan band pertama Anda.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if ($user !== null && $user->email_verified_at === null && $user->deactivated_at === null) {
            $user->notify(new VerifyManagementEmail);
        }

        // Respons selalu sama agar tidak membocorkan status pendaftaran.
        return back()
            ->with('email', $data['email'])
            ->with('status', 'Jika email tersebut terdaftar dan belum terverifikasi, tautan verifikasi baru sudah kami kirim.');
    }
}
