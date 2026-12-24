<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::where('email', $email)->first();

        // Tautan hanya dikirim ke akun aktif; respons selalu sama.
        if ($user !== null && $user->isActiveAccount() && $user->managementMembers()->active()->exists()) {
            $token = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($token), 'created_at' => now()],
            );

            $user->notify(new ResetPasswordNotification($token));
        }

        return back()->with('status',
            'Jika email tersebut terdaftar sebagai akun aktif, tautan atur ulang kata sandi sudah kami kirim.');
    }

    public function reset(string $token, Request $request): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', Password::min(15)->max(128), 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 15 karakter.',
            'password.max' => 'Kata sandi maksimal 128 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $email = strtolower(trim($data['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        $user = User::where('email', $email)->first();

        $valid = $record !== null
            && $user !== null
            && Hash::check($data['token'], $record->token)
            && Carbon::parse($record->created_at)->diffInMinutes(now()) <= 60;

        if (! $valid) {
            throw ValidationException::withMessages([
                'email' => 'Tautan atur ulang tidak berlaku atau sudah kedaluwarsa. Minta tautan baru.',
            ]);
        }

        DB::transaction(function () use ($user, $email, $data) {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('password_reset_tokens')->where('email', $email)->delete();
            // Cabut semua sesi lama setelah kata sandi berubah.
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        return redirect()->route('login')
            ->with('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }
}
