<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $member = $user?->managementMembers()
            ->active()
            ->where('management_id', $request->session()->get('management_id'))
            ->whereHas('management', fn ($query) => $query->where('status', 'active'))
            ->with('management')
            ->first();

        if ($user === null || ! $user->isActiveAccount() || $member === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', 'Sesi Anda berakhir. Silakan masuk kembali.');
        }

        $request->attributes->set('member', $member);

        return $next($request);
    }
}
