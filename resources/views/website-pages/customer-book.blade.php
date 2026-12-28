<div class="booking-layout" data-booking-picker data-mode="{{ $availabilityMode }}" data-schedule='@json($bookingSchedule)' data-blocked='@json($blockedIntervals)' data-min-booking-at="{{ $minimumBookingAt }}">
    <form class="panel booking-form" method="POST" action="{{ route('customer.book.submit') }}">
        @csrf
        <input type="hidden" name="photographer_id" value="{{ $photographer->id }}">
        <input type="hidden" name="starts_at" data-booking-start>
        <div class="photographer-mini"><span class="mini-photo" style="background-image:url('{{ $photographer->portfolioItems->first()?->image_url ?: 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=180&q=80' }}')"></span><div><strong>{{ $photographer->photographerProfile->display_name ?: $photographer->name }}</strong><span>{{ $photographer->photographerProfile->location }} · ★ {{ $averageRating }}</span><span class="availability-summary">{{ $availabilitySummary }}</span></div><span class="verified-tag">✓ Verified</span></div>
        <div class="form-section"><span class="eyebrow">01 · Choose your experience</span><h2>Select a package</h2><div class="package-options">
            @forelse ($packages as $package)
                <label class="package-option"><input type="radio" name="package_id" value="{{ $package->id }}" data-price="{{ $package->price }}" data-duration="{{ $package->duration_minutes }}" required><span><b>{{ $package->name }}</b><small>{{ $package->duration_hours_label }} · {{ $package->photo_count }} edited photos</small></span><strong>MYR {{ number_format((float) $package->price, 2) }}</strong></label>
            @empty<p>No active packages are bookable.</p>
            @endforelse
        </div></div>
        <div class="form-section"><span class="eyebrow">02 · Choose date &amp; time</span>
            <div class="booking-calendar-panel">
                <div class="booking-calendar-header"><button class="calendar-arrow" type="button" data-booking-month-prev aria-label="Previous month">‹</button><h3 data-booking-month-label></h3><button class="calendar-arrow" type="button" data-booking-month-next aria-label="Next month">›</button></div>
                <div class="customer-calendar-grid booking-calendar-weekdays" aria-hidden="true">@foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $weekday)<span>{{ $weekday }}</span>@endforeach</div>
                <div class="customer-calendar-grid" data-booking-calendar role="group" aria-label="Choose an available booking date"></div>
                <div class="booking-calendar-legend"><span><i class="calendar-legend-available"></i> Available</span><span><i class="calendar-legend-booked"></i> Booked</span><span><i class="calendar-legend-unavailable"></i> Unavailable</span></div>
                <p class="booking-calendar-feedback" data-booking-calendar-feedback aria-live="polite">Choose an available time at least 2 hours ahead.</p>
                <p class="booking-calendar-booked-times" data-booking-booked-times aria-live="polite" hidden></p>
            </div>
            <input type="hidden" data-booking-date>
            <label class="field booking-time-field"><span>Available start time</span><select data-booking-time required disabled><option value="">Choose a date first</option></select></label>
            <div class="form-grid">
            @include('website-pages.partials.location-picker', [
                'locationMode' => 'booking',
                'locationValue' => old('location', $photographer->photographerProfile->location),
                'latitudeValue' => old('session_latitude'),
                'longitudeValue' => old('session_longitude'),
                'baseLatitude' => $photographer->photographerProfile->latitude,
                'baseLongitude' => $photographer->photographerProfile->longitude,
                'baseRadius' => $photographer->photographerProfile->coverage_radius_km ?? 30,
                'baseLocation' => $photographer->photographerProfile->location_name ?: $photographer->photographerProfile->location,
            ])
            <label class="field field-wide"><span>Notes</span><textarea name="notes" rows="3">{{ old('notes') }}</textarea></label>
            </div>
        </div>
        <button class="button button-dark button-full" type="submit" data-booking-submit @disabled($packages->isEmpty())>Continue to payment <span><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></button><p class="prototype-note">The photographer needs 1 hour after each session to prepare before the next booking. Available times are checked again at payment.</p>
    </form>
    <aside class="panel price-panel"><span class="eyebrow">Your booking</span><h2>Price summary</h2><div class="price-lines"><div><span>Package</span><b data-selected-price>MYR 0.00</b></div><div><span>Service fee (5%)</span><b data-service-fee>MYR 0.00</b></div><div class="price-total"><span>Total</span><b data-total-price>MYR 0.00</b></div></div></aside>
</div>
