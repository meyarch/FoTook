<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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
            'phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:customer,photographer'],
            'location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'coverage_radius_km' => ['nullable', 'integer', 'between:5,200'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'status' => 'active',
        ]);

        if ($user->role === 'photographer') {
            $user->photographerProfile()->create([
                'display_name' => $user->name,
                'location' => $validated['location'] ?? null,
                'location_name' => $validated['location'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'coverage_radius_km' => $validated['coverage_radius_km'] ?? 30,
            ]);
        }

        event(new Registered($user));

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

    public function showResetPassword(Request $request, string $token)
{
    return view('auth.reset-password', [
        'token' => $token,
        'email' => $request->query('email', ''),
    ]);
}

public function resetPassword(Request $request)
{
    $validated = $request->validate([
        'token' => ['required', 'string'],
        'email' => ['required', 'email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $status = Password::broker()->reset(
        $validated,
        function ($user, string $password) {
            $user->forceFill([
                'password' => Hash::make($password),
            ])->save();
        }
    );

    if ($status !== Password::PASSWORD_RESET) {
        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

    return redirect()->route('login')->with('status', 'Password set! You can now log in.');
}

public function showForgotPassword()
{
    return view('auth.forgot-password');
}

public function sendResetLink(Request $request)
{
    $request->validate([
        'email' => ['required', 'email'],
    ]);

    $status = Password::sendResetLink($request->only('email'));

    return $status === Password::RESET_LINK_SENT
        ? back()->with('status', __($status))
        : back()->withErrors(['email' => __($status)]);
}

public function updatePassword(Request $request)
{
    $validated = $request->validate([
        'current_password' => ['required', 'current_password'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $request->user()->forceFill([
        'password' => Hash::make($validated['password']),
    ])->save();

    return back()->with('status', 'Password updated successfully.');
}
}
