<div class="booking-columns">
    <section class="main-column">
        <div class="section-title-row"><div><span class="eyebrow">Your bookings</span><h2>Booking timeline</h2></div><a class="text-link" href="{{ route('customer.discover') }}">Book another <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a></div>
        @include('website-pages.partials.listing-toolbar', ['listingRoute' => 'customer.bookings'])
        @forelse ($bookings as $booking)
            @php($steps = ['confirmed' => 'Confirmed', 'preparation' => 'Preparation', 'session' => 'Photography Session', 'editing' => 'Editing', 'delivered' => 'Photos Delivered'])
            @php($stageIndex = array_search($booking->status, array_keys($steps), true))
            @php($displayStatus = $booking->status === 'rejected_expired' ? 'Rejected (Expired)' : ucfirst($booking->status))
            <article class="panel active-booking" data-booking-live="{{ route('customer.bookings.state', $booking) }}" data-status="{{ $booking->status }}" data-payment-status="{{ $booking->payment_status }}">
                <div class="booking-person">
                    <div><strong>{{ $booking->photographer->photographerProfile->display_name ?: $booking->photographer->name }}</strong><span>{{ $booking->package_name }} · {{ $booking->session_starts_at->format('M j, Y · g:i A') }} · MYR {{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }} · {{ $booking->reference }}</span></div>
                    @include('website-pages.partials.payment-badge', [
                        'status' => $booking->payment_status,
                        'badgeClass' => 'booking-live-status',
                        'label' => ! $booking->isFunded()
                            ? ($booking->status !== 'pending' ? 'Cancelled' : ($booking->paymentLabel() === 'Payment Failed' ? 'Payment Failed' : 'Payment Pending'))
                            : $displayStatus.' · '.$booking->paymentLabel(),
                    ])
                </div>
                @if (filled($booking->rejection_reason))<p class="booking-expiry">{{ $booking->rejection_reason }}</p>@endif
                @if (! $booking->isFunded())
                    <p class="booking-expiry">
                        @if ($booking->status === 'pending')
                            Payment wasn't completed. Complete your payment to notify the photographer.
                        @else
                            This unpaid booking has been cancelled.
                        @endif
                    </p>
                    @if ($booking->status === 'pending')
                        <div class="card-actions">
                            <form method="POST" action="{{ route('payments.toyyibpay.pay', $booking) }}">@csrf<button class="button button-dark" type="submit">Complete Payment</button></form>
                            <form method="POST" action="{{ route('customer.bookings.cancel-unpaid', $booking) }}">@csrf<button class="button button-outline" type="submit">Cancel Booking</button></form>
                        </div>
                    @endif
                @endif
                @if ($booking->isFunded() && $booking->status === 'pending' && $booking->expires_at)
                    <p class="booking-expiry">Awaiting photographer confirmation — <span data-expiry-countdown="{{ $booking->expires_at->toIso8601String() }}" data-countdown-label="automatic full refund in">countdown loading</span> if unanswered.</p>
                @endif
                @if (isset($steps[$booking->status]))<div class="timeline">@foreach ($steps as $step => $label)<div class="{{ array_search($step, array_keys($steps), true) < $stageIndex ? 'done' : ($step === $booking->status ? 'current' : '') }}"><i>{{ array_search($step, array_keys($steps), true) < $stageIndex ? '✓' : array_search($step, array_keys($steps), true) + 1 }}</i><span>{{ $label }}</span></div>@endforeach</div>@endif
                @if ($booking->status === 'delivered' && $booking->payment_status === 'held')<div class="escrow-row"><div><strong>MYR {{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }} held safely</strong><span>Choose whether to release payment or file a complaint.</span></div><div class="card-actions"><form method="POST" action="{{ route('customer.bookings.release', $booking) }}">@csrf<button class="button button-dark" type="submit">Yes, Release Payment</button></form><a class="button button-outline" href="{{ route('customer.complaint.new', ['booking_id' => $booking->id]) }}">No, File Complaint</a></div></div>@endif
                @if ($booking->status === 'completed' && !$booking->review)<form class="panel form-stack" id="review-{{ $booking->id }}" method="POST" action="{{ route('customer.bookings.review', $booking) }}">@csrf<h3>Leave a review</h3><label class="field"><span>Rating</span><select name="rating" required><option value="">Choose a rating</option>@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}">{{ $rating }} stars</option>@endfor</select></label><label class="field"><span>Your review</span><textarea name="comment" rows="3" maxlength="3000"></textarea></label><button class="button button-dark" type="submit">Submit review</button></form>@elseif($booking->review)<p class="notice">Review submitted: {{ $booking->review->rating }} stars.</p>@endif
                @if (\Illuminate\Support\Facades\Route::has('customer.bookings.receipt') && in_array($booking->payment_status, ['held', 'released', 'refunded']))
                    <div class="card-actions"><a class="button button-outline" href="{{ route('customer.bookings.receipt', $booking) }}">View Receipt</a></div>
                @endif
            </article>
        @empty
            @if ($listing['active'])
                @include('website-pages.partials.listing-empty', ['listingRoute' => 'customer.bookings'])
            @else
                <div class="empty-state"><strong>No bookings yet.</strong><span>Approved photographers and their available sessions are ready to explore.</span><a class="button button-dark" href="{{ route('customer.discover') }}">Discover photographers</a></div>
            @endif
        @endforelse
        @include('website-pages.partials.listing-pagination', ['records' => $bookings])
    </section>
    <aside class="panel side-note"><span class="eyebrow">Payment protection</span><h2>Funds stay protected</h2><p>Payment is released only after you confirm delivery. Complaints pause release while the case is reviewed.</p><a href="{{ route('customer.complaints') }}">View your complaints <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a></aside>
</div>
