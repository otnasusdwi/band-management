<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureManager
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->attributes->get('member');

        if ($member === null || ! $member->isManager()) {
            abort(403);
        }

        return $next($request);
    }
}
