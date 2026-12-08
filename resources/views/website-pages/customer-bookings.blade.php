<div class="booking-columns">
    <section class="main-column">
        <div class="section-title-row"><div><span class="eyebrow">Your bookings</span><h2>Booking timeline</h2></div><a class="text-link" href="{{ route('customer.discover') }}">Book another ↗</a></div>
        @forelse ($bookings as $booking)
            @php($steps = ['confirmed' => 'Confirmed', 'preparation' => 'Preparation', 'session' => 'Photography Session', 'editing' => 'Editing', 'delivered' => 'Photos Delivered'])
            @php($stageIndex = array_search($booking->status, array_keys($steps), true))
            @php($displayStatus = $booking->status === 'rejected_expired' ? 'Rejected (Expired)' : ucfirst($booking->status))
            <article class="panel active-booking" data-booking-live="{{ route('customer.bookings.state', $booking) }}" data-status="{{ $booking->status }}">
                <div class="booking-person"><div><strong>{{ $booking->photographer->photographerProfile->display_name ?: $booking->photographer->name }}</strong><span>{{ $booking->package_name }} · {{ $booking->session_starts_at->format('M j, Y · g:i A') }} · MYR {{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }} · {{ $booking->reference }}</span></div><span class="status status-{{ in_array($booking->status, ['completed', 'refunded', 'rejected_expired']) ? 'green' : 'warm' }} booking-live-status">{{ $displayStatus }} · escrow {{ ucfirst($booking->payment_status) }}</span></div>
                @if ($booking->status === 'pending' && $booking->expires_at)
                    <p class="booking-expiry">Awaiting photographer confirmation — <span data-expiry-countdown="{{ $booking->expires_at->toIso8601String() }}" data-countdown-label="automatic full escrow refund in">countdown loading</span> if unanswered.</p>
                @endif
                @if (isset($steps[$booking->status]))<div class="timeline">@foreach ($steps as $step => $label)<div class="{{ array_search($step, array_keys($steps), true) < $stageIndex ? 'done' : ($step === $booking->status ? 'current' : '') }}"><i>{{ array_search($step, array_keys($steps), true) < $stageIndex ? '✓' : array_search($step, array_keys($steps), true) + 1 }}</i><span>{{ $label }}</span></div>@endforeach</div>@endif
                @if ($booking->status === 'delivered' && $booking->payment_status === 'held')<div class="escrow-row"><div><strong>MYR {{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }} held in escrow</strong><span>Choose whether to release payment or file a complaint.</span></div><div class="card-actions"><form method="POST" action="{{ route('customer.bookings.release', $booking) }}">@csrf<button class="button button-dark" type="submit">Yes, Release Payment</button></form><a class="button button-outline" href="{{ route('customer.complaint.new', ['booking_id' => $booking->id]) }}">No, File Complaint</a></div></div>@endif
                @if ($booking->status === 'completed' && !$booking->review)<form class="panel form-stack" id="review-{{ $booking->id }}" method="POST" action="{{ route('customer.bookings.review', $booking) }}">@csrf<h3>Leave a review</h3><label class="field"><span>Rating</span><select name="rating" required><option value="">Choose a rating</option>@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}">{{ $rating }} stars</option>@endfor</select></label><label class="field"><span>Your review</span><textarea name="comment" rows="3" maxlength="3000"></textarea></label><button class="button button-dark" type="submit">Submit review</button></form>@elseif($booking->review)<p class="notice">Review submitted: {{ $booking->review->rating }} stars.</p>@endif
            </article>
        @empty
            <div class="empty-state"><strong>No bookings yet.</strong><span>Approved photographers and their available sessions are ready to explore.</span><a class="button button-dark" href="{{ route('customer.discover') }}">Discover photographers</a></div>
        @endforelse
    </section>
    <aside class="panel side-note"><span class="eyebrow">Escrow protection</span><h2>Funds stay held</h2><p>Payment is released only after you confirm delivery. Complaints pause release while the case is reviewed.</p><a href="{{ route('customer.complaints') }}">View your complaints ↗</a></aside>
</div>
