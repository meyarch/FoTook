<div class="stats-grid admin-stats">
    <article class="stat-card"><span>Total users</span><strong>{{ number_format($adminStats['users']) }}</strong>@include('website-pages.partials.growth-badge', ['change' => $dashboardGrowth['users']])</article>
    <article class="stat-card"><span>Verified photographers</span><strong>{{ number_format($adminStats['verified']) }}</strong>@include('website-pages.partials.growth-badge', ['change' => $dashboardGrowth['verified']])</article>
    <article class="stat-card"><span>Pending verification</span><strong><a href="{{ route('admin.verify') }}">{{ number_format($adminStats['pending']) }} · Review queue</a></strong><small class="queue-note">{{ $adminStats['pending'] ? 'Needs attention' : 'All caught up' }}</small></article>
    <article class="stat-card"><span>Open complaints</span><strong><a href="{{ route('admin.complaints') }}">{{ number_format($adminStats['complaints']) }} · Review</a></strong><small class="queue-note">{{ $adminStats['complaints'] ? 'Needs attention' : 'All caught up' }}</small></article>
    <article class="stat-card"><span>Payment held</span><strong>MYR {{ number_format((float)$adminStats['escrow'],2) }}</strong>@include('website-pages.partials.growth-badge', ['change' => $dashboardGrowth['escrow']])</article>
</div>
<div class="dashboard-analytics admin-analytics">
    <section class="panel analytics-panel"><div class="panel-heading"><div><span class="eyebrow">Last 6 months</span><h2>Platform growth</h2></div>
        <div class="analytics-tabs" role="group" aria-label="Platform growth metric">
            <button type="button" data-admin-chart-mode="bookings" aria-pressed="true">Bookings</button>
            <button type="button" data-admin-chart-mode="escrow">Payments held (MYR)</button>
            <button type="button" data-admin-chart-mode="revenue">Revenue (MYR)</button>
        </div>
    </div>
        @if (array_sum($adminAnalytics['bookings']['values']) === 0 && array_sum($adminAnalytics['releasedRevenue']['values']) === 0.0 && array_sum($adminAnalytics['escrowVolume']['values']) === 0.0)
            <p class="chart-empty">Platform activity will appear here as bookings are made.</p>
        @else
            <div class="chart-wrap"><canvas data-dashboard-chart="admin-growth" role="img" aria-label="Monthly platform booking count"></canvas></div>
        @endif
    </section>
    <section class="panel analytics-panel analytics-donut-panel"><div class="panel-heading"><div><span class="eyebrow">All platform bookings</span><h2>Booking outcomes</h2></div></div>
        @if (array_sum($adminAnalytics['bookingOutcomes']['values']) === 0)
            <p class="chart-empty">Booking outcomes will appear here when bookings are made.</p>
        @else
            <div class="chart-wrap chart-wrap-donut booking-outcome-chart-wrap"><canvas data-dashboard-chart="admin-outcomes" role="img" aria-label="Booking outcomes with {{ $adminAnalytics['bookingOutcomes']['total'] }} total bookings"></canvas></div>
            @php
                $outcomeLabels = ['Released / Completed' => 'Released', 'Payment Held / Active' => 'Payment Held', 'Refunded / Cancelled' => 'Refunded', 'Disputed / Complaint' => 'Disputed'];
                $outcomeColors = ['Released / Completed' => 'var(--payment-released)', 'Payment Held / Active' => 'var(--payment-held)', 'Refunded / Cancelled' => 'var(--payment-refunded)', 'Disputed / Complaint' => 'var(--payment-disputed)'];
            @endphp
            <ul class="booking-outcome-legend" aria-label="Booking outcome counts">
                @foreach ($adminAnalytics['bookingOutcomes']['labels'] as $index => $label)
                    @php
                        $count = $adminAnalytics['bookingOutcomes']['values'][$index];
                        $percent = $adminAnalytics['bookingOutcomes']['total'] ? round(($count / $adminAnalytics['bookingOutcomes']['total']) * 100) : 0;
                    @endphp
                    <li><i style="background:{{ $outcomeColors[$label] }}" aria-hidden="true"></i><span>{{ $outcomeLabels[$label] }}</span><strong>{{ number_format($count) }}</strong><small>{{ $percent }}%</small></li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
<script type="application/json" data-dashboard-analytics>@json($adminAnalytics)</script>
<nav class="admin-quick-actions" aria-label="Admin quick actions">
    <a href="{{ route('admin.verify') }}">
        <span><strong>Verify photographers</strong><small>{{ $adminStats['pending'] ? $adminStats['pending'].' pending review' : 'All caught up' }}</small></span>
        <span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span>
    </a>
    <a href="{{ route('admin.complaints') }}">
        <span><strong>Resolve complaints & payments</strong><small>{{ $adminStats['complaints'] ? $adminStats['complaints'].' open cases need review' : 'No open cases' }}</small></span>
        <span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span>
    </a>
</nav>
<section class="panel recent-activity"><div class="panel-heading"><div><span class="eyebrow">Recent Activity</span><h2>Automatic payment refunds</h2></div><a href="{{ route('admin.bookings') }}">All booking records <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a></div>
    @forelse($recentExpiredBookings as $booking)
        <div class="activity-row">@include('website-pages.partials.payment-badge', ['status' => 'refunded', 'label' => 'Refunded'])<p><strong>{{ $booking->reference }}</strong> · {{ $booking->customer->name }}’s request to {{ $booking->photographer->name }} expired without a response.</p><time datetime="{{ $booking->updated_at->toIso8601String() }}">{{ $booking->updated_at->diffForHumans() }}</time></div>
    @empty<p class="muted-line">No automatic booking refunds yet.</p>@endforelse
</section>
