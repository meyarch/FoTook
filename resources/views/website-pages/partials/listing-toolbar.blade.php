<form class="listing-toolbar" method="GET" action="{{ route($listingRoute) }}">
    @if (isset($listingTab))<input type="hidden" name="tab" value="{{ $listingTab }}">@endif
    @if ($listing['searchPlaceholder'])
        <label class="listing-search">
            <span>Search</span>
            <span class="search-box"><span aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $listing['filters']['search'] }}" placeholder="{{ $listing['searchPlaceholder'] }}"></span>
        </label>
    @endif
    @foreach ($listing['filterOptions'] as $name => $filter)
        <label class="field">
            <span>{{ $filter['label'] }}</span>
            <select name="{{ $name }}">
                @foreach ($filter['options'] as $value => $label)
                    <option value="{{ $value }}" @selected($listing['filters'][$name] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
    <label class="field">
        <span>Sort by</span>
        <select name="sort">
            @foreach ($listing['sortOptions'] as $value => $label)
                <option value="{{ $value }}" @selected($listing['filters']['sort'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <button class="button button-dark" type="submit">Apply</button>
    @if ($listing['active'])
        <a class="text-link" href="{{ route($listingRoute, $listingResetParameters ?? []) }}">Reset filters</a>
    @endif
</form>
