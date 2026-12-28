@php
    $latitudeField = match ($locationMode) {
        'discover' => 'lat',
        'booking' => 'session_latitude',
        default => 'latitude',
    };
    $longitudeField = match ($locationMode) {
        'discover' => 'lng',
        'booking' => 'session_longitude',
        default => 'longitude',
    };
@endphp
<div class="location-picker field-wide" data-location-picker
    data-mode="{{ $locationMode }}"
    data-maps-key="{{ config('services.google_maps.key') }}"
    data-base-lat="{{ is_numeric($baseLatitude ?? null) ? (float) $baseLatitude : '' }}"
    data-base-lng="{{ is_numeric($baseLongitude ?? null) ? (float) $baseLongitude : '' }}"
    data-base-location="{{ $baseLocation ?? '' }}"
    data-base-radius="{{ is_numeric($baseRadius ?? null) ? (float) $baseRadius : 30 }}">
    <label class="field" for="location-{{ $locationMode }}">
        <span>{{ $locationMode === 'profile' || $locationMode === 'signup' ? 'Base location' : 'Location' }}</span>
        <input id="location-{{ $locationMode }}" name="location" value="{{ $locationValue ?? '' }}"
            placeholder="Search a location in Malaysia" maxlength="255" autocomplete="off"
            @required(in_array($locationMode, ['profile', 'booking'], true)) data-location-input>
    </label>
    <div class="location-suggestions" data-location-suggestions hidden></div>
    <div class="location-actions">
        <button type="button" class="button button-outline" data-location-find>Find on map</button>
        <button type="button" class="button button-outline location-current" data-location-current>Use my current location</button>
    </div>
    <input type="hidden" name="{{ $latitudeField }}" value="{{ $latitudeValue ?? '' }}" data-location-lat>
    <input type="hidden" name="{{ $longitudeField }}" value="{{ $longitudeValue ?? '' }}" data-location-lng>
    @if (in_array($locationMode, ['profile', 'signup'], true))
        <label class="field">
            <span>Coverage radius (km): <output data-radius-value>{{ $radiusValue ?? 30 }}</output></span>
            <input type="range" name="coverage_radius_km" min="5" max="200" step="1"
                value="{{ $radiusValue ?? 30 }}" data-location-radius>
        </label>
    @endif
    <div class="location-map" data-location-map hidden></div>
    <p class="location-message" data-location-message aria-live="polite"></p>
    @if ($locationMode === 'booking')
        <p class="location-coverage-error" data-coverage-error role="alert" hidden></p>
        @error('location')<p class="location-server-error" role="alert">{{ $message }}</p>@enderror
    @endif
</div>
