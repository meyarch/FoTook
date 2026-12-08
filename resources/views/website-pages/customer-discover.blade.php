<form class="discovery-toolbar" method="GET" action="{{ route('customer.discover') }}">
    <input type="hidden" name="view" value="{{ request('view', 'photographers') }}">
    <label class="search-box"><span aria-hidden="true">⌕</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name, location, or style" aria-label="Search photographers"></label>
    <label class="field"><span>State (Malaysia)</span><select name="location"><option value="">All states</option>@foreach ([
        'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Penang', 'Perak', 'Perlis', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu', 'Kuala Lumpur', 'Putrajaya', 'Labuan'
    ] as $state)<option value="{{ $state }}" @selected(request('location') === $state)>{{ $state }}</option>@endforeach</select></label>
    <label class="field"><span>Style</span><select name="style"><option value="">Any style</option>@foreach (['Portraits', 'Events', 'Weddings', 'Editorial', 'Commercial'] as $style)<option @selected(request('style') === $style)>{{ $style }}</option>@endforeach</select></label>
    <label class="field"><span>Min price</span><input type="number" name="min_price" min="0" value="{{ request('min_price') }}" placeholder="0"></label>
    <label class="field"><span>Max price</span><input type="number" name="max_price" min="0" value="{{ request('max_price') }}" placeholder="Any"></label>
    <label class="field"><span>Min rating</span><select name="min_rating"><option value="">Any rating</option>@foreach([3,4,4.5] as $rating)<option value="{{ $rating }}" @selected((string)request('min_rating') === (string)$rating)>{{ $rating }}+</option>@endforeach</select></label>
    <label class="field"><span>Available on</span><input type="date" name="available_on" min="{{ now()->toDateString() }}" value="{{ request('available_on') }}"></label>
    <button class="button button-dark" type="submit">Search</button>
</form>
<div class="discovery-ai-actions"><details class="ai-match-panel"><summary class="button button-soft">✦ AI Match</summary><div class="ai-match-popover"><p>Upload a reference photo. FoTook matches subject, color, and visual style.</p><form data-ai-match method="POST" action="{{ route('customer.discover.match') }}" enctype="multipart/form-data" class="form-grid">@csrf<label class="field field-wide"><span>Reference image</span><input data-ai-reference type="file" name="reference_image" accept="image/jpeg,image/png,image/webp" required></label><div data-ai-detected hidden><strong>Detected subject: <span data-ai-subject></span></strong><label class="field"><span>Override subject (optional)</span><select name="subject_override"><option value="">Use detected subject</option>@foreach (\App\Services\SubjectClassifierService::SUBJECTS as $subject)<option>{{ $subject }}</option>@endforeach</select></label><strong>Detected vibe: <span data-ai-mood></span></strong><div data-ai-swatches class="ai-swatches"></div></div><button class="button button-dark" type="submit">Find matches</button><p data-ai-status class="ai-match-status" aria-live="polite"></p></form><div data-ai-results class="ai-match-results" aria-live="polite"></div></div></details></div>
<div class="filter-row"><span class="filter-label">{{ count($photographers) }} verified photographers</span><span class="results-count">Only approved, bookable profiles appear here.</span></div>
<nav class="discover-view-tabs" aria-label="Choose discovery view">
    <a href="{{ request()->fullUrlWithQuery(['view' => 'photographers']) }}" @if (request('view') !== 'portfolios') aria-current="page" @endif>Photographers</a>
    <a href="{{ request()->fullUrlWithQuery(['view' => 'portfolios']) }}" @if (request('view') === 'portfolios') aria-current="page" @endif>Portfolios</a>
</nav>
@if (count($photographers) === 0)
    <div class="empty-state"><strong>No verified photographers match those filters.</strong><span>Try changing the location, style, budget, or date.</span></div>
@elseif (request('view') === 'portfolios')
    @php($portfolioCount = collect($photographers)->sum(fn ($photographer) => $photographer['portfolioItems']->count()))
    @if ($portfolioCount > 0)
        <div class="discover-portfolio-grid">
            @foreach ($photographers as $photographer)
                @foreach ($photographer['portfolioItems'] as $portfolioItem)
                    <a class="discover-portfolio-card" href="{{ route('customer.photographer', ['photographer_id' => $photographer['id']]) }}#portfolio">
                        <span class="discover-portfolio-image"><img src="{{ $portfolioItem->image_url }}" alt="{{ $portfolioItem->title }}" loading="lazy"><span class="discover-portfolio-tint" aria-hidden="true"></span><span class="discover-portfolio-overlay"><strong>{{ $portfolioItem->title }}</strong><small>By {{ $photographer['name'] }}</small><small>{{ $portfolioItem->subject_label ?: 'Subject unavailable' }} · {{ $portfolioItem->mood_label ?: 'Mood unavailable' }}</small><span class="ai-swatches">@foreach($portfolioItem->color_profile['swatches'] ?? [] as $swatch)<i style="background:{{ $swatch['hex'] }}"></i>@endforeach</span></span></span>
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
            <article class="photographer-card"><a class="photographer-image" href="{{ $profileUrl }}" style="background-image:url('{{ str_starts_with($photographer['photo'], 'http') ? $photographer['photo'] : 'https://images.unsplash.com/'.$photographer['photo'].'?auto=format&fit=crop&w=900&q=82' }}')"><span class="verified-tag">✓ Verified</span></a><div class="photographer-card-body"><div class="card-title-row"><a href="{{ $profileUrl }}"><h2>{{ $photographer['name'] }}</h2></a><span class="rating">★ {{ $photographer['rating'] }}</span></div><p class="muted-line">{{ $photographer['place'] }} <span>·</span> {{ $photographer['style'] }}</p><div class="card-meta"><span>{{ $photographer['reviews'] }} reviews</span><strong>from {{ $photographer['price'] }}</strong></div><div class="card-actions"><a class="button button-outline" href="{{ $profileUrl }}">View photographer</a><a class="button button-dark" href="{{ $bookUrl }}">Book</a></div></div></article>
        @endforeach
    </div>
@endif
