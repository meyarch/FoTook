<section class="panel">
    <div class="panel-heading">
        <div><span class="eyebrow">Customer support</span><h2>Your complaints</h2></div>
    </div>
    <p class="complaint-help">To file a complaint, open an eligible booking in <a href="{{ route('customer.bookings') }}">My Bookings</a>.</p>
    @include('website-pages.partials.listing-toolbar', ['listingRoute' => 'customer.complaints'])
    @forelse ($complaints as $complaint)
        <details class="panel complaint-card">
            <summary>
                <div class="complaint-head">
                    <div>
                        <span class="case-id">{{ $complaint->reference }} · {{ $complaint->booking->reference }}</span>
                        <h3>{{ $complaint->reason }}</h3>
                        <p>Filed {{ $complaint->created_at->format('M j, Y') }}</p>
                    </div>
                    <span class="status status-{{ $complaint->status === 'open' ? 'terracotta' : 'green' }}">{{ $complaint->status === 'open' ? 'Pending Review' : str_replace('_', ' ', ucfirst($complaint->status)) }}</span>
                </div>
                <span class="complaint-details-toggle">View details <span aria-hidden="true">⌄</span></span>
            </summary>
            <div class="complaint-details">
                <div class="complaint-parties">
                    <div><small>Photographer</small><strong>{{ $complaint->photographer->name }}</strong></div>
                    <div><small>Booking</small><strong>{{ $complaint->booking->reference }} · {{ $complaint->booking->package_name }}</strong></div>
                    <div><small>Session</small><strong>{{ $complaint->booking->session_starts_at->format('M j, Y · g:i A') }}</strong></div>
                </div>
                <div class="complaint-description"><span class="eyebrow">Complaint details</span><p>{{ $complaint->description }}</p></div>
                @if ($complaint->evidence)
                    <div class="evidence-box">
                        <strong>Evidence</strong>
                        @foreach($complaint->evidence as $evidenceIndex => $path)
                            <a class="evidence-file" href="{{ route('customer.complaints.evidence', [$complaint, $evidenceIndex]) }}" target="_blank" rel="noopener"><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span><span><strong>Evidence {{ $evidenceIndex + 1 }}</strong><small>Open uploaded file</small></span><span aria-hidden="true">View</span></a>
                        @endforeach
                    </div>
                @endif
                @if ($complaint->resolution)
                    <p class="notice">Resolution: {{ $complaint->resolution }}</p>
                @endif
            </div>
        </details>
    @empty
        @if ($listing['active'])
            @include('website-pages.partials.listing-empty', ['listingRoute' => 'customer.complaints'])
        @else
            <p class="body-copy">No complaints filed.</p>
        @endif
    @endforelse
    @include('website-pages.partials.listing-pagination', ['records' => $complaints])
</section>
