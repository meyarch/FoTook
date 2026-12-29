@php
    $inputId = 'profile-'.$kind.'-input';
    $previewId = 'profile-'.$kind.'-preview';
    $maxBytes = 20971520;
    $label = $kind === 'banner' ? 'banner' : 'profile photo';
@endphp
<div class="profile-image-control profile-image-control--{{ $kind }}" data-profile-image-control>
    <button class="profile-image-trigger" type="button" data-profile-image-menu-toggle data-profile-image-trigger aria-label="Manage {{ $label }}" aria-haspopup="true" aria-expanded="false">
        <img id="{{ $previewId }}" class="profile-image-preview" data-profile-image-preview src="{{ $src ?? '' }}" alt="{{ ucfirst($label) }} preview" @if (empty($src)) hidden @endif loading="lazy" decoding="async">
        @if ($kind === 'avatar')
            <span class="profile-image-initial" data-profile-image-initial @if (!empty($src)) hidden @endif>{{ strtoupper(substr($initial ?? 'F', 0, 1)) }}</span>
        @endif
    </button>
    <button class="profile-image-camera" type="button" data-profile-image-menu-toggle aria-label="Manage {{ $label }}" aria-haspopup="true" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4H10L8.5 6H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3.5L14 4Z"/><circle cx="12" cy="12.5" r="3.2"/></svg></button>
    <input id="{{ $inputId }}" class="profile-image-input" type="file" name="{{ $inputName }}" accept="image/jpeg,image/png,image/webp" data-profile-image-input data-max-bytes="{{ $maxBytes }}" aria-label="Upload {{ $label }}">
    <div class="profile-image-menu" data-profile-image-menu hidden>
        <button type="button" data-profile-image-view @if (empty($src)) hidden @endif>View {{ $label }}</button>
        <label for="{{ $inputId }}" data-profile-image-change role="button" tabindex="0">Change {{ $label }}</label>
    </div>
    <p class="profile-image-error" data-profile-image-error role="alert" hidden></p>
</div>
