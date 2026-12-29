<div class="narrow-content">
    <section class="panel profile-edit-panel">
        <form class="form-grid profile-form photographer-profile-form" method="POST" enctype="multipart/form-data" action="{{ route('photographer.profile.update') }}">
            @csrf
            <div class="photographer-profile-header">
                <div class="photographer-profile-banner">
                    @include('website-pages.partials.profile-image-control', ['kind' => 'banner', 'inputName' => 'banner', 'src' => $profile->banner_url, 'initial' => auth()->user()->name])
                </div>
                <div class="profile-identity profile-header-identity">
                    @include('website-pages.partials.profile-image-control', ['kind' => 'avatar', 'inputName' => 'avatar', 'src' => $profile->avatar_url, 'initial' => auth()->user()->name])
                    <div class="profile-header-copy">
                        <h2>{{ $profile->display_name ?: auth()->user()->name }}</h2>
                        <p>Photographer · {{ $profile->location_name ?: $profile->location }}</p>
                        <p class="profile-email">{{ auth()->user()->email }}</p>
                        <span class="status status-{{ $profile->verification_status === 'approved' ? 'green verified-tag' : 'warm' }}">Verification {{ str_replace('_', ' ', $profile->verification_status) }}</span>
                        <p class="profile-image-unsaved" data-profile-image-unsaved hidden>New photo selected — click Save to apply.</p>
                    </div>
                </div>
            </div>
            @error('avatar')<p class="profile-validation-error">{{ $message }}</p>@enderror
            @error('banner')<p class="profile-validation-error">{{ $message }}</p>@enderror
            <label class="field">
                <span>Display name</span>
                <input name="display_name" value="{{ old('display_name', $profile->display_name ?: auth()->user()->name) }}" required>
            </label>
            <label class="field">
                <span>Phone</span>
                <input name="phone" value="{{ old('phone', auth()->user()->phone) }}">
            </label>
            <label class="field">
                <span>Email address</span>
                <input class="profile-email-input" type="email" name="email" value="{{ auth()->user()->email }}" readonly>
                <small class="profile-field-note">Account email cannot be changed here.</small>
            </label>
            @include('website-pages.partials.location-picker', [
                'locationMode' => 'profile',
                'locationValue' => old('location', $profile->location_name ?: $profile->location),
                'latitudeValue' => old('latitude', $profile->latitude),
                'longitudeValue' => old('longitude', $profile->longitude),
                'radiusValue' => old('coverage_radius_km', $profile->coverage_radius_km ?? 30),
            ])
            <label class="field">
                <span>Years of experience</span>
                <input type="number" min="0" max="100" name="years_experience" value="{{ old('years_experience', $profile->years_experience) }}">
            </label>
            <label class="field field-wide">
                <span>Specialties (comma separated)</span>
                <input name="specialties" value="{{ old('specialties', implode(', ', $profile->specialties ?? [])) }}" required>
            </label>
            <label class="field field-wide">
                <span>Biography</span>
                <textarea name="bio" rows="4" required>{{ old('bio', $profile->bio) }}</textarea>
            </label>
            <div class="field-wide"><span class="eyebrow">Payout Bank Details</span></div>
            <label class="field"><span>Bank Name</span><input name="bank_name" maxlength="255" value="{{ old('bank_name', $profile->bank_name) }}"></label>
            <label class="field"><span>Account Number</span><input name="bank_account_number" maxlength="100" value="{{ old('bank_account_number', $profile->bank_account_number) }}"></label>
            <label class="field"><span>Account Holder Name</span><input name="bank_account_name" maxlength="255" value="{{ old('bank_account_name', $profile->bank_account_name) }}"></label>
            <label class="field"><span>DuitNow / Phone (optional)</span><input name="bank_phone" maxlength="32" value="{{ old('bank_phone', $profile->bank_phone) }}"></label>
            <div class="field-wide form-footer" style="display: flex; align-items: center; gap: 12px;">
                <button class="button button-dark" type="submit">Save changes</button>
                <button class="button" type="button" onclick="document.getElementById('change-password-dialog').showModal()" style="background: #E85D26; color: #FFFFFF; border: none;">
                    Change password
                </button>
            </div>
        </form>
        @include('website-pages.partials.profile-image-lightbox')
    </section>

    <section class="panel verification-panel">
        <div>
            <span class="eyebrow">Verification gate</span>
            <h2>{{ $profile->verification_status === 'approved' ? 'Profile is verified' : 'Request verification' }}</h2>
            <p>Submit identity and photography credentials for admin review. Only approved photographers appear in discovery.</p>
            @if($verification)
                <span class="status status-warm">Latest request: {{ ucfirst($verification->status) }}</span>
            @endif
        </div>
        @if($profile->verification_status !== 'approved')
            <form method="POST" enctype="multipart/form-data" action="{{ route('photographer.verification.submit') }}" class="form-stack">
                @csrf
                <label class="field">
                    <span>ID / credentials (JPG, PNG, PDF up to 20 MB each)</span>
                    <input type="file" name="documents[]" accept="image/jpeg,image/png,application/pdf" multiple required>
                </label>
                <button class="button button-outline" type="submit">Request verification</button>
            </form>
        @endif
    </section>
</div>

<dialog id="change-password-dialog" style="width: min(440px, 92vw); padding: 28px; border-radius: 14px; border: 1px solid #D8D0BE; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18); background: #ffffff;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px;">
        <div>
            <h2 style="margin: 0 0 4px; font-size: 20px;">Change Password</h2>
            <p style="margin: 0; font-size: 13px; color: #5C5F5B;">Use at least 8 characters.</p>
        </div>
        <button type="button" onclick="document.getElementById('change-password-dialog').close()" aria-label="Close" style="background: transparent; border: none; font-size: 22px; line-height: 1; cursor: pointer; color: #5C5F5B; padding: 2px 6px;">&times;</button>
    </div>

    @if ($errors->any())
        <div style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 8px; padding: 10px 14px; font-size: 13px; margin-bottom: 14px;">
            {{ $errors->first() }}
        </div>
    @endif

    <form class="form-stack" method="POST" action="{{ route('profile.password.update') }}">
        @csrf

        <label class="field">
            <span>Current password</span>
            <div style="position: relative; display: flex; align-items: center;">
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" required style="width: 100%; padding-right: 42px;">
                <button type="button" class="toggle-password" data-target="current_password" aria-label="Show password" style="position: absolute; right: 8px; background: transparent; border: none; padding: 6px; cursor: pointer; color: #5C5F5B; display: flex; align-items: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        </label>

        <label class="field">
            <span>New password</span>
            <div style="position: relative; display: flex; align-items: center;">
                <input id="new_password" type="password" name="password" minlength="8" autocomplete="new-password" required style="width: 100%; padding-right: 42px;">
                <button type="button" class="toggle-password" data-target="new_password" aria-label="Show password" style="position: absolute; right: 8px; background: transparent; border: none; padding: 6px; cursor: pointer; color: #5C5F5B; display: flex; align-items: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        </label>

        <label class="field">
            <span>Confirm new password</span>
            <div style="position: relative; display: flex; align-items: center;">
                <input id="new_password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required style="width: 100%; padding-right: 42px;">
                <button type="button" class="toggle-password" data-target="new_password_confirmation" aria-label="Show password" style="position: absolute; right: 8px; background: transparent; border: none; padding: 6px; cursor: pointer; color: #5C5F5B; display: flex; align-items: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        </label>

        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 8px;">
            <button type="button" onclick="document.getElementById('change-password-dialog').close()" style="padding: 10px 16px; border-radius: 8px; border: 1px solid #d4d4d8; background: #ffffff; color: #18181b; font-weight: 500; cursor: pointer;">Cancel</button>
            <button class="button button-dark" type="submit" style="background: #E85D26; color: #FFFFFF; border: none;">Update password</button>
        </div>
    </form>
</dialog>
