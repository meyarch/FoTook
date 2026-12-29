@include('website-pages.partials.listing-toolbar', ['listingRoute' => 'photographer.requests'])
<section class="request-list">
    @forelse ($bookings as $booking)
        <article class="panel request-card">
            <div class="request-card-main">
                <div class="request-name">
                    <h2>{{ $booking->customer->name }}</h2>
                    @include('website-pages.partials.payment-badge', ['status' => $booking->payment_status, 'label' => 'Payment '.ucfirst($booking->payment_status)])
                </div>
                <span class="expiry-countdown" data-expiry-countdown="{{ $booking->expires_at?->toIso8601String() }}" data-countdown-label="Respond within">Respond within —</span>
                <p>{{ $booking->package_name }} · {{ $booking->session_starts_at?->format('M j, Y · g:i A') ?? 'Not scheduled' }}</p>
                @php
                    $mapQuery = $booking->session_latitude !== null && $booking->session_longitude !== null
                        ? $booking->session_latitude.','.$booking->session_longitude
                        : $booking->location;
                    $mapsUrl = $mapQuery ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($mapQuery) : null;
                @endphp
                <p class="muted-line request-location"><span>{{ $booking->location ?: 'Location not provided' }} · MYR {{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }}</span>@if ($mapsUrl)<a class="booking-map-link" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer">View on map <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>@endif</p>
                @if (filled(trim((string) $booking->customer_notes)))
                    <p class="booking-customer-notes"><strong>Customer notes:</strong> {{ $booking->customer_notes }}</p>
                @endif
                <div class="request-actions">
                    <form method="POST" action="{{ route('photographer.bookings.respond', $booking) }}">@csrf<input type="hidden" name="decision" value="reject"><button class="button button-outline" type="submit">Reject · refund payment</button></form>
                    <form method="POST" action="{{ route('photographer.bookings.respond', $booking) }}">@csrf<input type="hidden" name="decision" value="accept"><button class="button button-dark" type="submit">Accept booking</button></form>
                </div>
            </div>
        </article>
    @empty
        @if ($listing['active'])
            @include('website-pages.partials.listing-empty', ['listingRoute' => 'photographer.requests'])
        @else
            <div class="empty-state"><strong>No pending booking requests.</strong><span>New paid requests appear here.</span></div>
        @endif
    @endforelse
    @include('website-pages.partials.listing-pagination', ['records' => $bookings])
</section>
