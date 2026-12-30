@include('website-pages.partials.listing-toolbar', ['listingRoute' => 'admin.cancellations'])
@if ($cancellationQueue === '' || $cancellationQueue === 'requests')
<section class="panel admin-refund-panel">
    <div class="panel-heading"><div><span class="eyebrow">Admin review</span><h2>Pending Requests</h2></div></div>
    @forelse ($pendingCancellations as $booking)
        <article class="booking-detail-list">
            <div><dt>Booking</dt><dd>{{ $booking->reference }} · {{ ucfirst($booking->cancelled_by) }} request · {{ $booking->customer->name }} / {{ $booking->photographer->name }}</dd></div>
            <div><dt>Reason</dt><dd>{{ $booking->cancel_reason ?: 'No reason was provided.' }}</dd></div>
            <div><dt>Session</dt><dd>{{ $booking->session_starts_at->format('M j, Y · g:i A') }}</dd></div>

        </article>
    @empty
        <p class="muted-line">No cancellation history yet.</p>
    @endforelse
    @include('website-pages.partials.listing-pagination', ['records' => $cancellationHistory])
</section>
@endif
