<section class="main-column">
    <div class="section-title-row"><div><span class="eyebrow">Keep sessions on track</span><h2>Your bookings</h2></div></div>
    @include('website-pages.partials.listing-toolbar', ['listingRoute' => 'photographer.bookings'])
    @php
        $stages = ['confirmed' => 'Confirmed', 'preparation' => 'Preparation', 'session' => 'Photography Session', 'editing' => 'Editing', 'delivered' => 'Photos Delivered'];
    @endphp
    @forelse ($bookings as $booking)
        <article class="panel progress-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">{{ $booking->reference }} · {{ $booking->customer->name }}</span><h2>{{ $booking->package_name }} · {{ $booking->session_starts_at->format('M j, Y') }}</h2></div>
                @include('website-pages.partials.payment-badge', ['status' => $booking->payment_status, 'label' => ucwords(str_replace('_', ' ', $booking->status)).' · '.$booking->paymentLabel()])
            </div>
            @php
                $mapQuery = $booking->session_latitude !== null && $booking->session_longitude !== null
                    ? $booking->session_latitude.','.$booking->session_longitude
                    : $booking->location;
                $mapsUrl = $mapQuery ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($mapQuery) : null;
            @endphp
            <div class="booking-details-row">
                <div class="booking-detail"><span>Shoot date &amp; time</span><strong>{{ $booking->session_starts_at?->format('M j, Y · g:i A') ?? 'Not scheduled' }}</strong></div>
                <div class="booking-detail"><span>Location</span><strong>{{ $booking->location ?: 'Location not provided' }}</strong>@if ($mapsUrl)<a class="booking-map-link" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer">Open in Maps <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>@endif</div>
                <div class="booking-detail"><span>Amount</span><strong>MYR {{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }}</strong></div>
            </div>
            @if (filled(trim((string) $booking->customer_notes)))
                <p class="booking-customer-notes"><strong>Customer notes:</strong> {{ $booking->customer_notes }}</p>
            @endif
            @if ($booking->delivery_link)
                <div class="card-actions"><a class="button button-outline" href="{{ $booking->delivery_link }}" target="_blank" rel="noopener noreferrer">Open delivery link</a></div>
            @endif
            @if (in_array($booking->status, ['editing', 'delivered', 'completed'], true))
                <form class="panel form-grid" method="POST" action="{{ route('photographer.bookings.delivery-link', $booking) }}">@csrf<h3 class="field-wide">{{ $booking->delivery_link ? 'Update Delivery Link' : 'Attach Delivery Link' }}</h3><label class="field field-wide"><span>Secure Google Drive, Dropbox, WeTransfer, or other HTTPS link</span><input type="url" name="delivery_link" value="{{ $booking->delivery_link }}" required maxlength="2048" placeholder="https://"></label><button class="button button-dark" type="submit">{{ $booking->delivery_link ? 'Update Delivery Link' : 'Send Delivery Link' }}</button></form>
            @endif
            @if ($booking->payout_receipt_path)
                <div class="card-actions"><a class="button button-outline" href="{{ route('bookings.payout-receipt', $booking) }}">View Payout Receipt</a></div>
            @endif
            @if ($booking->cancellation_status === 'requested')
                <p class="booking-expiry">Cancellation request sent to Admin. {{ $booking->cancel_reason }}</p>
            @elseif (in_array($booking->status, ['confirmed', 'preparation', 'session', 'editing'], true) && $booking->cancellation_status !== 'requested')
                @if ($booking->session_starts_at->isFuture() && in_array($booking->status, ['confirmed', 'preparation'], true))
                    <div class="card-actions"><button class="button button-outline" type="button" data-booking-dialog-open="photographer-cancel-{{ $booking->id }}">Request Cancellation</button></div>
                    <dialog class="cancellation-dialog" id="photographer-cancel-{{ $booking->id }}" aria-labelledby="photographer-cancel-title-{{ $booking->id }}">
                        <header class="cancellation-dialog-head"><h2 id="photographer-cancel-title-{{ $booking->id }}">Request Cancellation</h2><form method="dialog"><button class="button button-outline" type="submit">Close</button></form></header>
                        <p class="cancellation-fee-notice">Confirmed bookings cannot be cancelled directly. Submitting sends a request for Admin review and may result in a cancellation strike.</p>
                        <form class="form-grid" method="POST" action="{{ route('photographer.bookings.cancellation-request', $booking) }}">@csrf<label class="field field-wide"><span>Reason</span><textarea name="reason" rows="2" maxlength="2000" required></textarea></label><button class="button button-outline" type="submit">Send Cancellation Request</button></form>
                    </dialog>
                @endif
            @endif
            @if (isset($stages[$booking->status]))
                <div class="timeline photographer-timeline">
                    @foreach ($stages as $stage => $label)
                        <div class="{{ array_search($stage, array_keys($stages), true) < array_search($booking->status, array_keys($stages), true) ? 'done' : ($booking->status === $stage ? 'current' : '') }}">
                            <i>{{ $stage === $booking->status ? '•' : '✓' }}</i><span>{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
                @if ($booking->cancellation_status !== 'requested')<div class="progress-actions">
                    <form method="POST" action="{{ route('photographer.bookings.progress', $booking) }}">@csrf<input type="hidden" name="direction" value="previous"><button class="button button-outline" type="submit"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg> Previous</button></form>
                    @if ($booking->status !== 'delivered')
                        <form method="POST" action="{{ route('photographer.bookings.progress', $booking) }}">@csrf<input type="hidden" name="direction" value="next"><button class="button button-dark" type="submit">Mark next stage <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button></form>
                    @endif
                </div>@endif
            @endif
        </article>
    @empty
        @if ($listing['active'])
            @include('website-pages.partials.listing-empty', ['listingRoute' => 'photographer.bookings'])
        @else
            <div class="empty-state"><strong>No active bookings.</strong><span>Accepted sessions will appear here.</span></div>
        @endif
    @endforelse
    @include('website-pages.partials.listing-pagination', ['records' => $bookings])
</section>
