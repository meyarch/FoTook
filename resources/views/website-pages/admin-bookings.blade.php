<section class="panel admin-refund-panel">
    <div class="panel-heading"><div><span class="eyebrow">Manual bank transfers</span><h2>Pending Refunds &amp; Cancellations</h2></div></div>
    @forelse ($pendingCancellations as $cancellation)
        <article class="booking-detail-list">
            <div><dt>Cancellation request</dt><dd>{{ $cancellation->reference }} · {{ ucfirst($cancellation->cancelled_by) }} · {{ $cancellation->customer->name }} / {{ $cancellation->photographer->name }}</dd></div>
            <div><dt>Reason</dt><dd>{{ $cancellation->cancel_reason }}</dd></div>
            <div class="card-actions"><form method="POST" action="{{ route('admin.bookings.cancellation', $cancellation) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="button button-dark" type="submit">Approve cancellation</button></form><form method="POST" action="{{ route('admin.bookings.cancellation', $cancellation) }}">@csrf<input type="hidden" name="decision" value="reject"><button class="button button-outline" type="submit">Reject request</button></form></div>
        </article>
    @empty
        <p class="muted-line">No cancellation requests need review.</p>
    @endforelse
    @forelse ($pendingRefunds as $refund)
        <article class="booking-detail-list">
            <div><dt>Refund</dt><dd>{{ $refund->reference }} · {{ $refund->customer->name }} · {{ $refund->currency }} {{ number_format((float) $refund->refund_amount, 2) }}</dd></div>
            <div><dt>Bank details</dt><dd>{{ $refund->refund_bank_name ?: 'Missing' }} · {{ $refund->refund_account_number ?: 'Missing' }} · {{ $refund->refund_account_name ?: 'Missing' }} @if($refund->refund_phone) · {{ $refund->refund_phone }}@endif</dd></div>
            <div><dt>20% split</dt><dd>Photographer {{ $refund->currency }} {{ number_format((float) $refund->photographer_comp_amount, 2) }} · FoTook {{ $refund->currency }} {{ number_format((float) $refund->platform_fee_amount, 2) }}</dd></div>
            @if (filled($refund->refund_bank_name) && filled($refund->refund_account_number) && filled($refund->refund_account_name))
                <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.refund', $refund) }}">@csrf<label class="field"><span>Transfer receipt (image or PDF)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label><button class="button button-dark" type="submit">Mark as Refunded</button></form>
            @else
                <p class="booking-expiry">Waiting for customer bank details before transfer.</p>
            @endif
        </article>
    @empty
        <p class="muted-line">No refunds are waiting for transfer.</p>
    @endforelse
    @foreach ($pendingPayouts as $payout)
        <article class="booking-detail-list">
            <div><dt>Photographer compensation</dt><dd>{{ $payout->reference }} · {{ $payout->photographer->name }} · {{ $payout->currency }} {{ number_format((float) $payout->photographer_comp_amount, 2) }}</dd></div>
            <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.payout', $payout) }}">@csrf<label class="field"><span>Payout receipt (image or PDF)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label><button class="button button-outline" type="submit">Mark Compensation/Payout Paid</button></form>
        </article>
    @endforeach
</section>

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
        @if ($booking->refund_receipt_path || $booking->payout_receipt_path)
            <div class="card-actions">
                @if ($booking->refund_receipt_path)<a class="button button-outline" href="{{ route('bookings.refund-receipt', $booking) }}">View Refund Receipt</a>@endif
                @if ($booking->payout_receipt_path)<a class="button button-outline" href="{{ route('bookings.payout-receipt', $booking) }}">View Payout Receipt</a>@endif
            </div>
        @endif
    </dialog>
@endforeach
