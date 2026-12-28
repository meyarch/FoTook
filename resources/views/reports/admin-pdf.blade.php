<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>FoTook Platform Summary Report</title>
    <style>
        @page { margin: 18mm 16mm 22mm; }
        body { margin: 0; color: #1A1C1A; background: #FFFFFF; font: 9pt/1.45 "DejaVu Sans", sans-serif; }
        table { width: 100%; border-collapse: collapse; }
        .header { border-bottom: 1px solid #E5E0D5; }
        .header td { padding: 0 0 13px; vertical-align: top; }
        .brand { color: #4F5330; font-size: 25pt; font-weight: bold; letter-spacing: 1.2px; }
        .report-title { display: block; margin-top: 2px; color: #303225; font-size: 11pt; font-weight: bold; }
        .subtitle { display: block; margin-top: 4px; color: #6B6D52; font-size: 8pt; }
        .meta { color: #55574A; font-family: "DejaVu Sans Mono", monospace; font-size: 7.5pt; line-height: 1.8; text-align: right; }
        .meta strong { display: block; color: #4F5330; font-size: 8pt; }
        .summary-strip { margin-top: 14px; border: 1px solid #E5E0D5; border-left: 3px solid #E85D26; background: #F7F4EC; }
        .summary-strip td { padding: 10px 11px; vertical-align: top; }
        .summary-label { display: block; color: #6B6D52; font-size: 7pt; font-weight: bold; letter-spacing: .6px; text-transform: uppercase; }
        .summary-value { display: block; margin-top: 3px; color: #4F5330; font-size: 10pt; font-weight: bold; }
        .section-title { margin: 20px 0 8px; padding-bottom: 6px; border-bottom: 1px solid #E5E0D5; color: #4F5330; font-size: 8pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .section-note { margin: -2px 0 8px; color: #6B6D52; font-size: 7.5pt; }
        .kpis { table-layout: fixed; }
        .kpis td { width: 50%; padding: 11px 12px 10px; border-bottom: 1px solid #E5E0D5; vertical-align: top; }
        .kpi-label { display: block; color: #6B6D52; font-size: 7.5pt; font-weight: bold; letter-spacing: .5px; text-transform: uppercase; }
        .kpi-value { display: block; margin-top: 5px; color: #1A1C1A; font-size: 15pt; font-weight: bold; }
        .kpi-note { display: block; margin-top: 3px; color: #6B6D52; font-size: 7.5pt; }
        .status-bar { height: 10px; margin: 0 0 7px; }
        .status-bar td { height: 10px; padding: 0; }
        .data { table-layout: fixed; }
        .data thead { display: table-header-group; }
        .data th { padding: 8px 7px; color: #4F5330; background: #F7F4EC; font-size: 7pt; font-weight: bold; text-align: left; text-transform: uppercase; }
        .data td { padding: 8px 7px; border-bottom: 1px solid #E5E0D5; color: #303225; font-size: 7.5pt; vertical-align: top; overflow-wrap: break-word; }
        .data tbody tr:nth-child(even) td { background: #FAF7F0; }
        .data tr { page-break-inside: avoid; }
        .numeric { font-family: "DejaVu Sans Mono", monospace; text-align: right!important; white-space: nowrap; }
        .reference { font-family: "DejaVu Sans Mono", monospace; white-space: nowrap; }
        .badge { display: inline-block; padding: 3px 7px; border: 1px solid; border-radius: 10px; font-size: 6.5pt; font-weight: bold; white-space: nowrap; }
        .data tfoot td { padding: 9px 7px; border-top: 1.5px solid #4F5330; border-bottom: 0; color: #4F5330; background: #F7F4EC; font-weight: bold; }
        .muted { color: #6B6D52; }
        .empty { padding: 12px!important; color: #6B6D52!important; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width:65%">
                <strong class="brand">FOTOOK</strong>
                <span class="report-title">Platform Summary Report</span>
                <span class="subtitle">All-time summary as of {{ $generatedAt->format('Y-m-d') }} · Prepared for {{ $admin->name }}</span>
            </td>
            <td class="meta" style="width:35%">
                <strong>REPORT #ADM-{{ $generatedAt->format('Ymd') }}</strong>
                Generated {{ $generatedAt->format('M j, Y · g:i A') }}<br>
                Currency: MYR
            </td>
        </tr>
    </table>

    <table class="summary-strip">
        <tr>
            <td style="width:34%"><span class="summary-label">Platform activity</span><strong class="summary-value">{{ number_format($stats['bookings']) }} bookings</strong></td>
            <td style="width:33%"><span class="summary-label">Payment held</span><strong class="summary-value">MYR {{ number_format((float) $stats['escrow'], 2) }}</strong></td>
            <td style="width:33%"><span class="summary-label">Needs review</span><strong class="summary-value">{{ number_format($stats['pending'] + $stats['complaints']) }} items</strong></td>
        </tr>
    </table>

    <h2 class="section-title">KPI Overview</h2>
    <table class="kpis">
        <colgroup><col style="width:50%"><col style="width:50%"></colgroup>
        <tr>
            <td><span class="kpi-label">Total users</span><strong class="kpi-value">{{ number_format($stats['users']) }}</strong><span class="kpi-note">All registered accounts</span></td>
            <td><span class="kpi-label">Verified photographers</span><strong class="kpi-value">{{ number_format($stats['verified']) }}</strong><span class="kpi-note">Approved and bookable</span></td>
        </tr>
        <tr>
            <td><span class="kpi-label">Pending verification</span><strong class="kpi-value">{{ number_format($stats['pending']) }}</strong><span class="kpi-note">Applications awaiting review</span></td>
            <td><span class="kpi-label">Open complaints</span><strong class="kpi-value">{{ number_format($stats['complaints']) }}</strong><span class="kpi-note">Cases needing admin action</span></td>
        </tr>
        <tr>
            <td><span class="kpi-label">Total payment held</span><strong class="kpi-value">MYR {{ number_format((float) $stats['escrow'], 2) }}</strong><span class="kpi-note">Held payments only</span></td>
            <td><span class="kpi-label">Platform revenue</span><strong class="kpi-value">MYR {{ number_format((float) $platformRevenue, 2) }}</strong><span class="kpi-note">Released platform fees</span></td>
        </tr>
        <tr>
            <td><span class="kpi-label">Released payouts</span><strong class="kpi-value">MYR {{ number_format((float) $releasedPayouts, 2) }}</strong><span class="kpi-note">Payments released to studios</span></td>
            <td></td>
        </tr>
    </table>

    <h2 class="section-title">Booking Breakdown</h2>
    <p class="section-note">Excluding unpaid and failed bookings. Percentages match the dashboard outcomes.</p>
    @php
        $outcomeTotal = array_sum($bookingOutcomes);
        $outcomeColors = [
            'Released / Completed' => '#0E3024',
            'Payment Held / Active' => '#3B6B8C',
            'Refunded / Cancelled' => '#C49A45',
            'Disputed / Complaint' => '#B5533C',
        ];
        $outcomeStyles = [
            'Released / Completed' => 'background:#E7EFEA;color:#0E3024;border-color:#C2D6CA',
            'Payment Held / Active' => 'background:#E8F0F5;color:#3B6B8C;border-color:#BDD2DF',
            'Refunded / Cancelled' => 'background:#F8F1E1;color:#7A5C1E;border-color:#E5D0A1',
            'Disputed / Complaint' => 'background:#F6E9E6;color:#B5533C;border-color:#E2C2BA',
        ];
    @endphp
    <table class="status-bar"><tr>
        @foreach ($bookingOutcomes as $outcome => $count)
            @if ($outcomeTotal > 0 && $count > 0)
                <td style="width:{{ number_format($count / $outcomeTotal * 100, 3, '.', '') }}%;background:{{ $outcomeColors[$outcome] }}"></td>
            @endif
        @endforeach
        @if ($outcomeTotal === 0)<td style="width:100%;background:#E5E0D5"></td>@endif
    </tr></table>
    <table class="data outcomes">
        <colgroup><col style="width:58%"><col style="width:21%"><col style="width:21%"></colgroup>
        <thead><tr><th>Outcome</th><th class="numeric">Count</th><th class="numeric">Share</th></tr></thead>
        <tbody>
            @foreach ($bookingOutcomes as $outcome => $count)
                <tr>
                    <td><span class="badge" style="{{ $outcomeStyles[$outcome] }}">{{ strtoupper($outcome) }}</span></td>
                    <td class="numeric">{{ number_format($count) }}</td>
                    <td class="numeric">{{ $outcomeTotal > 0 ? number_format($count / $outcomeTotal * 100, 1) : '0.0' }}%</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><td>TOTAL FUNDED BOOKINGS</td><td class="numeric">{{ number_format($outcomeTotal) }}</td><td class="numeric">{{ $outcomeTotal > 0 ? '100%' : '0%' }}</td></tr></tfoot>
    </table>

    <h2 class="section-title">Booking Details</h2>
    <table class="data">
        <colgroup><col style="width:17%"><col style="width:17%"><col style="width:19%"><col style="width:17%"><col style="width:16%"><col style="width:14%"></colgroup>
        <thead><tr><th>Booking ID</th><th>Customer</th><th>Photographer</th><th>Shoot date</th><th class="numeric">Amount (MYR)</th><th>Status</th></tr></thead>
        <tbody>
            @php
                $statusLabels = ['released' => 'RELEASED', 'held' => 'HELD', 'refunded' => 'REFUNDED', 'disputed' => 'DISPUTED', 'unpaid' => 'UNPAID'];
                $statusStyles = [
                    'released' => 'background:#E7EFEA;color:#0E3024;border-color:#C2D6CA',
                    'held' => 'background:#E8F0F5;color:#3B6B8C;border-color:#BDD2DF',
                    'refunded' => 'background:#F8F1E1;color:#7A5C1E;border-color:#E5D0A1',
                    'disputed' => 'background:#F6E9E6;color:#B5533C;border-color:#E2C2BA',
                    'unpaid' => 'background:#F6E9E6;color:#B5533C;border-color:#E2C2BA',
                ];
                $bookingTotal = $bookings->sum(fn ($booking) => (float) $booking->subtotal + (float) $booking->platform_fee);
            @endphp
            @forelse ($bookings as $booking)
                @php($status = in_array($booking->payment_status, ['pending', 'unpaid', 'failed'], true) ? 'unpaid' : $booking->payment_status)
                <tr>
                    <td class="reference">{{ $booking->reference }}</td>
                    <td>{{ $booking->customer?->name ?? 'Unavailable' }}</td>
                    <td>{{ $booking->photographer?->name ?? 'Unavailable' }}</td>
                    <td>{{ $booking->session_starts_at?->format('M j, Y g:i A') ?? '—' }}</td>
                    <td class="numeric">{{ number_format((float) $booking->subtotal + (float) $booking->platform_fee, 2) }}</td>
                    <td><span class="badge" style="{{ $statusStyles[$status] ?? $statusStyles['unpaid'] }}">{{ $statusLabels[$status] ?? strtoupper($status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No bookings recorded.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="4">TOTAL BOOKINGS · {{ number_format($bookings->count()) }}</td><td class="numeric">MYR {{ number_format((float) $bookingTotal, 2) }}</td><td></td></tr></tfoot>
    </table>
    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $color = [0.42, 0.43, 0.32];
            $line = [0.90, 0.88, 0.84];
            $pdf->line(42, 802, 553, 802, $line, 0.6);
            $pdf->page_text(42, 820, "FoTook · Confidential Report", $font, 7, $color);
            $pdf->page_text(220, 820, "Generated {{ $generatedAt->format('Y-m-d') }}", $font, 7, $color);
            $pdf->page_text(490, 820, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, 7, $color);
        }
    </script>
</body>
</html>
