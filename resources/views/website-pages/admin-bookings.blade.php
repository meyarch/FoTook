<section class="panel">
    @include('website-pages.partials.listing-toolbar', ['listingRoute' => 'admin.bookings'])
    <p class="admin-booking-count">Showing {{ $bookings->count() }} of {{ $bookingTotal }} bookings</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Booking</th><th>Customer</th><th>Photographer</th><th>Date</th><th>Payment</th></tr></thead>
            <tbody>
                @forelse($bookings as $booking)
                    <tr>
                        <td><strong>{{ $booking->reference }}</strong><button class="booking-detail-open" type="button" data-booking-dialog-open="booking-details-{{ $booking->id }}">View details</button></td>
                        <td>{{ $booking->customer->name }}</td>
                        <td>{{ $booking->photographer->name }}</td>
                        <td>{{ $booking->session_starts_at->format('M j, Y') }}</td>
                        <td>@include('website-pages.partials.payment-badge', ['status' => $booking->payment_status, 'label' => $booking->paymentLabel()])</td>
                    </tr>
                @empty
                    <tr><td colspan="5">
                        @if ($listing['active'])
                            @include('website-pages.partials.listing-empty', ['listingRoute' => 'admin.bookings'])
                        @else
                            No bookings yet.
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('website-pages.partials.listing-pagination', ['records' => $bookings])
</section>

@foreach($bookings as $booking)
    <dialog class="booking-detail-dialog" id="booking-details-{{ $booking->id }}" aria-labelledby="booking-details-title-{{ $booking->id }}">
        <div class="booking-detail-modal-head"><div><span class="eyebrow">Booking details</span><h2 id="booking-details-title-{{ $booking->id }}">{{ $booking->reference }}</h2></div><form method="dialog"><button class="button button-outline" type="submit" aria-label="Close booking details">Close</button></form></div>
        <dl class="booking-detail-list">
            <div><dt>Customer</dt><dd>{{ $booking->customer->name }}</dd></div>
            <div><dt>Photographer</dt><dd>{{ $booking->photographer->name }}</dd></div>
            <div><dt>Package</dt><dd>{{ $booking->package_name }}</dd></div>
            <div><dt>Session</dt><dd>{{ $booking->session_starts_at->format('M j, Y · g:i A') }}@if($booking->session_ends_at) – {{ $booking->session_ends_at->format('g:i A') }}@endif</dd></div>
            <div><dt>Location</dt><dd>{{ $booking->location }}</dd></div>
            <div><dt>Customer notes</dt><dd>{{ $booking->customer_notes ?: 'None' }}</dd></div>
            <div><dt>Package price</dt><dd>{{ $booking->currency }} {{ number_format((float)$booking->subtotal, 2) }}</dd></div>
            <div><dt>Service fee</dt><dd>{{ $booking->currency }} {{ number_format((float)$booking->platform_fee, 2) }}</dd></div>
            <div><dt>Total</dt><dd>{{ $booking->currency }} {{ number_format((float)$booking->subtotal + (float)$booking->platform_fee, 2) }}</dd></div>
            <div><dt>Payment</dt><dd>{{ $booking->paymentLabel() }}</dd></div>
            <div><dt>Booking status</dt><dd>{{ $booking->status === 'rejected_expired' ? 'Rejected (Expired)' : ucfirst($booking->status) }}</dd></div>
            @if($booking->expires_at)<div><dt>Request expires</dt><dd>{{ $booking->expires_at->format('M j, Y · g:i A') }}</dd></div>@endif
        </dl>
    </dialog>
@endforeach
