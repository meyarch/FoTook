@php
    $fallbackImages = [
        'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=1400&q=85',
        'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=1200&q=85',
        'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=1400&q=85',
        'https://images.unsplash.com/photo-1542038784456-1ea8e935640e?auto=format&fit=crop&w=1400&q=85',
        'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1400&q=85',
        'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=1400&q=85',
    ];
    try {
        $landingItems = \App\Models\PortfolioItem::query()
            ->select(['id', 'photographer_id', 'image_url', 'category'])
            ->whereNotNull('image_url')
            ->whereHas('photographer', fn ($query) => $query->where('role', 'photographer')->where('status', 'active')
                ->whereHas('photographerProfile', fn ($profile) => $profile->whereIn('verification_status', ['approved', 'verified'])))
            ->latest('id')->limit(18)->get();
        $reviewQuery = \App\Models\Review::query()
            ->with([
                'customer:id,name',
                'photographer:id,name',
                'photographer.photographerProfile',
                'photographer.portfolioItems' => fn ($items) => $items->select(['id', 'photographer_id', 'image_url'])
                    ->whereNotNull('image_url')->where('image_url', '<>', '')->orderBy('sort_order')->orderBy('id'),
            ])
            ->whereNotNull('comment')->where('comment', '<>', '')
            ->whereHas('photographer', fn ($photographer) => $photographer->where('role', 'photographer')->where('status', 'active')
                ->whereRaw('LOWER(name) NOT IN (?, ?)', ['aisha rahman', 'mei lin'])
                ->whereHas('photographerProfile', fn ($profile) => $profile->whereIn('verification_status', ['approved', 'verified'])
                    ->whereRaw("LOWER(COALESCE(display_name, '')) NOT IN (?, ?)", ['aisha rahman', 'mei lin']))
                ->where(fn ($image) => $image->whereHas('portfolioItems', fn ($items) => $items->whereNotNull('image_url')->where('image_url', '<>', ''))
                    ->orWhereHas('photographerProfile', fn ($profile) => $profile->whereNotNull('banner_url')->where('banner_url', '<>', ''))));
        $landingReviews = (clone $reviewQuery)->whereRaw('LOWER(comment) NOT LIKE ?', ['demo review:%'])->latest('id')->limit(5)->get();
        if ($landingReviews->isEmpty()) {
            $landingReviews = (clone $reviewQuery)->latest('id')->limit(5)->get();
        }
    } catch (\Illuminate\Database\QueryException $exception) {
        report($exception);
        $landingItems = collect();
        $landingReviews = collect();
    }
    $heroImages = $landingItems->pluck('image_url')->unique()->values()->all();
    $heroImages = array_slice(array_values(array_unique([...$heroImages, ...$fallbackImages])), 0, 5);
    $reviews = $landingReviews->map(fn ($review) => [
        'quote' => $review->comment,
        'name' => $review->customer?->name ?? 'FoTook client',
        'image' => $review->photographer?->portfolioItems->first()?->image_url
            ?: $review->photographer?->photographerProfile?->banner_url,
    ])->values()->all();
    if (empty($reviews)) {
        $reviews = [
            ['quote' => 'A thoughtful way to find a photographer whose work feels like you.', 'name' => 'FoTook experience', 'image' => $fallbackImages[1]],
            ['quote' => 'Explore portfolios, compare styles, and find a time that works for your shoot.', 'name' => 'FoTook experience', 'image' => $fallbackImages[1]],
            ['quote' => 'From inspiration to a protected booking, keep your photography plans in one place.', 'name' => 'FoTook experience', 'image' => $fallbackImages[1]],
        ];
    }
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<style>
    .editorial-landing {
        --bone:#eee7d7;--cream:#f7f3ea;--line:#d8d0be;--olive:#4f5330;
        --deep:#3b3e23;--muted:#6b6d52;--orange:#e85d26;--orange-hover:#c94a19;
        --display:'Barlow Condensed',Impact,sans-serif;--sans:Inter,Arial,sans-serif;
        --mono:'Space Mono',monospace;--forest:var(--olive);--charcoal:var(--deep);
        --gold:var(--orange);--serif:var(--display);
        background:var(--bone);color:var(--olive);font-family:var(--sans);
    }
    .editorial-landing :focus-visible{outline:2px solid var(--orange);outline-offset:4px}
    .editorial-landing .editorial-header,.editorial-landing .editorial-footer{
        padding:18px clamp(20px,5vw,84px);background:var(--cream);color:var(--olive);
        border-bottom:1px solid var(--line);
    }
    .editorial-landing .editorial-brand{
        font:800 clamp(38px,4.5vw,68px)/.9 var(--display);
        letter-spacing:-.045em;text-transform:uppercase;color:var(--olive);
    }
    .editorial-landing .editorial-nav,.editorial-landing .lookbook-account{
        display:flex;align-items:center;flex-wrap:wrap;gap:clamp(12px,2vw,30px);
    }
    .editorial-landing .editorial-nav a,.editorial-landing .lookbook-account a,
    .editorial-landing .editorial-kicker,.editorial-landing .lookbook-label,
    .editorial-landing .editorial-feature-number,.editorial-landing .editorial-button,
    .editorial-landing .editorial-about-cta,.editorial-landing .editorial-join-link{
        font:700 11px/1.4 var(--mono);letter-spacing:.09em;text-transform:uppercase;
    }
    .editorial-landing .editorial-nav{margin-left:auto}
    .editorial-landing .editorial-nav a,.editorial-landing .lookbook-account a{padding:10px 0}
    .editorial-landing .lookbook-account .lookbook-signup{
        padding:11px 16px;border:1px solid var(--olive);background:var(--olive);color:#fff;
    }
    .editorial-landing .lookbook-signup:hover{background:var(--deep)}
    .editorial-landing .editorial-hero{min-height:150vh;min-height:150svh;padding:0}
    .editorial-landing .lookbook-stage{
        --hero-progress:0;position:sticky;top:0;height:100vh;height:100svh;
        display:flex;flex-direction:column;align-items:center;justify-content:center;
        overflow:hidden;isolation:isolate;padding:16px clamp(16px,4vw,64px);
    }
    .editorial-landing .lookbook-collage{
        position:relative;flex:none;width:min(100%,1000px);height:clamp(150px,35svh,390px);
        transform:translate3d(0,calc(-18svh * var(--hero-progress)),0);will-change:transform;
    }
    .editorial-landing .lookbook-photo{
        position:absolute;top:50%;left:50%;height:100%;aspect-ratio:4/5;overflow:hidden;
        border:1px solid var(--line);border-radius:clamp(9px,1.3vw,18px);background:var(--line);
        box-shadow:0 16px 34px rgba(59,62,35,.22);
        transform:translate(-50%,-50%) translate3d(calc(var(--offset) + var(--spread) * var(--hero-progress)),var(--y),0)
            rotate(calc(var(--angle) + var(--tilt) * var(--hero-progress))) scale(var(--scale));
        will-change:transform;
    }
    .editorial-landing .lookbook-photo img{display:block;width:100%;height:100%;object-fit:cover;object-position:top}
    .editorial-landing .lookbook-photo:nth-child(1){--offset:-145%;--spread:-75%;--y:12%;--angle:-3deg;--tilt:-13deg;--scale:.75;z-index:1}
    .editorial-landing .lookbook-photo:nth-child(2){--offset:-76%;--spread:-45%;--y:-5%;--angle:-1deg;--tilt:-8deg;--scale:.88;z-index:2}
    .editorial-landing .lookbook-photo:nth-child(3){--offset:0%;--spread:0%;--y:0%;--angle:0deg;--tilt:0deg;--scale:1;z-index:3}
    .editorial-landing .lookbook-photo:nth-child(4){--offset:76%;--spread:45%;--y:-5%;--angle:1deg;--tilt:8deg;--scale:.88;z-index:2}
    .editorial-landing .lookbook-photo:nth-child(5){--offset:145%;--spread:75%;--y:12%;--angle:3deg;--tilt:13deg;--scale:.75;z-index:1}
    .editorial-landing .lookbook-hero-copy{
        position:relative;z-index:4;flex:none;width:min(100%,1100px);padding:clamp(12px,3svh,32px) 0 0;text-align:center;
        transform:translate3d(0,calc(-14svh * var(--hero-progress)),0);will-change:transform;
    }
    .editorial-landing .lookbook-label,.editorial-landing .editorial-kicker{color:var(--muted)}
    .editorial-landing .lookbook-hero-copy h1{
        margin:10px 0 12px;font:800 clamp(42px,7.2vw,120px)/.9 var(--display);
        letter-spacing:-.045em;text-transform:uppercase;color:var(--olive);
    }
    .editorial-landing .lookbook-outline{color:transparent;-webkit-text-stroke:2px var(--olive)}
    .editorial-landing .lookbook-hero-copy p{
        max-width:560px;margin:0 auto 16px;color:var(--muted);font-size:clamp(15px,1.3vw,20px);line-height:1.5;
    }
    .editorial-landing .lookbook-actions{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:12px}
    .editorial-landing .lookbook-rule{
        position:relative;width:min(360px,75%);height:1px;margin:clamp(14px,2.5svh,26px) auto 0;background:var(--line);
    }
    .editorial-landing .lookbook-rule::before,.editorial-landing .lookbook-rule::after{
        content:'';position:absolute;top:50%;width:5px;height:5px;border-radius:50%;background:var(--orange);transform:translateY(-50%);
    }
    .editorial-landing .lookbook-rule::before{left:0}
    .editorial-landing .lookbook-rule::after{right:0}
    .editorial-landing .lookbook-primary,.editorial-landing .editorial-button,
    .editorial-landing .editorial-about-cta{
        display:inline-flex;align-items:center;justify-content:center;gap:14px;padding:16px 20px;
        border:1px solid var(--orange);background:var(--orange);color:#fff!important;
        font:700 12px/1.4 var(--mono);letter-spacing:.06em;text-transform:uppercase;
        transition:background .18s ease,border-color .18s ease;
    }
    .editorial-landing .lookbook-primary:hover,.editorial-landing .editorial-button:hover,
    .editorial-landing .editorial-about-cta:hover{background:var(--orange-hover);border-color:var(--orange-hover)}
    .editorial-landing .lookbook-secondary,.editorial-landing .editorial-join-link{
        color:var(--olive);font:700 11px/1.4 var(--mono);letter-spacing:.07em;text-transform:uppercase;
    }
    .editorial-landing .lookbook-secondary:hover,.editorial-landing .editorial-join-link:hover{color:var(--orange-hover)}
    .editorial-landing .lookbook-showcase{min-width:0;border:1px solid var(--line);background:var(--cream)}
    .editorial-landing .lookbook-cover{position:relative;height:clamp(320px,38vw,650px);overflow:hidden;background:var(--line)}
    .editorial-landing .lookbook-cover img,.editorial-landing .lookbook-thumbs img{
        display:block;width:100%;height:100%;object-fit:cover;
    }
    .editorial-landing .lookbook-cover-label{
        position:absolute;bottom:12px;left:12px;padding:8px 10px;background:var(--cream);
        color:var(--olive);font:700 10px/1.3 var(--mono);letter-spacing:.1em;text-transform:uppercase;
    }
    .editorial-landing .lookbook-thumbs{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1px;background:var(--line);border-top:1px solid var(--line)}
    .editorial-landing .lookbook-thumbs figure{margin:0;min-width:0;background:var(--cream)}
    .editorial-landing .lookbook-thumbs img{height:clamp(62px,8vw,120px)}
    .editorial-landing .lookbook-thumbs figcaption{padding:6px 8px;color:var(--muted);font:400 9px var(--mono);letter-spacing:.08em;text-transform:uppercase}
    .editorial-landing .editorial-about,.editorial-landing .editorial-portfolio{
        padding:clamp(48px,7vw,110px) clamp(20px,5vw,84px);background:var(--cream);
        color:var(--olive);border-top:1px solid var(--line);
    }
    .editorial-landing .editorial-about-layout{gap:clamp(28px,6vw,100px)}
    .editorial-landing h2,.editorial-landing h3{
        font-family:var(--display);font-weight:700;color:var(--olive);letter-spacing:-.035em;
    }
    .editorial-landing .editorial-about h2{max-width:15ch;font-size:clamp(42px,5.5vw,88px);line-height:.95;text-transform:uppercase}
    .editorial-landing .editorial-about-intro>p,.editorial-landing .editorial-feature p,
    .editorial-landing .editorial-portfolio-heading p{color:var(--muted)}
    .editorial-landing .editorial-features,.editorial-landing .editorial-feature{border-color:var(--line)}
    .editorial-landing .editorial-feature h3,.editorial-landing .editorial-feature-number{color:var(--olive)}
    .editorial-landing .editorial-feature:hover h3,.editorial-landing .editorial-feature:hover .editorial-feature-number{color:var(--orange-hover)}
    .editorial-landing .editorial-reviews{background:var(--deep);color:#fff}
    .editorial-landing .editorial-quote footer{color:var(--cream)}
    .editorial-landing .editorial-about-cta span{color:inherit}
    .editorial-landing .editorial-review-shade{background:linear-gradient(90deg,rgba(44,47,24,.96),rgba(44,47,24,.72) 40%,rgba(44,47,24,.12) 80%)}
    .editorial-landing .editorial-review-content h2,.editorial-landing .editorial-review-content .editorial-kicker{color:var(--cream)}
    .editorial-landing .editorial-review-controls button{border-color:var(--cream);color:var(--cream)}
    .editorial-landing .editorial-portfolio{background:var(--bone)}
    .editorial-landing .editorial-portfolio-heading::after{background:var(--orange)}
    .editorial-landing .editorial-mosaic{gap:8px}
    .editorial-landing .editorial-tile{border:1px solid var(--line);background:var(--line)}
    .editorial-landing .editorial-button-light{background:var(--orange);border-color:var(--orange)}
    .editorial-landing .editorial-footer{border-top:1px solid var(--line);border-bottom:0}
    .editorial-landing .editorial-footer>span{color:var(--muted);font:400 11px var(--mono)}
    @media(max-width:900px){
        .editorial-landing .editorial-header{flex-wrap:wrap;flex-direction:row}
        .editorial-landing .editorial-nav{margin-left:0}
    }
    @media(max-width:768px){
        .editorial-landing .editorial-header{display:grid;grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"brand account" "nav nav";align-items:center;gap:10px 14px;padding-block:12px}
        .editorial-landing .editorial-brand{grid-area:brand;font-size:clamp(34px,9vw,48px)}
        .editorial-landing .editorial-nav{grid-area:nav;justify-content:center;gap:clamp(16px,5vw,28px)}
        .editorial-landing .lookbook-account{grid-area:account;justify-self:end;gap:10px}
        .editorial-landing .editorial-nav a,.editorial-landing .lookbook-account a{padding:7px 0;font-size:10px}
        .editorial-landing .lookbook-account .lookbook-signup{padding:8px 10px}
    }
    @media(max-width:560px){
        .editorial-landing .editorial-header{gap:12px}
        .editorial-landing .editorial-nav,.editorial-landing .lookbook-account{gap:12px}
        .editorial-landing .editorial-hero{min-height:140vh;min-height:140svh}
        .editorial-landing .lookbook-collage{height:clamp(125px,27svh,260px)}
        .editorial-landing .lookbook-photo:nth-child(1),.editorial-landing .lookbook-photo:nth-child(5){display:none}
        .editorial-landing .lookbook-photo:nth-child(2){--offset:-72%;--spread:-30%}
        .editorial-landing .lookbook-photo:nth-child(4){--offset:72%;--spread:30%}
        .editorial-landing .lookbook-hero-copy h1{font-size:clamp(42px,10.5vw,68px)}
        .editorial-landing .lookbook-outline{display:block;-webkit-text-stroke:1.5px var(--olive)}
    }
    @media(prefers-reduced-motion:reduce){
        .editorial-landing *{animation-duration:.01ms!important;transition-duration:.01ms!important}
        .editorial-landing .editorial-hero{min-height:0}
        .editorial-landing .lookbook-stage{position:relative;height:auto;min-height:0;padding-block:clamp(28px,5vw,72px)}
        .editorial-landing .lookbook-collage,.editorial-landing .lookbook-photo,.editorial-landing .lookbook-hero-copy{will-change:auto}
    }
</style>
<div class="editorial-landing" data-landing>
    <a class="editorial-skip" href="#landing-main">Skip to content</a>
    <header class="editorial-header">
        <a class="editorial-brand" href="{{ route('home') }}">FoTook</a>
        <nav class="editorial-nav" aria-label="Main navigation">
            <a href="#about">About</a>
            <a href="#portfolio">Portfolio</a>
            <a href="{{ route('customer.discover') }}">Discover</a>
        </nav>
        <div class="lookbook-account">
            <a href="{{ route('login') }}">Log in</a>
            <a class="lookbook-signup" href="{{ route('register') }}">Sign up</a>
        </div>
    </header>
    <main id="landing-main">
        <section class="editorial-hero" aria-label="FoTook photography showcase">
            <div class="lookbook-stage" data-scroll-hero>
                <div class="lookbook-collage" aria-hidden="true">
                    @foreach ([1, 2, 0, 3, 4] as $frame)
                        <div class="lookbook-photo">
                            <img src="{{ $heroImages[$frame] }}" alt="" @if ($frame === 0) fetchpriority="high" @else loading="eager" @endif decoding="async">
                        </div>
                    @endforeach
                </div>
                <div class="lookbook-hero-copy">
                    <span class="lookbook-label">FoTook photography marketplace</span>
                    <h1>Find your <span class="lookbook-outline">photographer.</span></h1>
                    <p>Discover verified photographers, explore their work, and book a session that fits your vision.</p>
                    <div class="lookbook-actions">
                        <a class="lookbook-primary" href="{{ route('customer.discover') }}">Find a Photographer <span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
                        <a class="lookbook-secondary" href="{{ route('register', ['role' => 'photographer']) }}">Join as a Photographer <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>
                    </div>
                    <div class="lookbook-rule" aria-hidden="true"></div>
                </div>
            </div>
        </section>
        <section class="editorial-about" id="about" aria-labelledby="about-title">
            <div class="editorial-about-layout">
                <div class="editorial-about-intro" data-reveal>
                    <span class="editorial-kicker">About FoTook</span>
                    <h2 id="about-title">Find the photographer who shoots your vibe.</h2>
                    <p>Drop a photo you love and let FoTook match you with verified photographers who shoot that exact style, color, and mood. No endless scrolling, just easy booking.</p>
                </div>
                <div class="editorial-features">
                    @foreach ([
                        ['01', 'AI Match', 'Upload a reference photo to discover photographers by subject, color, and mood.'],
                        ['02', 'Verified Talent', 'Explore curated portfolios from verified photographers matching your vision.'],
                        ['03', 'Escrow Payment', 'Your payment is held securely in escrow and only released after your session is completed.'],
                        ['04', 'Booking Protection', 'Three-day acceptance window with automatic refunds for peace of mind.'],
                        ['05', 'Location-Based Discovery', 'Find verified photographers by city, map pin, and coverage radius across Malaysia.'],
                        ['06', 'Live Stage Tracking', 'Track confirmation, shoot day, editing, delivery links, and payment receipts in one place.'],
                    ] as [$number, $heading, $description])
                        <article class="editorial-feature" data-reveal>
                            <span class="editorial-feature-number">{{ $number }}</span>
                            <h3>{{ $heading }}</h3><p>{{ $description }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
        <section class="editorial-reviews" aria-labelledby="reviews-title" data-reviews>
            <img class="editorial-review-image" src="{{ $reviews[0]['image'] }}" alt="" loading="lazy" decoding="async">
            <div class="editorial-review-shade"></div>
            <div class="editorial-review-content" data-reveal>
                <span class="editorial-kicker">The FoTook community</span>
                <h2 id="reviews-title">Client Reviews</h2>
                <div class="editorial-quote" aria-live="off" aria-atomic="true">
                    <blockquote><p>{{ $reviews[0]['quote'] }}</p><footer>— {{ $reviews[0]['name'] }}</footer></blockquote>
                </div>
                <div class="editorial-review-controls">
                    <button type="button" data-review-prev aria-label="Previous review"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
                    <button type="button" data-review-next aria-label="Next review"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                </div>
            </div>
            <script type="application/json" data-review-data>@json($reviews)</script>
        </section>
        <section class="editorial-portfolio" id="portfolio" aria-labelledby="portfolio-title">
            <div class="editorial-portfolio-heading" data-reveal>
                <h2 id="portfolio-title">Portfolio</h2>
                <p>A selection of photography from the FoTook community.</p>
            </div>
            <div class="editorial-mosaic">
                @if ($landingItems->isNotEmpty())
                    @foreach ($landingItems->take(12) as $item)
                        <a class="editorial-tile" data-reveal href="{{ route('customer.photographer', ['photographer_id' => $item->photographer_id]) }}" aria-label="Explore {{ $item->category ?: 'photography' }} portfolio">
                            <img src="{{ $item->image_url }}" alt="{{ $item->category ?: 'Portfolio photograph' }}" loading="lazy" decoding="async">
                        </a>
                    @endforeach
                @else
                    @foreach ($fallbackImages as $image)
                        <a class="editorial-tile" data-reveal href="{{ route('customer.discover') }}" aria-label="Discover photographers">
                            <img src="{{ $image }}" alt="" loading="lazy" decoding="async">
                        </a>
                    @endforeach
                @endif
            </div>
            <a class="editorial-button editorial-button-light" href="{{ route('customer.discover') }}">Explore all photographers <span aria-hidden="true"><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
        </section>
    </main>
    <footer class="editorial-footer">
        <a class="editorial-brand" href="{{ route('home') }}">FoTook</a>
        <span>© {{ now()->year }} FoTook</span>
    </footer>
</div>
<script>
    document.querySelectorAll('[data-scroll-hero]').forEach((stage) => {
        const hero = stage.closest('.editorial-hero');
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let frame = 0;

        const update = () => {
            frame = 0;
            const distance = hero.offsetHeight - stage.offsetHeight;
            const progress = motion.matches || distance <= 0
                ? 0
                : Math.min(1, Math.max(0, -hero.getBoundingClientRect().top / distance));
            stage.style.setProperty('--hero-progress', progress);
        };
        const schedule = () => {
            if (!frame) frame = window.requestAnimationFrame(update);
        };

        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule);
        motion.addEventListener('change', schedule);
        schedule();
    });
</script>
