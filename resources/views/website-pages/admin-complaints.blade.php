<nav class="admin-financial-tabs" aria-label="Financial queues">
    <a class="{{ $complaintsTab === 'complaints' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => 'complaints', 'page' => 1]) }}">Complaints</a>
    <a class="{{ $complaintsTab === 'payouts' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => 'payouts', 'page' => 1]) }}">Ready for Payout</a>
</nav>
@include('website-pages.partials.listing-toolbar', [
    'listingRoute' => 'admin.complaints', 'listingTab' => $complaintsTab,
    'listingResetParameters' => ['tab' => $complaintsTab],
])
@if ($complaintsTab === 'complaints')
<div class="complaint-admin-layout" data-complaint-workspace>
    <section class="panel complaint-queue">
        <div class="panel-heading"><div><span class="eyebrow">Complaint records</span><h2>Complaints ({{ $complaints->total() }})</h2></div></div>
        <div class="complaint-queue-list">
            @forelse($complaints as $index => $complaint)
                <button class="queue-item {{ $index === 0 ? 'selected' : '' }}" type="button" data-complaint-select="{{ $complaint->id }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">
                    <span><strong>{{ $complaint->reference }} · {{ $complaint->reason }}</strong><small>{{ $complaint->customer->name }} vs {{ $complaint->photographer->name }} · {{ $complaint->booking->reference }}</small></span>
                    <span class="priority {{ $complaint->status === 'open' ? 'priority-high' : '' }}">{{ ucwords(str_replace('_', ' ', $complaint->status)) }}</span>
                    <b>MYR {{ number_format((float)$complaint->booking->subtotal + (float)$complaint->booking->platform_fee, 2) }}</b>
                </button>
            @empty
                @if ($listing['active'])
                    @include('website-pages.partials.listing-empty', ['listingRoute' => 'admin.complaints'])
                @else
                    <p class="complaint-queue-empty">No complaints.</p>
                @endif
            @endforelse
        </div>
    </section>

    <section class="panel case-review-panel">
        @forelse($complaints as $index => $complaint)
            <article class="case-review" data-complaint-details="{{ $complaint->id }}" @if($index !== 0) hidden @endif>
                <div class="case-review-head">
                    @include('website-pages.partials.payment-badge', ['status' => $complaint->booking->payment_status, 'label' => $complaint->booking->paymentLabel()])
                    <span class="muted-line">{{ $complaint->reference }}</span>
                </div>
                <h2>{{ $complaint->reason }}</h2>
                <p>Booking {{ $complaint->booking->reference }} · {{ $complaint->booking->package_name }} · {{ $complaint->booking->session_starts_at->format('M j, Y · g:i A') }}</p>
                <div class="complaint-parties"><div><small>Customer</small><strong>{{ $complaint->customer->name }}</strong></div><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 8h14m-4-4 4 4-4 4M19 16H5m4 4-4-4 4-4"/></svg><div><small>Photographer</small><strong>{{ $complaint->photographer->name }}</strong></div></div>
                <div class="complaint-description"><span class="eyebrow">Complaint details</span><p>{{ $complaint->description }}</p></div>
                <div class="evidence-box"><strong>Evidence</strong>
                    @forelse($complaint->evidence ?? [] as $evidenceIndex => $path)
                        <a class="evidence-file" href="{{ route('admin.complaints.evidence', [$complaint, $evidenceIndex]) }}" target="_blank" rel="noopener"><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span><span><strong>Evidence {{ $evidenceIndex + 1 }}</strong><small>Open uploaded file</small></span><span aria-hidden="true">View</span></a>
                    @empty
                        <p class="muted-line">No evidence files attached.</p>
                    @endforelse
                </div>
                <div class="complaint-escrow-summary"><span>{{ $complaint->booking->paymentLabel() }}</span><strong>{{ $complaint->booking->currency }} {{ number_format((float)$complaint->booking->subtotal + (float)$complaint->booking->platform_fee, 2) }}</strong></div>
                <div class="complaint-parties complaint-bank-details">
                    <div><small>Customer refund bank</small><strong>{{ $complaint->refund_bank_name ?: 'Not provided' }} · {{ $complaint->refund_account_number ?: 'Not provided' }} · {{ $complaint->refund_account_name ?: 'Not provided' }} @if($complaint->refund_phone)· {{ $complaint->refund_phone }}@endif</strong></div>
                    <div><small>Photographer payout bank</small><strong>{{ $complaint->photographer->photographerProfile?->bank_name ?: 'Not provided' }} · {{ $complaint->photographer->photographerProfile?->bank_account_number ?: 'Not provided' }} · {{ $complaint->photographer->photographerProfile?->bank_account_name ?: 'Not provided' }} @if($complaint->photographer->photographerProfile?->bank_phone)· {{ $complaint->photographer->photographerProfile->bank_phone }}@endif</strong></div>
                </div>
                @if ($complaint->status === 'open')
                @php($refundBankReady = filled($complaint->refund_bank_name) && filled($complaint->refund_account_number) && filled($complaint->refund_account_name))
                @php($payoutBankReady = filled($complaint->photographer->photographerProfile?->bank_name) && filled($complaint->photographer->photographerProfile?->bank_account_number) && filled($complaint->photographer->photographerProfile?->bank_account_name))
                <form class="form-stack complaint-resolution-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.complaints.resolve', $complaint) }}">
                    @csrf
                    <label class="field"><span>Resolution note</span><textarea name="resolution" required maxlength="2000"></textarea></label>
                    <label class="field"><span>Required transfer receipt (image or PDF, up to 20 MB)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label>
                    <div class="card-actions"><button class="button button-outline" name="decision" value="reject" type="submit" @disabled(! $payoutBankReady)>Reject · release payment</button><button class="button button-dark" name="decision" value="approve" type="submit" @disabled(! $refundBankReady)>Approve · refund customer</button></div>
                    @if (! $refundBankReady || ! $payoutBankReady)<p class="booking-expiry">Complete the missing bank details before selecting the matching decision.</p>@endif
                </form>
                @elseif ($complaint->resolution)
                    <p class="notice">Resolution: {{ $complaint->resolution }}</p>
                @endif
            </article>
        @empty
            <div class="case-review-empty"><span class="eyebrow">Queue clear</span><h2>No complaints to display</h2></div>
        @endforelse
    </section>
</div>
@include('website-pages.partials.listing-pagination', ['records' => $complaints])
@else
<section class="panel admin-refund-panel">
    <div class="panel-heading"><div><span class="eyebrow">Manual bank transfers</span><h2>Ready for Payout</h2></div></div>
    @forelse ($readyPayouts as $payout)
        @php($total = round((float) $payout->subtotal + (float) $payout->platform_fee, 2))
        @php($fee = round($total * .05, 2))
        <article class="booking-detail-list">
            <div><dt>Booking</dt><dd>{{ $payout->reference }} · {{ $payout->customer->name }} · {{ $payout->photographer->name }} · {{ $payout->package_name }}</dd></div>
            <div><dt>Payment split</dt><dd>Total {{ $payout->currency }} {{ number_format($total, 2) }} · FoTook 5% {{ number_format($fee, 2) }} · Photographer 95% {{ number_format($total - $fee, 2) }}</dd></div>
            <div><dt>Photographer bank</dt><dd>{{ $payout->photographer->photographerProfile?->bank_name ?: 'Missing' }} · {{ $payout->photographer->photographerProfile?->bank_account_number ?: 'Missing' }} · {{ $payout->photographer->photographerProfile?->bank_account_name ?: 'Missing' }} @if($payout->photographer->photographerProfile?->bank_phone)· {{ $payout->photographer->photographerProfile->bank_phone }}@endif</dd></div>
            @if (filled($payout->photographer->photographerProfile?->bank_name) && filled($payout->photographer->photographerProfile?->bank_account_number) && filled($payout->photographer->photographerProfile?->bank_account_name))
                <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.payout', $payout) }}">@csrf<label class="field"><span>Transfer receipt (image or PDF)</span><input type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" required></label><button class="button button-dark" type="submit">Mark Paid &amp; Upload Receipt</button></form>
            @else
                <p class="booking-expiry">Waiting for photographer payout bank details.</p>
            @endif
        </article>
    @empty
        <p class="muted-line">No completed bookings are waiting for payout.</p>
    @endforelse
    @include('website-pages.partials.listing-pagination', ['records' => $readyPayouts])
</section>
@endif
