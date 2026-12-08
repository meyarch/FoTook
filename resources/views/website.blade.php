<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFDF3">
    <title>{{ $title }} · FoTook</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-body {{ $role ? 'has-sidebar' : 'public-page' }}">
@if (!$role)
    @if ($page === 'landing')
        <div class="landing-page">
            <header class="landing-header">
                <a class="landing-wordmark" href="{{ route('home') }}"><img src="{{ asset('images/fotook-mark.svg') }}" alt="" width="32" height="32"><span>FoTook</span></a>
                <nav class="landing-nav" aria-label="Main navigation">
                    <a href="#featured-portfolios">Portfolios</a>
                    <a href="{{ route('customer.discover') }}">Discover</a>
                    <a class="landing-nav-login" href="{{ route('login') }}">Log in</a>
                    <a class="landing-nav-cta" href="{{ route('register') }}">Sign up <span aria-hidden="true">↗</span></a>
                </nav>
            </header>
            <main>
                <section class="landing-hero" aria-labelledby="landing-title">
                    <h1 id="landing-title"><span class="landing-reveal landing-reveal-one">Premium<span class="landing-desktop-space"> </span><br class="landing-mobile-break">Photographers</span><span class="landing-reveal landing-reveal-two">at Your Service</span></h1>
                    <p class="landing-reveal landing-reveal-three">Discover and book talented photographers for your next portrait, editorial, or commercial project.</p>
                    <a class="landing-hero-link" href="{{ route('customer.discover') }}">Find your photographer <span aria-hidden="true">↗</span></a>
                    <a class="landing-photographer-link" href="{{ route('register', ['role' => 'photographer']) }}">Join as a photographer <span aria-hidden="true">↗</span></a>
                </section>
                <section class="landing-marquee" aria-label="Featured photographers">
                    <div class="landing-marquee-viewport">
                        <div class="landing-marquee-track">
                            @foreach ([['photo-1534528741775-53994a69daeb', 'Elena V.', 'Editorial'], ['photo-1507003211169-0a1dd7228f2d', 'Julian Mars', 'Landscape'], ['photo-1494790108377-be9c29b29330', 'Sarah J.', 'Portrait'], ['photo-1506794778202-cad84cf45f1d', 'Marcus Kent', 'Street']] as [$photo, $name, $style])
                                <a class="landing-photo-card" href="{{ route('customer.photographer') }}">
                                    <img src="https://images.unsplash.com/{{ $photo }}?auto=format&amp;fit=crop&amp;q=80&amp;w=800" alt="{{ $name }}, {{ strtolower($style) }} photographer" loading="lazy">
                                    <span class="landing-photo-caption"><span>{{ $style }}</span><strong>{{ $name }}</strong></span>
                                </a>
                            @endforeach
                            @foreach ([['photo-1534528741775-53994a69daeb', 'Elena V.', 'Editorial'], ['photo-1507003211169-0a1dd7228f2d', 'Julian Mars', 'Landscape'], ['photo-1494790108377-be9c29b29330', 'Sarah J.', 'Portrait'], ['photo-1506794778202-cad84cf45f1d', 'Marcus Kent', 'Street']] as [$photo, $name, $style])
                                <div class="landing-photo-card" aria-hidden="true">
                                    <img src="https://images.unsplash.com/{{ $photo }}?auto=format&amp;fit=crop&amp;q=80&amp;w=800" alt="" loading="lazy">
                                    <span class="landing-photo-caption"><span>{{ $style }}</span><strong>{{ $name }}</strong></span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
                <section class="landing-portfolios" id="featured-portfolios">
                    <div class="landing-section-heading">
                        <h2>Featured Portfolios</h2>
                        <span>Curated selection <span aria-hidden="true">/</span> 2026</span>
                    </div>
                    <div class="landing-project-grid">
                        <a class="landing-project-card" href="{{ route('customer.discover') }}">
                            <span class="landing-project-image"><img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&amp;fit=crop&amp;q=80&amp;w=1200" alt="Sculptural modern architecture" loading="lazy"><span class="landing-project-arrow" aria-hidden="true">↗</span></span>
                            <span class="landing-project-meta"><span><strong>Concrete Silhouettes</strong><small>Architecture / Modernist</small></span><span class="landing-project-price">Est. $2.4k</span></span>
                        </a>
                        <a class="landing-project-card" href="{{ route('customer.discover') }}">
                            <span class="landing-project-image"><img src="https://images.unsplash.com/photo-1542038784456-1ea8e935640e?auto=format&amp;fit=crop&amp;q=80&amp;w=1200" alt="A quiet landscape portfolio" loading="lazy"><span class="landing-project-arrow" aria-hidden="true">↗</span></span>
                            <span class="landing-project-meta"><span><strong>Nordic Isolation</strong><small>Landscape / Wilderness</small></span><span class="landing-project-price">Est. $1.8k</span></span>
                        </a>
                    </div>
                    <a class="landing-explore-link" href="{{ route('customer.discover') }}"><span>See all portfolios</span><span aria-hidden="true">＋</span></a>
                </section>
            </main>
            <footer class="landing-footer">
                <div class="landing-footer-main">
                    <div class="landing-footer-brand"><a href="{{ route('home') }}">Fotook.</a><p>A thoughtful place to discover creative talent and book photography for the moments that matter.</p></div>
                    <div><h2>Explore</h2><a href="{{ route('customer.discover') }}">Photographers</a><a href="{{ route('register') }}">Create an account</a></div>
                    <div><h2>For creatives</h2><a href="{{ route('photographer.dashboard') }}">Open your studio</a><a href="{{ route('login') }}">Log in</a></div>
                </div>
                <div class="landing-footer-bottom"><span>© {{ now()->year }} FoTook</span><span>Beautiful work, thoughtfully booked.</span></div>
            </footer>
        </div>
    @else
        <main class="auth-layout">
            <a class="brand brand-light auth-brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/fotook-mark.svg') }}" alt=""><span>FoTook</span></a>
            <section class="auth-card">
                <a class="back-link" href="{{ route('home') }}">← <span>Back to home</span></a>
                <div class="auth-heading"><span class="eyebrow">{{ $page === 'login' ? 'Good to see you again' : 'A little more room for good work' }}</span><h1>{{ $page === 'login' ? 'Welcome back' : 'Create your account' }}</h1><p>{{ $page === 'login' ? 'Sign in to your FoTook account.' : 'Join a community made for thoughtful photography.' }}</p></div>
                <div class="auth-switch"><a class="{{ $page === 'login' ? 'selected' : '' }}" href="{{ route('login') }}">Log in</a><a class="{{ $page === 'register' ? 'selected' : '' }}" href="{{ route('register') }}">Create account</a></div>
                <form class="form-stack" method="POST" action="{{ $page === 'login' ? route('login.submit') : route('register.submit') }}">
                    @csrf
                    @if ($errors->any())<p class="form-message" role="alert">{{ $errors->first() }}</p>@endif
                    @if ($page === 'register')<label class="field"><span>Full name</span><input type="text" name="name" placeholder="Your name" autocomplete="name" required></label>@endif
                    <label class="field"><span>Email address</span><input type="email" name="email" placeholder="you@example.com" autocomplete="email" required></label>
                    <label class="field"><span>Password</span><input type="password" name="password" placeholder="At least 8 characters" autocomplete="{{ $page === 'login' ? 'current-password' : 'new-password' }}" minlength="8" required></label>
                    @if ($page === 'register')<label class="field"><span>I’m joining as</span><select name="role"><option value="customer" @selected(old('role', $registrationRole ?? 'customer') === 'customer')>Customer</option><option value="photographer" @selected(old('role', $registrationRole ?? 'customer') === 'photographer')>Photographer</option></select></label>@endif
                    <button class="button button-dark button-full" type="submit">{{ $page === 'login' ? 'Log in' : 'Create account' }} <span>↗</span></button>
                    <p class="form-message" data-form-message role="status"></p>
                </form>
                @if ($page === 'login')<p class="prototype-note">Test accounts use the credentials provided with this setup.</p>@endif
            </section>
            <aside class="auth-aside"><div class="auth-aside-photo"></div><div class="auth-aside-caption"><span>FoTook Journal · No. 08</span><strong>There’s a story in every frame.</strong></div></aside>
        </main>
    @endif
@else
    <div class="app-shell">
        <aside class="sidebar {{ in_array($role, ['Customer', 'Photographer'], true) ? 'sidebar-blue' : '' }}" aria-label="{{ $role }} navigation">
            <a class="brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/fotook-mark.svg') }}" alt=""><span>FoTook</span></a>
            <div class="sidebar-context"><span class="context-label">YOUR SPACE</span><span class="context-name">{{ $role }} portal</span></div>
            <nav class="side-nav" aria-label="Main navigation">
                @foreach ($navigation as $item)
                    <a class="side-link {{ $active === $item['key'] ? 'active' : '' }}" href="{{ url($item['url']) }}" @if ($active === $item['key']) aria-current="page" @endif><span class="side-icon" aria-hidden="true">{{ $item['icon'] }}</span><span>{{ $item['label'] }}</span>@if ($item['key'] === 'requests' && $role === 'Photographer')<span class="nav-count">3</span>@endif</a>
                @endforeach
            </nav>
            <a class="sidebar-help" href="mailto:support@fotook.com"><span class="help-bubble">?</span><span><strong>Need a hand?</strong><small>Contact support</small></span><span class="help-arrow">↗</span></a>
            <div class="sidebar-user">@if(auth()->user()->avatar_url)<img class="user-avatar profile-avatar-image" src="{{ auth()->user()->avatar_url }}" alt="">@else<span class="user-avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>@endif<span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ $role }}</small></span></div>
        </aside>
        <main class="workspace">
            <header class="topbar"><div class="breadcrumbs"><span>FoTook</span><i>/</i><strong>{{ $title }}</strong></div><div class="topbar-right"><span class="preview-pill"><i></i> Live account data</span><span class="top-icon" aria-hidden="true">♧</span>@if(auth()->user()->avatar_url)<img class="top-avatar profile-avatar-image" src="{{ auth()->user()->avatar_url }}" alt="">@else<span class="top-avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>@endif</div></header>
            <div class="page-wrap">
                @if (session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="notice" role="alert">{{ $errors->first() }}</div>@endif
                <div class="page-heading"><div><span class="eyebrow">{{ $role }} workspace</span><h1>{{ $title }}</h1><p>{{ match ($page) { 'customer-discover' => 'Find a photographer whose work feels like you.', 'photographer-dashboard' => 'A clear view of your work, bookings, and next steps.', 'admin-dashboard' => 'A thoughtful overview of the FoTook community.', default => 'Your FoTook workspace, all in one place.' } }}</p></div>@if ($page === 'photographer-portfolio')<a class="button button-dark" href="#portfolio-upload">＋ Upload photos</a>@elseif ($page === 'photographer-packages')<button class="button button-dark" type="button" data-package-dialog-open="package-create-dialog">＋ Add package</button>@elseif ($page === 'customer-complaints')<a class="button button-dark" href="{{ url('/customer/complaint/new') }}">＋ File a complaint</a>@elseif ($page === 'photographer-dashboard')<a class="button button-dark" href="{{ url('/photographer/requests') }}">View requests <span>↗</span></a>@endif</div>
                @switch($page)
                    @case('customer-discover')
                        @include('website-pages.customer-discover')
                        @break

                    @case('customer-photographer')
                        @include('website-pages.customer-photographer')
                        @break

                    @case('customer-book')
                        @include('website-pages.customer-book')
                        @break

                    @case('customer-payment')
                        @include('website-pages.customer-payment')
                        @break

                    @case('customer-bookings')
                        @include('website-pages.customer-bookings')
                        @break

                    @case('customer-complaints')
                        @include('website-pages.customer-complaints')
                        @break

                    @case('customer-complaint-new')
                        @include('website-pages.customer-complaint-new')
                        @break

                    @case('customer-profile')
                        @include('website-pages.customer-profile')
                        @break

                    @case('photographer-dashboard')
                        @include('website-pages.photographer-dashboard')
                        @break

                    @case('photographer-requests')
                        @include('website-pages.photographer-requests')
                        @break

                    @case('photographer-bookings')
                        @include('website-pages.photographer-bookings')
                        @break

                    @case('photographer-portfolio')
                        @include('website-pages.photographer-portfolio')
                        @break

                    @case('photographer-packages')
                        @include('website-pages.photographer-packages')
                        @break

                    @case('photographer-availability')
                        @include('website-pages.photographer-availability')
                        @break

                    @case('photographer-reviews')
                        @include('website-pages.photographer-reviews')
                        @break

                    @case('photographer-profile')
                        @include('website-pages.photographer-profile')
                        @break

                    @case('admin-dashboard')
                        @include('website-pages.admin-dashboard')
                        @break

                    @case('admin-accounts')
                        @include('website-pages.admin-accounts')
                        @break

                    @case('admin-verify')
                        @include('website-pages.admin-verify')
                        @break

                    @case('admin-bookings')
                        @include('website-pages.admin-bookings')
                        @break

                    @case('admin-complaints')
                        @include('website-pages.admin-complaints')
                        @break
                @endswitch
            </div>
            <footer class="workspace-footer"><span>© 2026 FoTook</span><span>Account workspace · <a href="{{ route('home') }}">Back to public site</a></span><form method="POST" action="{{ route('logout') }}">@csrf<button class="text-link" type="submit">Log out</button></form></footer>
        </main>
    </div>
@endif
</body>
</html>
