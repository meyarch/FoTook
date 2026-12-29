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
            <div><dt>Booking timeline</dt><dd>Created {{ $booking->created_at?->format('M j, Y · g:i A') ?: '—' }} · Accepted {{ $booking->accepted_at?->format('M j, Y · g:i A') ?: '—' }} · Completed {{ $booking->completed_at?->format('M j, Y · g:i A') ?: '—' }}</dd></div>
            @if($booking->expires_at)<div><dt>Request expires</dt><dd>{{ $booking->expires_at->format('M j, Y · g:i A') }}</dd></div>@endif
            <div><dt>Delivery link</dt><dd>@if($booking->delivery_link)<a class="text-link" href="{{ $booking->delivery_link }}" target="_blank" rel="noopener noreferrer">Open delivered photos</a>@else Not provided @endif</dd></div>
            <div><dt>Cancellation / refund</dt><dd>{{ $booking->cancelled_by ? ucfirst($booking->cancelled_by).' · '.ucfirst($booking->cancellation_status ?: 'cancelled').' · '.($booking->cancel_reason ?: 'No reason') : 'None' }} · {{ $booking->refund_status ?: 'No refund' }} · Refund {{ $booking->currency }} {{ number_format((float) $booking->refund_amount, 2) }} · Fee {{ number_format((float) $booking->cancellation_fee, 2) }}</dd></div>
            <div><dt>Refund bank</dt><dd>{{ $booking->refund_bank_name ?: 'Not provided' }} · {{ $booking->refund_account_number ?: 'Not provided' }} · {{ $booking->refund_account_name ?: 'Not provided' }} @if($booking->refund_phone)· {{ $booking->refund_phone }}@endif</dd></div>
            <div><dt>Photographer payout</dt><dd>{{ $booking->currency }} {{ number_format((float) $booking->photographer_comp_amount, 2) }} · FoTook {{ number_format((float) $booking->platform_fee_amount, 2) }} · {{ $booking->payout_paid_at?->format('M j, Y · g:i A') ?: 'Not marked paid' }}</dd></div>
            <div><dt>Photographer bank</dt><dd>{{ $booking->photographer->photographerProfile?->bank_name ?: 'Not provided' }} · {{ $booking->photographer->photographerProfile?->bank_account_number ?: 'Not provided' }} · {{ $booking->photographer->photographerProfile?->bank_account_name ?: 'Not provided' }}</dd></div>
            <div><dt>Payment attempts</dt><dd>@forelse($booking->payments as $payment){{ $payment->provider }} · {{ $payment->provider_reference ?: 'No provider reference' }} · {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }} · {{ ucfirst($payment->status) }} · paid {{ $payment->paid_at?->format('M j, Y · g:i A') ?: '—' }}@if(!$loop->last)<br>@endif @empty No payment attempts @endforelse</dd></div>
            <div><dt>Complaints</dt><dd>@forelse($booking->complaints as $complaint){{ $complaint->reference }} · {{ ucfirst(str_replace('_', ' ', $complaint->status)) }} · {{ $complaint->reason }}@if(!$loop->last)<br>@endif @empty None @endforelse</dd></div>
        </dl>
        <div class="card-actions">
            @if ($booking->isFunded())<a class="button button-outline" href="{{ route('customer.bookings.receipt', $booking) }}">View Receipt</a>@endif
            @if ($booking->refund_receipt_path)<a class="button button-outline" href="{{ route('bookings.refund-receipt', $booking) }}">View Refund Receipt</a>@endif
            @if ($booking->payout_receipt_path)<a class="button button-outline" href="{{ route('bookings.payout-receipt', $booking) }}">View Payout Receipt</a>@endif
        </div>
    </dialog>
@endforeach
