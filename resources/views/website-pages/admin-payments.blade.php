<nav class="admin-financial-tabs" aria-label="Payment recipients">
    <a class="{{ $paymentTab === 'refunds' ? 'active' : '' }}" href="{{ route('admin.payments.index', ['tab' => 'refunds']) }}">Refunds to Customer</a>
    <a class="{{ $paymentTab === 'payouts' ? 'active' : '' }}" href="{{ route('admin.payments.index', ['tab' => 'payouts']) }}">Payouts to Photographer</a>
</nav>
@if ($paymentTab === 'refunds')
<section class="panel admin-refund-panel"><div class="panel-heading"><div><span class="eyebrow">Outgoing transfers</span><h2>Refunds to Customer</h2></div></div>
    @forelse ($refundPayments as $booking)
        @php($reason = $booking->complaints()->where('status', 'resolved_approved')->exists() ? 'Complaint Refund' : match (true) { $booking->status === 'rejected_expired' => 'No Response / Expired', $booking->status === 'rejected' => 'Booking Rejected', $booking->cancelled_by === 'photographer' => 'Cancelled by Photographer', (float) $booking->cancellation_fee > 0 => 'Late Cancellation', default => 'Cancelled (Free)' })
        <article class="booking-detail-list"><div><dt>{{ $reason }}</dt><dd>{{ $booking->reference }} · {{ $booking->customer->name }} · {{ $booking->currency }} {{ number_format((float) $booking->refund_amount, 2) }}</dd></div>
            <div><dt>Bank details</dt><dd>{{ $booking->refund_bank_name ?: 'Missing' }} · {{ $booking->refund_account_number ?: 'Missing' }} · {{ $booking->refund_account_name ?: 'Missing' }}</dd></div>
            <div><dt>Status</dt><dd>{{ $booking->refund_status === 'refunded' ? 'Settled' : 'Pending' }}</dd></div>
            @if ($booking->refund_receipt_path)<div class="card-actions"><a class="button button-outline" href="{{ route('bookings.refund-receipt', $booking) }}">View refund receipt</a></div>
            @elseif (filled($booking->refund_bank_name) && filled($booking->refund_account_number) && filled($booking->refund_account_name))
                <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.refund', $booking) }}">@csrf<label class="field"><span>Refund receipt (image or PDF)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label><button class="button button-dark" type="submit">Upload receipt &amp; mark settled</button></form>
            @else <p class="booking-expiry">Waiting for customer bank details.</p> @endif
        </article>
    @empty <p class="muted-line">No refunds to process.</p> @endforelse
</section>
@else
<section class="panel admin-refund-panel"><div class="panel-heading"><div><span class="eyebrow">Outgoing transfers</span><h2>Payouts to Photographer</h2></div></div>
    @forelse ($payoutPayments as $booking)
        @php($reason = (float) $booking->photographer_comp_amount > 0 && $booking->status !== 'completed' ? 'Cancellation Fee' : ($booking->complaints()->where('status', 'resolved_rejected')->exists() ? 'Complaint Resolution' : 'Completed Booking'))
        @php($amount = (float) $booking->photographer_comp_amount > 0 ? (float) $booking->photographer_comp_amount : round(((float) $booking->subtotal + (float) $booking->platform_fee) * .95, 2))
        <article class="booking-detail-list"><div><dt>{{ $reason }}</dt><dd>{{ $booking->reference }} · {{ $booking->photographer->name }} · {{ $booking->currency }} {{ number_format($amount, 2) }}</dd></div>
            <div><dt>Bank details</dt><dd>{{ $booking->photographer->photographerProfile?->bank_name ?: 'Missing' }} · {{ $booking->photographer->photographerProfile?->bank_account_number ?: 'Missing' }} · {{ $booking->photographer->photographerProfile?->bank_account_name ?: 'Missing' }}</dd></div>
            <div><dt>Status</dt><dd>{{ $booking->payout_paid_at ? 'Settled' : 'Pending' }}</dd></div>
            @if ($booking->payout_receipt_path)<div class="card-actions"><a class="button button-outline" href="{{ route('bookings.payout-receipt', $booking) }}">View payout receipt</a></div>
            @elseif (filled($booking->photographer->photographerProfile?->bank_name) && filled($booking->photographer->photographerProfile?->bank_account_number) && filled($booking->photographer->photographerProfile?->bank_account_name))
                <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.payout', $booking) }}">@csrf<label class="field"><span>Payout receipt (image or PDF)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label><button class="button button-dark" type="submit">Upload receipt &amp; mark settled</button></form>
            @else <p class="booking-expiry">Waiting for photographer bank details.</p> @endif
        </article>
    @empty <p class="muted-line">No payouts to process.</p> @endforelse
</section>
@endif
