@include('website-pages.partials.listing-toolbar', ['listingRoute' => 'admin.cancellations'])
@if ($cancellationQueue === '' || $cancellationQueue === 'requests')
<section class="panel admin-refund-panel">
    <div class="panel-heading"><div><span class="eyebrow">Admin review</span><h2>Pending Requests</h2></div></div>
    @forelse ($pendingCancellations as $booking)
        <article class="booking-detail-list">
            <div><dt>Booking</dt><dd>{{ $booking->reference }} · {{ ucfirst($booking->cancelled_by) }} request · {{ $booking->customer->name }} / {{ $booking->photographer->name }}</dd></div>
            <div><dt>Reason</dt><dd>{{ $booking->cancel_reason ?: 'No reason was provided.' }}</dd></div>
            <div><dt>Session</dt><dd>{{ $booking->session_starts_at->format('M j, Y · g:i A') }}</dd></div>
            <div class="card-actions"><form method="POST" action="{{ route('admin.bookings.cancellation', $booking) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="button button-dark" type="submit">Approve</button></form><form method="POST" action="{{ route('admin.bookings.cancellation', $booking) }}">@csrf<input type="hidden" name="decision" value="reject"><button class="button button-outline" type="submit">Reject</button></form></div>
        </article>
    @empty
        <p class="muted-line">No cancellation requests need review.</p>
    @endforelse
</section>

@endif
@if ($cancellationQueue === '' || $cancellationQueue === 'refunds' || $cancellationQueue === 'compensation')
<section class="panel admin-refund-panel">
    <div class="panel-heading"><div><span class="eyebrow">Manual bank transfers</span><h2>Pending Cancellation Payments</h2></div></div>
    @if ($cancellationQueue !== 'compensation')
    @forelse ($pendingRefunds as $booking)
        <article class="booking-detail-list">
            <div><dt>Customer refund</dt><dd>{{ $booking->reference }} · {{ $booking->customer->name }} · {{ $booking->currency }} {{ number_format((float) $booking->refund_amount, 2) }}</dd></div>
            <div><dt>Cancellation split</dt><dd>Refund {{ number_format((float) $booking->refund_amount, 2) }} ({{ (float) $booking->cancellation_fee > 0 ? '80%' : '100%' }}) · Fee {{ number_format((float) $booking->cancellation_fee, 2) }} · Photographer {{ number_format((float) $booking->photographer_comp_amount, 2) }} ({{ (float) $booking->photographer_comp_amount > 0 ? '10%' : '0%' }}) · FoTook {{ number_format((float) $booking->platform_fee_amount, 2) }} ({{ (float) $booking->platform_fee_amount > 0 ? '10%' : '0%' }})</dd></div>
            <div><dt>Customer bank</dt><dd>{{ $booking->refund_bank_name ?: 'Missing' }} · {{ $booking->refund_account_number ?: 'Missing' }} · {{ $booking->refund_account_name ?: 'Missing' }} @if($booking->refund_phone)· {{ $booking->refund_phone }}@endif</dd></div>
            @if (filled($booking->refund_bank_name) && filled($booking->refund_account_number) && filled($booking->refund_account_name))
                <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.refund', $booking) }}">@csrf<label class="field"><span>Refund receipt (image or PDF)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label><button class="button button-dark" type="submit">Mark as Refunded</button></form>
            @else
                <p class="booking-expiry">Waiting for customer bank details.</p>
            @endif
        </article>
    @empty
        <p class="muted-line">No cancellation refunds are waiting for transfer.</p>
    @endforelse
    @endif

    @if ($cancellationQueue !== 'refunds')
    @forelse ($pendingPayouts as $booking)
        <article class="booking-detail-list">
            <div><dt>Photographer compensation</dt><dd>{{ $booking->reference }} · {{ $booking->photographer->name }} · {{ $booking->currency }} {{ number_format((float) $booking->photographer_comp_amount, 2) }}</dd></div>
            <div><dt>Photographer bank</dt><dd>{{ $booking->photographer->photographerProfile?->bank_name ?: 'Missing' }} · {{ $booking->photographer->photographerProfile?->bank_account_number ?: 'Missing' }} · {{ $booking->photographer->photographerProfile?->bank_account_name ?: 'Missing' }} @if($booking->photographer->photographerProfile?->bank_phone)· {{ $booking->photographer->photographerProfile->bank_phone }}@endif</dd></div>
            @if (filled($booking->photographer->photographerProfile?->bank_name) && filled($booking->photographer->photographerProfile?->bank_account_number) && filled($booking->photographer->photographerProfile?->bank_account_name))
                <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.payout', $booking) }}">@csrf<label class="field"><span>Payout receipt (image or PDF)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label><button class="button button-outline" type="submit">Mark Paid &amp; Upload Receipt</button></form>
            @else
                <p class="booking-expiry">Waiting for photographer payout bank details.</p>
            @endif
        </article>
    @empty
        <p class="muted-line">No cancellation compensation is waiting for transfer.</p>
    @endforelse
    @endif
</section>

@endif
@if ($cancellationQueue === '' || $cancellationQueue === 'history')
<section class="panel admin-refund-panel">
    <div class="panel-heading"><div><span class="eyebrow">Audit archive</span><h2>Cancellation History</h2></div></div>
    @forelse ($cancellationHistory as $booking)
        <article class="booking-detail-list">
            <div><dt>Booking</dt><dd>{{ $booking->reference }} · {{ ucfirst($booking->cancelled_by ?: 'Unknown') }} · {{ $booking->customer->name }} / {{ $booking->photographer->name }}</dd></div>
            <div><dt>Status &amp; reason</dt><dd>{{ ucfirst($booking->cancellation_status ?: $booking->status) }} · {{ $booking->cancel_reason ?: 'No reason recorded.' }}</dd></div>
            <div><dt>Fee split</dt><dd>Refund {{ $booking->currency }} {{ number_format((float) $booking->refund_amount, 2) }} · Photographer {{ number_format((float) $booking->photographer_comp_amount, 2) }} · FoTook {{ number_format((float) $booking->platform_fee_amount, 2) }}</dd></div>
            <div class="card-actions">
                @if ($booking->refund_receipt_path)<a class="button button-outline" href="{{ route('bookings.refund-receipt', $booking) }}">View Refund Receipt</a>@endif
                @if ($booking->payout_receipt_path)<a class="button button-outline" href="{{ route('bookings.payout-receipt', $booking) }}">View Payout Receipt</a>@endif
            </div>
        </article>
    @empty
        <p class="muted-line">No cancellation history yet.</p>
    @endforelse
    @include('website-pages.partials.listing-pagination', ['records' => $cancellationHistory])
</section>
@endif
