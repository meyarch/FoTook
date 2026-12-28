<div class="narrow-content">
    <section class="panel profile-edit-panel">
        <form class="form-grid profile-form" method="POST" enctype="multipart/form-data" action="{{ route('customer.profile.update') }}">
            @csrf
            <div class="profile-identity profile-editor-identity">
                @include('website-pages.partials.profile-image-control', ['kind' => 'avatar', 'inputName' => 'avatar', 'src' => auth()->user()->avatar_url, 'initial' => auth()->user()->name])
            <div>
                <h2>{{ auth()->user()->name }}</h2>
                <p>Customer · Member since {{ auth()->user()->created_at->format('M Y') }}</p>
                <p class="profile-email">{{ auth()->user()->email }}</p>
                <p class="profile-image-unsaved" data-profile-image-unsaved hidden>New photo selected — click Save to apply.</p>
            </div>
            </div>
            @error('avatar')<p class="profile-validation-error">{{ $message }}</p>@enderror
            <label class="field">
                <span>Full name</span>
                <input name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255">
            </label>
            <label class="field">
                <span>Email address</span>
                <input class="profile-email-input" type="email" name="email" value="{{ auth()->user()->email }}" readonly>
                <small class="profile-field-note">Account email cannot be changed here.</small>
            </label>
            <label class="field">
                <span>Phone</span>
                <input name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" maxlength="32">
            </label>

            <div class="field-wide form-footer" style="display: flex; align-items: center; gap: 12px;">
                <button class="button button-dark" type="submit">Save changes</button>
                <button class="button" type="button" onclick="document.getElementById('change-password-dialog').showModal()" style="background: #E85D26; color: #FFFFFF; border: none;">
                    Change password
                </button>
            </div>
        </form>
        @include('website-pages.partials.profile-image-lightbox')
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
            <button class="button button-dark" type="submit">Update password</button>
        </div>
    </form>
</dialog>
