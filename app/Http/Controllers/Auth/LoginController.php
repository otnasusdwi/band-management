<?php

namespace App\Http\Controllers\Auth;

use App\Enums\MemberRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = strtolower(trim($data['email']));
        $throttleKey = Str::transliterate(Str::lower($email).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($throttleKey, 60);
            $this->failLogin();
        }

        $user = Auth::user();
        $member = $user->managementMembers()
            ->active()
            ->whereHas('management', fn ($query) => $query->where('status', 'active'))
            ->first();

        if (! $user->isActiveAccount() || $member === null) {
            Auth::logout();
            RateLimiter::hit($throttleKey, 60);
            $this->failLogin();
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $request->session()->put('management_id', $member->management_id);

        return redirect()->intended(match ($member->role) {
            MemberRole::Manager => route('dashboard'),
            MemberRole::Personnel => route('my-schedule'),
            MemberRole::Finance => route('finance'),
        });
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function failLogin(): never
    {
        throw ValidationException::withMessages([
            'email' => 'Tidak dapat masuk. Periksa email dan kata sandi atau hubungi manajer.',
        ]);
    }
}
