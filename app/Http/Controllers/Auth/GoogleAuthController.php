<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
{
    return Socialite::driver('google')
        ->with(['prompt' => 'select_account'])
        ->redirect();
}

    public function callback(): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();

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
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        Auth::login($user);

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