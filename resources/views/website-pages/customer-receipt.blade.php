<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment receipt · FoTook</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&amp;family=Inter:wght@400;500;600;700&amp;family=Space+Mono:wght@400;700&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        .receipt-page{min-height:100vh;padding:clamp(18px,4vw,48px) 16px;background:#f7f5f0;color:#1a1c1a}
        .receipt-sheet{width:min(800px,100%);margin:auto;display:grid;gap:20px}
        .receipt-card{overflow:hidden;border:1px solid #e5e1d8;border-radius:16px;background:#fff;box-shadow:0 12px 36px rgba(13,47,34,.07)}
        .receipt-accent{height:6px;background:#0d2f22}
        .receipt-content{padding:clamp(20px,4vw,38px)}
        .receipt-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding-bottom:22px;border-bottom:1px solid #e5e1d8}
        .receipt-brand{color:#4F5330;font:800 36px 'Barlow Condensed',Impact,sans-serif;letter-spacing:-.045em;text-transform:uppercase;print-color-adjust:exact;-webkit-print-color-adjust:exact}
        .receipt-meta{display:grid;gap:5px;text-align:right;color:#5c5f5b;font-size:12px}
        .receipt-meta strong,.receipt-section-title{color:#0d2f22;font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
        .receipt-card h1{margin:22px 0 16px;color:#0d2f22;font:400 clamp(28px,4vw,38px) Georgia,serif;letter-spacing:-.04em}
        .receipt-banner{display:flex;align-items:flex-start;gap:12px;padding:18px;border:1px solid #cbded1;border-radius:12px;background:#edf5ef;color:#0d2f22}
        .receipt-check{display:grid;flex:none;width:28px;height:28px;place-items:center;border-radius:50%;background:#dcece0}
        .receipt-check svg{width:17px;height:17px}
        .receipt-banner-copy{flex:1;min-width:0}
        .receipt-banner p{margin:7px 0 0;color:#405b4d;font-size:13px;line-height:1.6}
        .receipt-statuses,.receipt-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
        .receipt-statuses{justify-content:flex-end}
        .receipt-badge{padding:5px 9px;border:1px solid #d8dfd5;border-radius:999px;background:#fff;color:#0d2f22;font-size:11px;font-weight:700;white-space:nowrap}
        .receipt-section{margin-top:26px}
        .receipt-section-title{margin:0;padding-bottom:10px;border-bottom:1px solid #e5e1d8}
        .receipt-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 24px;margin:16px 0 0}
        .receipt-details>div,.receipt-meta{min-width:0}
        .receipt-details dt,.receipt-totals dt{color:#5c5f5b;font-size:12px}
        .receipt-details dd,.receipt-totals dd{margin:5px 0 0;overflow-wrap:anywhere;font-size:14px;font-weight:600}
        .receipt-reference{font-family:ui-monospace,SFMono-Regular,Consolas,monospace}
        .receipt-totals{display:grid;gap:0;margin:12px 0 0}
        .receipt-totals>div{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:10px 12px}
        .receipt-totals dd{margin:0}
        .receipt-total{margin-top:6px;border-top:1px solid #d8d1c3;border-radius:8px;background:#f7f5f0}
        .receipt-total dt,.receipt-total dd{color:#0d2f22;font-size:17px;font-weight:700}
        .receipt-actions{justify-content:flex-end;gap:12px}
        .receipt-actions .button-dark{background:#0d2f22;border-color:#0d2f22}
        .receipt-actions .button-outline{color:#0d2f22;border-color:#0d2f22;background:#fff}
        .receipt-actions svg{width:17px;height:17px}
        @media(max-width:620px){
            .receipt-banner{flex-wrap:wrap}
            .receipt-statuses{justify-content:flex-start}
            .receipt-details{grid-template-columns:1fr}
            .receipt-actions{justify-content:flex-start}
        }
        @media screen and (max-width:768px){
            .receipt-banner{flex-direction:column;align-items:flex-start;gap:12px}
            .receipt-banner-copy{width:100%;min-width:0}
            .receipt-statuses{width:100%;justify-content:flex-start;flex-wrap:wrap}
        }
        @media screen {
            .receipt-page{background:var(--bone);color:var(--body-ink);font-family:var(--body-font)}
            .receipt-card{background:var(--cream);border-color:var(--rule);box-shadow:0 12px 36px rgb(79 83 48 / 8%)}
            .receipt-accent{background:var(--orange)}
            .receipt-brand,.receipt-card h1{font-family:var(--display-font);font-weight:800;text-transform:uppercase;color:var(--olive)}
            .receipt-meta strong,.receipt-section-title,.receipt-reference,.receipt-badge{font-family:var(--mono-font)}
            .receipt-meta strong,.receipt-section-title,.receipt-total dt,.receipt-total dd{color:var(--olive)}
            .receipt-banner,.receipt-total{background:var(--bone);border-color:var(--rule);color:var(--olive)}
            .receipt-check{background:#e2e4cf;color:var(--olive)}
            .receipt-banner p,.receipt-meta,.receipt-details dt,.receipt-totals dt{color:var(--muted-ink)}
            .receipt-badge{background:var(--cream);border-color:var(--rule);color:var(--olive)}
            .receipt-actions .button-dark{background:var(--orange);border-color:var(--orange)}
            .receipt-actions .button-dark:hover{background:var(--orange-hover);border-color:var(--orange-hover)}
            .receipt-actions .button-outline{background:var(--cream);border-color:var(--rule);color:var(--olive)}
        }
        @page{size:A4;margin:12mm}
        @media print{
            .sidebar,aside,.side-nav,nav,.topbar,.breadcrumbs,.topbar-right,
            .workspace-footer,footer,.mobile-bottom-nav,.bottom-nav,.page-heading,
            .receipt-actions{display:none!important}
            html,body,.app-shell,.workspace,.page-wrap,main,.receipt-page,.receipt-sheet{
                display:block!important;
                height:auto!important;
                min-height:0!important;
                margin:0!important;
                padding:0!important;
                overflow:visible!important;
                background:#fff!important;
                position:static!important;
            }
            .receipt-sheet{width:100%!important;max-width:none!important}
            .receipt-card{
                width:100%!important;
                max-width:none!important;
                margin:0!important;
                overflow:visible!important;
                box-shadow:none!important;
                page-break-inside:avoid;
                break-inside:avoid;
                border:1px solid #d4d4d4;
            }
            .receipt-content{padding:18px}
            .receipt-banner,.receipt-total{background:#fff;border:1px solid #ccc}
            .receipt-section{margin-top:18px}
            .receipt-details{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 20px}
            .receipt-accent{height:3px;background:#0d2f22;print-color-adjust:exact}
        }
    </style>
</head>
<body class="receipt-page">
    @php($payment = $booking->payments->sortByDesc('paid_at')->first())
    <main class="receipt-sheet">
        <section class="receipt-card">
            <div class="receipt-accent"></div>
            <div class="receipt-content">
                <header class="receipt-header">
                    <div class="receipt-brand">FOTOOK</div>
                    <div class="receipt-meta">
                        <strong>Receipt #{{ $booking->reference }}</strong>
                        <span>{{ $payment?->paid_at?->format('M j, Y · g:i A') ?: 'Payment date unavailable' }}</span>
                    </div>
                </header>
                <h1>Payment receipt</h1>
                @if ($booking->refund_receipt_path)
                    <div class="receipt-statuses"><span class="receipt-badge">Refunded · {{ $booking->currency }} {{ number_format((float) $booking->refund_amount, 2) }}</span><a class="button button-outline" href="{{ route('bookings.refund-receipt', $booking) }}">View Refund Receipt</a></div>
                @endif
                @if ($booking->delivery_link)
                    <div class="receipt-actions"><a class="button button-dark" href="{{ $booking->delivery_link }}" target="_blank" rel="noopener noreferrer">View / Download Photos</a></div>
                @endif
                <div class="{{ $booking->payment_status === 'held' && $booking->status === 'pending' ? 'receipt-banner' : '' }}">
                    @if ($booking->payment_status === 'held' && $booking->status === 'pending')
                        <span class="receipt-check" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg></span>
                        <div class="receipt-banner-copy">
                            <strong>Payment Successful — Waiting for Photographer Confirmation</strong>
                            <p>Your payment is held safely until photos are delivered. If the photographer does not accept within {{ \App\Models\Booking::responseWindowLabel($booking->session_starts_at, $payment?->paid_at) }}{{ $booking->expires_at ? ' (by '.$booking->expires_at->format('M j, Y · g:i A').')' : '' }}, your payment will be automatically refunded.</p>
                        </div>
                    @endif
                    <div class="receipt-statuses">
                        @include('website-pages.partials.payment-badge', ['status' => $booking->payment_status, 'label' => $booking->paymentLabel(), 'badgeClass' => 'receipt-badge'])
                        <span class="receipt-badge">Booking {{ ucwords(str_replace('_', ' ', $booking->status)) }}</span>
                    </div>
                </div>
                <section class="receipt-section">
                    <h2 class="receipt-section-title">Booking details</h2>
                    <dl class="receipt-details">
                        <div><dt>Booking reference</dt><dd class="receipt-reference">{{ $booking->reference }}</dd></div>
                        <div><dt>Payment reference</dt><dd class="receipt-reference">{{ $booking->payment_reference ?: 'Unavailable' }}</dd></div>
                        <div><dt>Customer</dt><dd>{{ $booking->customer->name }} · {{ $booking->customer->email }}</dd></div>
                        <div><dt>Photographer</dt><dd>{{ $booking->photographer->photographerProfile?->display_name ?: $booking->photographer->name }}</dd></div>
                        <div><dt>Package</dt><dd>{{ $booking->package_name ?: $booking->package?->name }}</dd></div>
                        <div><dt>Location</dt><dd>{{ $booking->location }}</dd></div>
                        <div><dt>Session date &amp; time</dt><dd>{{ $booking->session_starts_at->format('M j, Y · g:i A') }}</dd></div>
                        <div><dt>Payment date</dt><dd>{{ $payment?->paid_at?->format('M j, Y · g:i A') ?: 'Unavailable' }}</dd></div>
                    </dl>
                </section>
                <section class="receipt-section">
                    <h2 class="receipt-section-title">Price breakdown</h2>
                    <dl class="receipt-totals">
                        <div><dt>Subtotal</dt><dd>{{ $booking->currency }} {{ number_format((float) $booking->subtotal, 2) }}</dd></div>
                        <div><dt>Platform fee (5%)</dt><dd>{{ $booking->currency }} {{ number_format((float) $booking->platform_fee, 2) }}</dd></div>
                        <div class="receipt-total"><dt>Total paid</dt><dd>{{ $booking->currency }} {{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }}</dd></div>
                    </dl>
                </section>
            </div>
        </section>
        <div class="receipt-actions">
            <button class="button button-dark" type="button" onclick="window.print()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 17H4V9h16v8h-2M6 14h12v7H6z"/><path d="M17 12h1"/></svg>Print Receipt</button>
            <a class="button button-outline" href="{{ $role === 'Administrator' ? route('admin.bookings') : route('customer.bookings') }}">{{ $role === 'Administrator' ? 'Back to Booking Records' : 'Go to My Bookings' }}</a>
        </div>
    </main>
</body>
</html>
