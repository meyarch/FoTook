<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user !== null && in_array($user->role, $roles, true), 403);

        if ($user->status === 'suspended' && $user->suspended_until !== null && $user->suspended_until->isPast()) {
            $user->forceFill(['status' => 'active', 'suspended_until' => null, 'status_reason' => null])->save();
        }

        if ($user->status !== 'active') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => $user->status_reason ?: 'This account is not active.']);
        }

        return $next($request);
    }
}
