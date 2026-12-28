@if ($change === null)
    <span class="growth-badge is-neutral">No prior data</span>
@elseif ($change > 0)
    <span class="growth-badge is-positive">↗ +{{ number_format($change, 1) }}% vs last mo</span>
@elseif ($change < 0)
    <span class="growth-badge is-negative">↘ {{ number_format($change, 1) }}% vs last mo</span>
@else
    <span class="growth-badge is-neutral">Flat vs last mo</span>
@endif
