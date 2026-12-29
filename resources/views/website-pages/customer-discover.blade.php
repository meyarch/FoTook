<div class="discovery-control-row"><form class="discovery-toolbar" method="GET" action="{{ route('customer.discover') }}">
    <input type="hidden" name="view" value="{{ request('view', 'photographers') }}">
    <label class="search-box"><span aria-hidden="true">⌕</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name, location, or style" aria-label="Search photographers"></label>
    @php($activeFilterCount = collect([
        filled(trim((string) request('location'))) || (request()->filled('lat') && request()->filled('lng')),
        filled(trim((string) request('style'))), request()->filled('min_price'), request()->filled('max_price'),
        request()->filled('min_rating'), request()->filled('available_on'),
    ])->filter()->count())
    <details class="discovery-filters" data-discovery-filters>
        <summary class="button button-outline discovery-filters-trigger">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="9" cy="7" r="2" fill="currentColor"/><circle cx="15" cy="12" r="2" fill="currentColor"/><circle cx="10" cy="17" r="2" fill="currentColor"/></svg>
            Filters
            @if ($activeFilterCount > 0)<span class="discovery-filter-count" aria-label="{{ $activeFilterCount }} active filters">{{ $activeFilterCount }}</span>@endif
        </summary>
        <div class="discovery-filters-popover">
            <div class="discovery-filters-heading"><div><strong>Filter photographers</strong><span>Refine your search</span></div><button class="popover-close" type="button" data-discovery-filter-close aria-label="Close filters">×</button></div>
            <div class="discovery-filters-grid">
    @include('website-pages.partials.location-picker', [
        'locationMode' => 'discover',
        'locationValue' => request('location'),
        'latitudeValue' => request('lat'),
        'longitudeValue' => request('lng'),
    ])
    <label class="field"><span>Style</span><select name="style"><option value="">Any style</option>@foreach (['Portraits', 'Events', 'Weddings', 'Editorial', 'Commercial'] as $style)<option @selected(request('style') === $style)>{{ $style }}</option>@endforeach</select></label>
    <label class="field"><span>Min price</span><input type="number" name="min_price" min="0" value="{{ request('min_price') }}" placeholder="0"></label>
    <label class="field"><span>Max price</span><input type="number" name="max_price" min="0" value="{{ request('max_price') }}" placeholder="Any"></label>
    <label class="field"><span>Min rating</span><select name="min_rating"><option value="">Any rating</option>@foreach([3,4,4.5] as $rating)<option value="{{ $rating }}" @selected((string)request('min_rating') === (string)$rating)>{{ $rating }}+</option>@endforeach</select></label>
    <label class="field"><span>Available on</span><input type="date" name="available_on" min="{{ now()->toDateString() }}" value="{{ request('available_on') }}"></label>
            </div>
            <div class="discovery-filters-footer">
                <a class="button button-outline" href="{{ route('customer.discover', request()->except(['location', 'lat', 'lng', 'style', 'min_price', 'max_price', 'min_rating', 'available_on'])) }}">Clear filters</a>
                <button class="button button-dark" type="submit">Apply filters</button>
            </div>
        </div>
    </details>
    <button class="button button-dark" type="submit">Search</button>
</form>
<div class="discovery-ai-actions">
    <details class="ai-match-panel">
        <summary class="button button-ai-match">✦ AI Match</summary>
        <div class="ai-match-popover">
            <div class="ai-match-heading"><p>Upload a reference photo. FoTook matches subject, color, and visual style.</p><button class="popover-close" type="button" data-ai-match-close aria-label="Close AI Match">×</button></div>
            <p class="ai-match-filter-summary" data-ai-filter-summary hidden><span data-ai-filter-count></span> <a href="{{ route('customer.discover', request()->except(['location', 'lat', 'lng', 'style', 'min_price', 'max_price', 'min_rating', 'available_on'])) }}">Clear filters</a></p>
            <form data-ai-match method="POST" action="{{ route('customer.discover.match') }}" enctype="multipart/form-data" class="form-grid">
                @csrf
                <label class="field ai-match-upload">
                    <span>Reference image</span>
                    <span class="ai-match-file-row">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m-5 5 5-5 5 5"/><path d="M4 16v4h16v-4"/></svg>
                        <input data-ai-reference type="file" name="reference_image" accept="image/jpeg,image/png,image/webp" required>
                    </span>
                </label>
                <div data-ai-detected class="ai-match-detection" hidden>
                    <div class="ai-match-subject">
                        <strong>Detected subject: <span data-ai-subject></span></strong>
                        <label class="field"><span>Override subject (optional)</span><select name="subject_override"><option value="">Use detected subject</option>@foreach (\App\Services\SubjectClassifierService::SUBJECTS as $subject)<option>{{ $subject }}</option>@endforeach</select></label>
                    </div>
                    <div class="ai-match-vibe">
                        <strong>Detected vibe: <span data-ai-mood></span></strong>
                        <div data-ai-swatches class="ai-swatches"></div>
                    </div>
                </div>
                <button class="button button-dark ai-match-submit" type="submit" data-ai-submit>Find matches</button>
                <p data-ai-status class="ai-match-status" aria-live="polite"></p>
            </form>
            <div data-ai-results class="ai-match-results" aria-live="polite"></div>
        </div>
    </details>
</div></div>
<div class="filter-row"><span class="filter-label">{{ count($photographers) }} verified photographers</span><span class="results-count">Only approved, bookable profiles appear here.</span></div>
<nav class="discover-view-tabs" aria-label="Choose discovery view">
    <a href="{{ request()->fullUrlWithQuery(['view' => 'photographers']) }}" @if (request('view') !== 'portfolios') aria-current="page" @endif>Photographers</a>
    <a href="{{ request()->fullUrlWithQuery(['view' => 'portfolios']) }}" @if (request('view') === 'portfolios') aria-current="page" @endif>Portfolios</a>
</nav>
@if (count($photographers) === 0)
    <div class="empty-state"><strong>No verified photographers match those filters.</strong><span>Try changing the location, style, budget, or date.</span><a class="button button-outline" href="{{ route('customer.discover', request()->except(['location', 'lat', 'lng', 'style', 'min_price', 'max_price', 'min_rating', 'available_on'])) }}">Clear filters</a></div>
@elseif (request('view') === 'portfolios')
    @php($portfolioCount = collect($photographers)->sum(fn ($photographer) => $photographer['portfolioItems']->count()))
    @if ($portfolioCount > 0)
        <div class="discover-portfolio-grid">
            @foreach ($photographers as $photographer)
                @foreach ($photographer['portfolioItems'] as $portfolioItem)
                    <a class="discover-portfolio-card" href="{{ route('customer.photographer', ['photographer_id' => $photographer['id']]) }}#portfolio">
                        <span class="discover-portfolio-image"><img src="{{ $portfolioItem->image_url }}" alt="{{ $portfolioItem->title }}" loading="lazy" decoding="async"><span class="discover-portfolio-tint" aria-hidden="true"></span><span class="discover-portfolio-overlay"><strong>{{ $portfolioItem->title }}</strong><small>By {{ $photographer['name'] }}</small><small>{{ $portfolioItem->subject_label ?: 'Subject unavailable' }} · {{ $portfolioItem->mood_label ?: 'Mood unavailable' }}</small><span class="ai-swatches">@foreach($portfolioItem->color_profile['swatches'] ?? [] as $swatch)<i style="background:{{ $swatch['hex'] }}"></i>@endforeach</span></span></span>
                    </a>
                @endforeach
            @endforeach
        </div>
    @else
        <div class="empty-state"><strong>No portfolio work yet.</strong><span>Try another search or browse photographers instead.</span></div>
    @endif
@else
    <div class="photographer-grid">
        @foreach ($photographers as $photographer)
            @php($profileUrl = route('customer.photographer', ['photographer_id' => $photographer['id']]))
            @php($bookUrl = route('customer.book', ['photographer_id' => $photographer['id']]))
            <article class="photographer-card">
                <a class="photographer-image" href="{{ $profileUrl }}">
                    @if ($photographer['banner'])<img src="{{ $photographer['banner'] }}" alt="" loading="lazy" decoding="async">@endif
                    <span class="verified-tag">✓ Verified</span>
                </a>
                <div class="photographer-card-body">
                    <div class="photographer-card-identity">
                        @if ($photographer['avatar'])
                            <img class="photographer-card-avatar" src="{{ $photographer['avatar'] }}" alt="" loading="lazy" decoding="async">
                        @else
                            <span class="photographer-card-avatar photographer-card-avatar-fallback" aria-hidden="true">{{ collect(preg_split('/\s+/', trim($photographer['name'])))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
                        @endif
                        <div class="photographer-card-identity-copy">
                            <div class="card-title-row"><a href="{{ $profileUrl }}"><h2>{{ $photographer['name'] }}</h2></a><span class="rating">★ {{ $photographer['rating'] }}</span></div>
                            <p class="muted-line">{{ $photographer['place'] }} <span>·</span> {{ $photographer['style'] }}</p>
                        </div>
                    </div>
                    @if ($photographer['distance_km'] !== null)<p class="distance-badge">{{ number_format($photographer['distance_km'], 1) }} KM AWAY · COVERS {{ $photographer['coverage_radius_km'] }} KM</p>@endif
                    <div class="card-meta"><span>{{ $photographer['reviews'] }} reviews</span><strong>from {{ $photographer['price'] }}</strong></div>
                    <div class="card-actions"><a class="button button-outline" href="{{ $profileUrl }}">View photographer</a><a class="button button-dark" href="{{ $bookUrl }}">Book</a></div>
                </div>
            </article>
        @endforeach
    </div>
@endif
