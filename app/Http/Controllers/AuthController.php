<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('website', [
            'page' => 'login',
            'title' => 'Welcome back',
            'role' => null,
            'active' => null,
            'name' => 'login',
        ]);
    }

    public function showRegistration(Request $request): View
    {
        return view('website', [
            'page' => 'register',
            'title' => 'Create your account',
            'role' => null,
            'active' => null,
            'name' => 'register',
            'registrationRole' => $request->query('role') === 'photographer' ? 'photographer' : 'customer',
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();
        if ($user !== null && ! in_array($user->role, ['customer', 'photographer', 'admin'], true)) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match an active account.']);
        }

        if (! Auth::attempt([...$credentials, 'status' => 'active'])) {
            $user = User::query()->where('email', $credentials['email'])->first();

            if ($user !== null && Hash::check($credentials['password'], $user->password) && $user->status === 'suspended' && $user->suspended_until?->isPast()) {
                $user->forceFill(['status' => 'active', 'suspended_until' => null, 'status_reason' => null])->save();

                if (Auth::attempt($credentials)) {
                    $request->session()->regenerate();

                    return redirect($this->dashboardFor($request->user()->role));
                }
            }

            if ($user !== null && Hash::check($credentials['password'], $user->password) && $user->status !== 'active') {
                $reason = $user->status_reason ?: 'This account is not active.';
                $until = $user->suspended_until?->isFuture() ? ' Suspended until '.$user->suspended_until->format('Y-m-d H:i').'.' : '';

                throw ValidationException::withMessages(['email' => $reason.$until]);
            }

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an active account.',
            ]);
        }

        $request->session()->regenerate();
        $user = $request->user();

        return redirect($this->dashboardFor($user->role));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:customer,photographer'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'status' => 'active',
        ]);

        if ($user->role === 'photographer') {
            $user->photographerProfile()->create(['display_name' => $user->name]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($this->dashboardFor($user->role));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function dashboardFor(string $role): string
    {
        return match ($role) {
            'photographer' => '/photographer/dashboard',
            'admin' => '/admin/dashboard',
            default => '/customer/discover',
        };
    }
}
