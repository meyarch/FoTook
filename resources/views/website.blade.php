<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4F5330">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · FoTook</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&amp;family=Inter:wght@400;500;600;700&amp;family=Space+Mono:wght@400;700&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-body {{ $role ? 'has-sidebar' : 'public-page' }} {{ $role === 'Customer' ? 'role-customer' : '' }}">
@if (!$role)
    @if ($page === 'landing')
        @include('website-pages.landing')
    @else
        <main class="auth-layout">
            <a class="brand auth-brand auth-wordmark" href="{{ route('home') }}"><span>FoTook</span></a>
            <section class="auth-card">
                <a class="back-link" href="{{ route('home') }}"><svg class="link-arrow" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h11"/></svg> <span>Back to home</span></a>
                <div class="auth-heading"><span class="eyebrow">{{ $page === 'login' ? 'Good to see you again' : 'A little more room for good work' }}</span><h1>{{ $page === 'login' ? 'Welcome back' : 'Create your account' }}</h1><p>{{ $page === 'login' ? 'Sign in to your FoTook account.' : 'Join a community made for thoughtful photography.' }}</p></div>
                <div class="auth-switch"><a class="{{ $page === 'login' ? 'selected' : '' }}" href="{{ route('login') }}">Log in</a><a class="{{ $page === 'register' ? 'selected' : '' }}" href="{{ route('register') }}">Create account</a></div>
                <form class="form-stack" method="POST" action="{{ $page === 'login' ? route('login.submit') : route('register.submit') }}">
    @csrf
    @if ($errors->any())<p class="form-message" role="alert">{{ $errors->first() }}</p>@endif
    @if ($page === 'register')
        <label class="field"><span>Full name</span><input type="text" name="name" value="{{ old('name') }}" placeholder="Your name" autocomplete="name" required></label>
    @endif
    <label class="field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required></label>
    @if ($page === 'register')
        <label class="field"><span>Phone number</span><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="012-345 6789" autocomplete="tel" required></label>
    @endif
    <label class="field"><span>Password</span><input type="password" name="password" placeholder="At least 8 characters" autocomplete="{{ $page === 'login' ? 'current-password' : 'new-password' }}" minlength="8" required></label>
    @if ($page === 'register')
    <label class="field"><span>Confirm password</span><input type="password" name="password_confirmation" placeholder="At least 8 characters" autocomplete="new-password" minlength="8" required></label>
@endif

@if ($page === 'login')
    <div style="text-align: right; margin-top: -6px;">
        <a href="{{ route('password.request') }}" style="font-size: 13px; color: #5C5F5B; text-decoration: none;">
            Forgot password?
        </a>
    </div>
@endif
    @if ($page === 'register')
        <label class="field"><span>I’m joining as</span><select name="role" data-registration-role><option value="customer" @selected(old('role', $registrationRole ?? 'customer') === 'customer')>Customer</option><option value="photographer" @selected(old('role', $registrationRole ?? 'customer') === 'photographer')>Photographer</option></select></label>
        <p class="muted-line">Photographers can finish location, coverage, and payout details in their profile.</p>
        <div data-photographer-signup @if (old('role', $registrationRole ?? 'customer') !== 'photographer') hidden @endif>
            @include('website-pages.partials.location-picker', [
                'locationMode' => 'signup',
                'locationValue' => old('location'),
                'latitudeValue' => old('latitude'),
                'longitudeValue' => old('longitude'),
                'radiusValue' => old('coverage_radius_km', 30),
            ])
        </div>
    @endif
    <button class="button button-dark button-full" type="submit">{{ $page === 'login' ? 'Log in' : 'Create account' }} <span><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></button>
    <p class="form-message" data-form-message role="status"></p>
</form>

<div style="display: flex; align-items: center; gap: 12px; margin: 18px 0;">
    <div style="height: 1px; flex: 1; background: #E5E1D8;"></div>
    <span style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; color: #5C5F5B;">or</span>
    <div style="height: 1px; flex: 1; background: #E5E1D8;"></div>
</div>

<a href="{{ route('auth.google') }}" data-google-auth-link
   style="display: flex; width: 100%; align-items: center; justify-content: center; gap: 10px; border-radius: 8px; border: 1px solid #D6D1C7; background: #FFFFFF; padding: 10px 16px; font-size: 14px; font-weight: 500; color: #1A1C1A; text-decoration: none;">
    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
    </svg>
    Continue with Google
</a>
            </section>
            <aside class="auth-aside"><div class="auth-aside-photo"></div><div class="auth-aside-caption"><span>FoTook Journal · No. 08</span><strong>There’s a story in every frame.</strong></div></aside>
        </main>
    @endif
@else
    <div class="app-shell">
        <button class="mobile-sidebar-backdrop" type="button" data-mobile-sidebar-backdrop aria-label="Close workspace navigation" hidden></button>
        <aside id="workspace-sidebar" class="sidebar {{ in_array($role, ['Customer', 'Photographer'], true) ? 'sidebar-blue' : '' }}" aria-label="{{ $role }} navigation">
            <a class="brand sidebar-wordmark" href="{{ route('home') }}"><span>FoTook</span></a>
            <button class="sidebar-drawer-close" type="button" data-mobile-sidebar-close aria-label="Close workspace navigation"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
            <div class="sidebar-context"><span class="context-label">YOUR SPACE</span><span class="context-name">{{ $role }} portal</span></div>
            <nav class="side-nav" aria-label="Main navigation">
                @foreach ($navigation as $item)
                    <a class="side-link {{ $active === $item['key'] ? 'active' : '' }}" href="{{ url($item['url']) }}" @if ($active === $item['key']) aria-current="page" @endif><span class="side-icon" aria-hidden="true">{{ $item['icon'] }}</span><span>{{ $item['label'] }}</span>@php($countKey = match ([$role, $item['key']]) { ['Photographer', 'requests'] => 'requests', ['Photographer', 'bookings'] => 'photographer_bookings', ['Customer', 'bookings'] => 'customer_bookings', ['Customer', 'complaints'] => 'customer_complaints', ['Administrator', 'verify'] => 'verify', ['Administrator', 'complaints'] => 'complaints', ['Administrator', 'cancellations'] => 'cancellations', default => null })@if ($countKey && $sidebarCounts[$countKey] > 0)<span class="nav-count {{ in_array($countKey, ['complaints', 'customer_complaints'], true) ? 'nav-count-alert' : '' }}">{{ $sidebarCounts[$countKey] }}</span>@endif</a>
                @endforeach
            </nav>
            @php($mobileNavigation = count($navigation) > 4 ? array_slice($navigation, 0, 3) : $navigation)
            <nav class="mobile-nav" aria-label="Mobile navigation">
                @foreach ($mobileNavigation as $item)
                    <a class="side-link mobile-nav-link {{ $active === $item['key'] ? 'active' : '' }}" href="{{ url($item['url']) }}" @if ($active === $item['key']) aria-current="page" @endif>
                        <span class="side-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span>{{ match ($item['key']) { 'requests' => 'Requests', 'bookings' => 'Bookings', 'verify' => 'Verify', 'accounts' => 'Accounts', 'availability' => 'Available', 'reviews' => 'Reviews', default => $item['label'] } }}</span>
                        @php($countKey = match ([$role, $item['key']]) { ['Photographer', 'requests'] => 'requests', ['Photographer', 'bookings'] => 'photographer_bookings', ['Customer', 'bookings'] => 'customer_bookings', ['Customer', 'complaints'] => 'customer_complaints', ['Administrator', 'verify'] => 'verify', ['Administrator', 'complaints'] => 'complaints', ['Administrator', 'cancellations'] => 'cancellations', default => null })
                        @if ($countKey && $sidebarCounts[$countKey] > 0)<span class="nav-count {{ in_array($countKey, ['complaints', 'customer_complaints'], true) ? 'nav-count-alert' : '' }}">{{ $sidebarCounts[$countKey] }}</span>@endif
                    </a>
                @endforeach
                @if (count($navigation) > 4)
                    @php($moreNavigation = array_slice($navigation, 3))
                    <details class="mobile-nav-more">
                        <summary class="side-link mobile-nav-link {{ in_array($active, array_column($moreNavigation, 'key'), true) ? 'active' : '' }}">
                            <span class="side-icon" aria-hidden="true">⋯</span><span>More</span>
                        </summary>
                        <div class="mobile-nav-menu">
                            @foreach ($moreNavigation as $item)
                                <a class="mobile-nav-option {{ $active === $item['key'] ? 'active' : '' }}" href="{{ url($item['url']) }}" @if ($active === $item['key']) aria-current="page" @endif>
                                    <span class="side-icon" aria-hidden="true">{{ $item['icon'] }}</span><span>{{ $item['label'] }}</span>
                                    @php($countKey = match ([$role, $item['key']]) { ['Photographer', 'requests'] => 'requests', ['Photographer', 'bookings'] => 'photographer_bookings', ['Customer', 'bookings'] => 'customer_bookings', ['Customer', 'complaints'] => 'customer_complaints', ['Administrator', 'verify'] => 'verify', ['Administrator', 'complaints'] => 'complaints', ['Administrator', 'cancellations'] => 'cancellations', default => null })
                                    @if ($countKey && $sidebarCounts[$countKey] > 0)<span class="nav-count {{ in_array($countKey, ['complaints', 'customer_complaints'], true) ? 'nav-count-alert' : '' }}">{{ $sidebarCounts[$countKey] }}</span>@endif
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="side-link mobile-nav-link mobile-nav-logout" type="submit" aria-label="Log out">
                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                        <span>Log out</span>
                    </button>
                </form>
            </nav>
            <div class="sidebar-user"><div class="sidebar-user-identity">@if(auth()->user()->avatar_url)<img class="user-avatar profile-avatar-image" src="{{ auth()->user()->avatar_url }}" alt="" loading="lazy" decoding="async">@else<span class="user-avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>@endif<span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ $role }}</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="sidebar-logout" type="submit" title="Log out" aria-label="Log out"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg></button></form></div>
        </aside>
        <main class="workspace">
            <header class="topbar"><div class="topbar-left"><button class="mobile-sidebar-toggle" type="button" data-mobile-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="false" aria-label="Open workspace navigation"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="breadcrumbs"><span>FoTook</span><i>/</i><strong>{{ $title }}</strong></div></div><div class="topbar-right"><div class="notification-menu" data-notification-menu><button class="notification-trigger" type="button" aria-label="Notifications" aria-expanded="false" data-notification-toggle><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>@if ($unreadNotificationCount > 0)<span class="notification-count">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif</button><section class="notification-popover" data-notification-popover hidden><div class="notification-head"><strong>Notifications</strong>@if ($unreadNotificationCount > 0)<form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit">Mark all as read</button></form>@endif</div><div class="notification-list">@forelse ($portalNotifications as $notification)<form method="POST" action="{{ route('notifications.open', $notification->id) }}">@csrf<button class="notification-item {{ $notification->read_at ? '' : 'unread' }}" type="submit"><span class="notification-dot" aria-hidden="true">{{ $notification->data['icon'] ?? '•' }}</span><span class="notification-copy"><strong>{{ str_ireplace(['held in escrow', 'escrow payment', 'escrow is frozen', 'escrow protection', 'escrow'], ['held safely', 'protected payment', 'payment is protected', 'payment protection', 'payment'], $notification->data['title'] ?? 'FoTook update') }}</strong><span>{{ str_ireplace(['held in escrow', 'escrow payment', 'escrow is frozen', 'escrow protection', 'escrow'], ['held safely', 'protected payment', 'payment is protected', 'payment protection', 'payment'], $notification->data['message'] ?? '') }}</span><small>{{ $notification->created_at->diffForHumans() }}</small></span></button></form>@empty<div class="notification-empty">You’re all caught up.</div>@endforelse</div></section></div>@if(auth()->user()->avatar_url)<img class="top-avatar profile-avatar-image" src="{{ auth()->user()->avatar_url }}" alt="" loading="lazy" decoding="async">@else<span class="top-avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>@endif</div></header>
            <div class="page-wrap">
                @if (session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
                @if ($errors->any() && $page !== 'photographer-portfolio')<div class="notice" role="alert">{{ $errors->first() }}</div>@endif
                <div class="page-heading">
                    <div><span class="eyebrow">{{ $role }} workspace</span><h1>{{ $title }}</h1><p>{{ match ($page) { 'customer-discover' => 'Find a photographer whose work feels like you.', 'photographer-dashboard' => 'A clear view of your work, bookings, and next steps.', 'admin-dashboard' => 'A thoughtful overview of the FoTook community.', default => 'Your FoTook workspace, all in one place.' } }}</p></div>
                    @if ($page === 'photographer-portfolio')
                        <button class="button button-dark" type="button" data-portfolio-upload-open>＋ Upload photos</button>
                    @elseif ($page === 'photographer-packages')
                        <button class="button button-dark" type="button" data-package-dialog-open="package-create-dialog">＋ Add package</button>
                    @elseif ($page === 'photographer-dashboard')
                        <div class="dashboard-report-actions">
                            <a class="button button-outline" href="{{ route('photographer.dashboard.report') }}">Generate Report PDF <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>
                            <a class="button button-dark" href="{{ url('/photographer/requests') }}">View requests <span><svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>
                        </div>
                    @elseif ($page === 'admin-dashboard')
                        <a class="button button-outline dashboard-report-button" href="{{ route('admin.dashboard.report') }}">Generate Report PDF <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>
                    @endif
                </div>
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

                    @case('customer-receipt')
                        @include('website-pages.customer-receipt')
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

                    @case('admin-profile')
                        @include('website-pages.admin-profile')
                        @break

                    @case('admin-verify')
                        @include('website-pages.admin-verify')
                        @break

                    @case('admin-bookings')
                        @include('website-pages.admin-bookings')
                        @break

                    @case('admin-cancellations')
                        @include('website-pages.admin-cancellations')
                        @break

                    @case('admin-complaints')
                        @include('website-pages.admin-complaints')
                        @break

                    @case('admin-payments')
                        @include('website-pages.admin-payments')
                        @break
                @endswitch
            </div>
        </main>
    </div>
@endif

@if ($errors->has('current_password') || $errors->has('password'))
    <script>
        document.getElementById('change-password-dialog')?.showModal();
    </script>
@endif

<script>
    document.querySelectorAll('.toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.target);
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            this.innerHTML = isHidden
                ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
                : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
        });
    });
</script>

</body>
</html>
