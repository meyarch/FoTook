@if (!$checkout)
    <section class="panel"><h2>No booking selected</h2><p>Choose a verified photographer and available session first.</p><a class="button button-dark" href="{{ route('customer.discover') }}">Discover photographers</a></section>
@else
    <div class="payment-layout">
        <section class="panel payment-main">
            <div class="escrow-banner">
                <span class="escrow-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><rect x="9" y="10" width="6" height="5" rx="1"/><path d="M10 10V8a2 2 0 0 1 4 0v2"/></svg></span>
                <div><strong>Secure payment protection</strong><span>Your payment is held safely until your photos are delivered and you confirm the session. The photographer has {{ $responseWindowLabel }} to confirm this booking.</span></div>
            </div>
            <form class="form-stack" method="POST" action="{{ route('customer.payment.submit') }}">
                @csrf
                <label class="field"><span>Payment method</span><select name="payment_method" required><option value="card">Credit / Debit Card</option><option value="fpx">FPX Online Banking</option><option value="ewallet">E-Wallet</option></select></label>
                <button class="button button-dark button-full" type="submit">Continue to secure payment <span><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></button>
            </form>
        </section>
        <aside class="panel">
            <span class="eyebrow">Booking summary</span>
            @php($photographer = \App\Models\User::with('photographerProfile')->find($checkout['photographer_id']))
            @php($package = \App\Models\PhotographerPackage::find($checkout['package_id']))
            <h2>{{ $photographer?->photographerProfile?->display_name ?: $photographer?->name }}</h2>
            <div class="summary-lines">
                <div><span>Package</span><b>{{ $package?->name }}</b></div>
                <div><span>Date</span><b>{{ \Illuminate\Support\Carbon::parse($checkout['starts_at'])->format('M j, Y · g:i A') }}</b></div>
                <div><span>Location</span><b>{{ $checkout['location'] }}</b></div>
                <div><span>Package price</span><b>MYR {{ number_format((float) $package?->price, 2) }}</b></div>
                <div><span>Service fee (5%)</span><b>MYR {{ number_format(round((float) $package?->price * .05, 2), 2) }}</b></div>
                <div class="price-total"><span>Total</span><b>MYR {{ number_format((float) $package?->price * 1.05, 2) }}</b></div>
            </div>
        </aside>
    </div>
@endif
