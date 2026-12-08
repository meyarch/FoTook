<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['customer', 'photographer', 'admin'])],
        ]);
        $user->update($data);

        return back()->with('status', "{$user->name}'s account was updated.");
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'admin',
            'status' => 'active',
        ]);

        return back()->with('status', 'Administrator account created.');
    }

    private function ensureManageable(User $user): void
    {
        if ($user->is(auth()->user())) {
            throw ValidationException::withMessages(['account' => 'Your own account cannot be changed here.']);
        }
    }
}
