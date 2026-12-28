@php
    $badgeStatus = match (str_replace([' ', '-'], '_', strtolower($status ?? ''))) {
        'held', 'in_escrow' => 'held',
        'released', 'completed', 'paid_out' => 'released',
        'refunded' => 'refunded',
        'disputed' => 'disputed',
        default => 'unpaid',
    };
@endphp
<span class="status payment-badge payment-badge-{{ $badgeStatus }} {{ $badgeClass ?? '' }}">{{ $label ?? ucfirst($status) }}</span>
