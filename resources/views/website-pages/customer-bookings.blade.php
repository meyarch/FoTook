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
                @if ($booking->delivery_link)
                    <div class="card-actions"><a class="button button-dark" href="{{ $booking->delivery_link }}" target="_blank" rel="noopener noreferrer">View / Download Photos</a></div>
                @endif
                @if ($booking->refund_status === 'refunded')
                    <p class="notice">@include('website-pages.partials.payment-badge', ['status' => 'refunded', 'label' => 'Refunded']) · {{ $booking->currency }} {{ number_format((float) $booking->refund_amount, 2) }}.</p>
                    @if ($booking->refund_receipt_path)<div class="card-actions"><a class="button button-outline" href="{{ route('bookings.refund-receipt', $booking) }}">View Refund Receipt</a></div>@endif
                @elseif ($booking->refund_status === 'pending_refund')
                    <p class="booking-expiry">Refund pending: {{ $booking->currency }} {{ number_format((float) $booking->refund_amount, 2) }}. Admin will process the bank transfer.</p>
                    @if (!filled($booking->refund_bank_name) || !filled($booking->refund_account_number) || !filled($booking->refund_account_name))
                        <form class="panel form-grid" method="POST" action="{{ route('customer.bookings.refund-details', $booking) }}">@csrf<h3 class="field-wide">Add refund bank details</h3><label class="field"><span>Bank name</span><input name="bank_name" required maxlength="255"></label><label class="field"><span>Account number</span><input name="account_number" required maxlength="100"></label><label class="field"><span>Account name</span><input name="account_name" required maxlength="255"></label><label class="field"><span>Phone (optional)</span><input name="phone" maxlength="32"></label><button class="button button-dark" type="submit">Save bank details</button></form>
                    @endif
                @endif
                @if (in_array($booking->cancellation_status, ['requested', 'rejected'], true))
                    <p class="booking-expiry">Cancellation {{ $booking->cancellation_status }}@if($booking->cancel_reason): {{ $booking->cancel_reason }}@endif</p>
                @elseif ($booking->payment_status === 'held' && $booking->session_starts_at->isFuture() && in_array($booking->status, ['pending', 'confirmed', 'preparation'], true))
                    @php($cancellationTotal = (float) $booking->subtotal + (float) $booking->platform_fee)
                    @php($requiresReview = $booking->status !== 'pending' && $booking->session_starts_at->lessThan(now()->addHours(72)))
                    <div class="card-actions"><button class="button button-outline" type="button" data-booking-dialog-open="customer-cancel-{{ $booking->id }}">{{ $requiresReview ? 'Request Cancellation' : 'Cancel Booking' }}</button></div>
                    <dialog class="cancellation-dialog" id="customer-cancel-{{ $booking->id }}" aria-labelledby="customer-cancel-title-{{ $booking->id }}">
                        <header class="cancellation-dialog-head"><h2 id="customer-cancel-title-{{ $booking->id }}">{{ $requiresReview ? 'Request Cancellation' : 'Cancel Booking' }}</h2><form method="dialog"><button class="button button-outline" type="submit">Close</button></form></header>
                        <p class="cancellation-fee-notice">@if ($booking->status === 'pending')100% refund — no cancellation fee.@elseif ($requiresReview)Within 72 hours of the shoot, this submits a cancellation request for Admin review.@elseThis cancellation incurs a 20% fee (80% refunded to you, 10% photographer compensation, 10% platform fee).@endif</p>
                        @if ($booking->status !== 'pending' && ! $requiresReview)<p class="muted-line">Refund {{ $booking->currency }} {{ number_format(round($cancellationTotal * .8, 2), 2) }} (80%) · photographer {{ number_format(round($cancellationTotal * .1, 2), 2) }} (10%) · FoTook {{ number_format($cancellationTotal - round($cancellationTotal * .8, 2) - round($cancellationTotal * .1, 2), 2) }} (10%).</p>@endif
                        <form class="form-grid" method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">@csrf
                            @if ($booking->status !== 'pending')<label class="field field-wide"><span>Reason</span><textarea name="reason" rows="2" maxlength="2000" required></textarea></label>@endif
                            <label class="field"><span>Bank name</span><input name="bank_name" required maxlength="255"></label><label class="field"><span>Account number</span><input name="account_number" required maxlength="100"></label><label class="field"><span>Account name</span><input name="account_name" required maxlength="255"></label><label class="field"><span>Phone (optional)</span><input name="phone" maxlength="32"></label>
                            <button class="button button-outline" type="submit">Confirm {{ $requiresReview ? 'Request' : 'Cancellation' }}</button>
                        </form>
                    </dialog>
                @endif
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
