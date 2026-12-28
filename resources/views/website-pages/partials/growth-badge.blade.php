@if ($change === null)
    <span class="growth-badge is-neutral">No prior data</span>
@elseif ($change > 0)
    <span class="growth-badge is-positive"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg> +{{ number_format($change, 1) }}% vs last mo</span>
@elseif ($change < 0)
    <span class="growth-badge is-negative">↘ {{ number_format($change, 1) }}% vs last mo</span>
@else
    <span class="growth-badge is-neutral">Flat vs last mo</span>
@endif
