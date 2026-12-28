<div class="stats-grid">
    <article class="stat-card"><span>Pending requests</span><strong>{{ $pendingCount }}</strong><small>Paid requests awaiting your reply</small>@include('website-pages.partials.growth-badge', ['change' => $dashboardGrowth['pending']])</article>
    <article class="stat-card"><span>Active bookings</span><strong>{{ $activeCount }}</strong><small>Sessions in progress</small>@include('website-pages.partials.growth-badge', ['change' => $dashboardGrowth['active']])</article>
    <article class="stat-card"><span>Released earnings</span><strong>MYR {{ number_format((float)$earnings,2) }}</strong><small>Released payments</small>@include('website-pages.partials.growth-badge', ['change' => $dashboardGrowth['earnings']])</article>
    <article class="stat-card"><span>Average rating</span><strong>{{ $averageRating }}</strong><small>From verified bookings</small>@include('website-pages.partials.growth-badge', ['change' => $dashboardGrowth['rating']])</article>
</div>
<div class="dashboard-analytics">
    <section class="panel analytics-panel"><div class="panel-heading"><div><span class="eyebrow">Last 6 months</span><h2>Earnings & completed sessions</h2></div></div>
        @if (array_sum($earningsTrend['values']) === 0.0 && array_sum($completedBookingsTrend['values']) === 0.0)
            <p class="chart-empty">Your earnings and completed sessions will appear here.</p>
        @else
            <div class="chart-wrap"><canvas data-dashboard-chart="photographer-trend" role="img" aria-label="Monthly released earnings and completed booking counts for the last six months"></canvas></div>
        @endif
    </section>
    <section class="panel analytics-panel analytics-donut-panel"><div class="panel-heading"><div><span class="eyebrow">Current bookings</span><h2>Booking status</h2></div></div>
        @if (array_sum($bookingStatusBreakdown['values']) === 0)
            <p class="chart-empty">Booking status will appear here once you receive bookings.</p>
        @else
            <div class="chart-wrap chart-wrap-donut booking-status-chart-wrap"><canvas data-dashboard-chart="photographer-status" role="img" aria-label="Booking status breakdown with {{ array_sum($bookingStatusBreakdown['values']) }} total bookings"></canvas></div>
            @php($bookingStatusColors = ['Pending' => 'var(--payment-held)', 'Active' => 'var(--booking-active)', 'Completed' => 'var(--payment-released)', 'Refunded / Cancelled' => 'var(--payment-refunded)', 'Disputed' => 'var(--payment-disputed)'])
            <ul class="booking-status-legend" aria-label="Booking status counts">
                @foreach ($bookingStatusBreakdown['labels'] as $index => $label)
                    <li><i style="background:{{ $bookingStatusColors[$label] }}" aria-hidden="true"></i><span>{{ $label }}</span><strong>{{ number_format($bookingStatusBreakdown['values'][$index]) }}</strong></li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
<script type="application/json" data-dashboard-analytics>@json(['earnings' => $earningsTrend, 'completed' => $completedBookingsTrend, 'bookingStatus' => $bookingStatusBreakdown])</script>
<div class="dashboard-grid">
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">New bookings</span><h2>Pending requests</h2></div><a href="{{ route('photographer.requests') }}">View all <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a></div>
        @forelse($recentRequests as $booking)
            <div class="request-row"><span class="user-avatar">{{ strtoupper(substr($booking->customer->name,0,1)) }}</span><div class="request-copy"><strong>{{ $booking->customer->name }}</strong><span>{{ $booking->package_name }} · {{ $booking->session_starts_at->format('M j, Y') }} · MYR {{ number_format((float)$booking->subtotal + (float)$booking->platform_fee,2) }}</span><small class="expiry-countdown" data-expiry-countdown="{{ $booking->expires_at?->toIso8601String() }}" data-countdown-label="Respond within">Respond within —</small></div><a class="button button-small button-outline" href="{{ route('photographer.requests') }}">Review</a></div>
        @empty<p>No paid booking requests yet.</p>@endforelse
    </section>
    <section class="panel quick-panel">
        <div class="panel-heading"><div><span class="eyebrow">Manage your studio</span><h2>Quick actions</h2></div></div>
        <nav class="quick-grid photographer-quick-actions" aria-label="Studio quick actions">
            <a href="{{ route('photographer.portfolio') }}"><strong>Upload portfolio</strong><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
            <a href="{{ route('photographer.packages') }}"><strong>Manage packages</strong><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
            <a href="{{ route('photographer.availability') }}"><strong>Set availability</strong><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
            <a href="{{ route('photographer.bookings') }}"><strong>Update progress</strong><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
            <a href="{{ route('photographer.reviews') }}"><strong>View reviews</strong><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
            <a href="{{ route('photographer.profile') }}"><strong>Edit profile</strong><span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
        </nav>
    </section>
</div>
