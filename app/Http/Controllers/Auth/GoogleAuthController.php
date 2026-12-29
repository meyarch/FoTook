<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
{
    $data = $request->validate(['role' => ['nullable', 'string', Rule::in(['customer', 'photographer'])]]);
    $request->session()->put('oauth_role', $data['role'] ?? 'customer');

    return Socialite::driver('google')
        ->with(['prompt' => 'select_account'])
        ->redirect();
}

    public function callback(Request $request): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();
        $oauthRole = $request->session()->pull('oauth_role', 'customer');

        $user = User::query()->where('email', $googleUser->getEmail())->first();

        if ($user) {
            $user->update([
                'google_id' => $googleUser->getId(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);

            Auth::login($user);

            return redirect($this->dashboardFor($user->role));
        }

        $user = User::query()->create([
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'password' => Str::random(32),
            'role' => in_array($oauthRole, ['customer', 'photographer'], true) ? $oauthRole : 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        if ($user->role === 'photographer') {
            $user->photographerProfile()->firstOrCreate(['user_id' => $user->id], [
                'display_name' => $user->name,
                'coverage_radius_km' => 30,
                'verification_status' => 'pending',
            ]);
        }

        Auth::login($user);

        if ($user->role === 'photographer') {
            return redirect('/photographer/profile')
                ->with('status', 'Complete your location, coverage, and payout details in your profile.');
        }

        return redirect('/customer/profile')
            ->with('status', 'Please add your phone number to complete your profile.');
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
