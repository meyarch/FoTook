<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Services\SupabaseStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AdminAccountController extends Controller
{
    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $validated = $request->validate([
            'suspended_until' => ['required', 'date', 'after:now'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $user->forceFill([
            'status' => 'suspended',
            'suspended_until' => $validated['suspended_until'],
            'status_reason' => $validated['reason'],
        ])->save();

        return back()->with('status', "{$user->name}'s account is suspended until {$user->suspended_until->format('Y-m-d H:i')}.");
    }

    public function ban(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $user->forceFill([
            'status' => 'banned',
            'suspended_until' => null,
            'status_reason' => $validated['reason'],
        ])->save();

        return back()->with('status', "{$user->name}'s account is permanently banned.");
    }

    public function activate(User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $user->forceFill(['status' => 'active', 'suspended_until' => null, 'status_reason' => null])->save();

        return back()->with('status', "{$user->name}'s account is active.");
    }

    public function delete(User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $hasHistory = $user->customerBookings()->exists()
            || $user->photographerBookings()->exists()
            || DB::table('reviews')->where('customer_id', $user->id)->orWhere('photographer_id', $user->id)->exists()
            || DB::table('complaints')->where('customer_id', $user->id)->orWhere('photographer_id', $user->id)->exists();

        if ($hasHistory) {
            throw ValidationException::withMessages(['account' => 'Accounts with booking, review, or complaint history cannot be deleted. Suspend or ban this account instead.']);
        }

        $user->delete();

        return back()->with('status', 'Account deleted.');
    }

    public function createAdmin(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
    ]);

    $user = User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'role' => 'admin',
        'status' => 'active',
        'email_verified_at' => now(),
        'password' => Hash::make(Str::random(32)),
    ]);

    $token = Password::broker()->createToken($user);
    $user->sendPasswordResetNotification($token);

    return back()->with(
        'status',
        "Admin account created for {$user->email}. A password-setup email has been sent."
    );
}

    public function updateOwnProfile(Request $request, SupabaseStorageService $storage, ImageOptimizerService $optimizer): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ]);

        if ($request->hasFile('avatar')) {
            $oldAvatar = $user->avatar_url;
            try {
                $data['avatar_url'] = $storage->upload(
                    'profiles/'.$user->id.'/avatar-'.Str::uuid().'.webp',
                    $optimizer->optimize($request->file('avatar')->getRealPath(), 512),
                    'image/webp',
                );
            } catch (\Throwable $exception) {
                Log::error('Admin profile avatar upload failed.', ['user_id' => $user->id, 'exception' => $exception]);

                return back()->withErrors(['avatar' => 'Could not save your profile photo. Please try again.'])->withInput();
            }
        } else {
            $oldAvatar = null;
        }
        unset($data['avatar']);
        $user->update($data);
        if ($oldAvatar && $oldAvatar !== ($data['avatar_url'] ?? null)) {
            $storage->delete($oldAvatar);
        }

        return back()->with('status', 'Profile updated.');
    }

    private function ensureManageable(User $user): void
    {
        if ($user->is(auth()->user())) {
            throw ValidationException::withMessages(['account' => 'Your own account cannot be changed here.']);
        }
    }
}
