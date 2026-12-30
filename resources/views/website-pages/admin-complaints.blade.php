<nav class="admin-financial-tabs" aria-label="Financial queues">
    <a class="{{ $complaintsTab === 'complaints' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => 'complaints', 'page' => 1]) }}">Complaints</a>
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
                @if ($complaint->status === 'open')
                <form class="form-stack complaint-resolution-form" method="POST" action="{{ route('admin.complaints.resolve', $complaint) }}">
                    @csrf
                    <label class="field"><span>Resolution note</span><textarea name="resolution" required maxlength="2000"></textarea></label>
                    <div class="card-actions"><button class="button button-outline" name="decision" value="reject" type="submit">Resolve for photographer</button><button class="button button-dark" name="decision" value="approve" type="submit">Resolve for customer</button></div>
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
@endif
