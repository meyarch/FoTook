<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFDF3">
    <title>My Profile · FoTook</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/customer-profile.css') }}">
</head>
<body class="customer-profile-page">
    <div class="customer-shell">
        <aside class="customer-sidebar" aria-label="Customer navigation">
            <a class="brand" href="/" aria-label="FoTook home">
                <img class="brand-mark" src="{{ asset('images/fotook-mark.svg') }}" alt="">
                <span class="brand-name">FoTook</span>
            </a>

            <nav class="customer-nav" aria-label="Main navigation">
                <a class="nav-link" href="#discover">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg>
                    <span>Discover</span>
                </a>
                <a class="nav-link" href="#bookings">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4m8-4v4M4 10h16m-11 4h3"/></svg>
                    <span>My Bookings</span>
                </a>
                <a class="nav-link" href="#complaints">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 7v5c0 4.5-3.2 7.6-8 9-4.8-1.4-8-4.5-8-9V7l8-4Z"/><path d="M12 8v5m0 3h.01"/></svg>
                    <span>Complaints</span>
                </a>
                <a class="nav-link is-active" href="{{ route('customer.profile') }}" aria-current="page">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.2"/><path d="M5 20c.4-3.6 2.8-5.5 7-5.5s6.6 1.9 7 5.5"/></svg>
                    <span>Profile</span>
                </a>
            </nav>

            <a class="logout-link" href="/">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m5-4 4-4-4-4m4 4H9"/></svg>
                <span>Logout</span>
            </a>
        </aside>

        <main class="customer-main">
            <header class="profile-topbar">
                <h1>My Profile</h1>
                <div class="topbar-actions">
                    <button class="icon-button" type="button" aria-label="Notifications">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
                        <span class="notification-dot" aria-hidden="true"></span>
                    </button>
                    <button class="icon-button account-button" type="button" aria-label="Account menu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20c.4-3.5 2.8-5.5 7-5.5s6.6 2 7 5.5"/></svg>
                    </button>
                </div>
            </header>

            <section class="profile-content" aria-labelledby="profile-heading">
                <div class="profile-card">
                    <div class="profile-identity">
                        <div class="avatar" role="img" aria-label="Daryl Kim">
                            <span aria-hidden="true">DK</span>
                        </div>
                        <div class="identity-copy">
                            <h2 id="profile-heading">Daryl Kim</h2>
                            <p>Customer <span aria-hidden="true">·</span> Member since Jan 2025</p>
                            <span class="verified-badge">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5.3 10.2 3 3 6.5-6.5"/></svg>
                                Verified Account
                            </span>
                        </div>
                    </div>

                    <form class="profile-form" id="profile-form">
                        <label class="form-field">
                            <span>Full Name</span>
                            <input type="text" name="name" value="Daryl Kim" autocomplete="name" required>
                        </label>
                        <label class="form-field">
                            <span>Email</span>
                            <input type="email" name="email" value="daryl@studiogreen.co" autocomplete="email" required>
                        </label>
                        <label class="form-field">
                            <span>Phone</span>
                            <input type="tel" name="phone" value="+33 6 98 76 54 32" autocomplete="tel">
                        </label>
                        <label class="form-field">
                            <span>Location</span>
                            <input type="text" name="location" value="Paris, France" autocomplete="address-level2">
                        </label>

                        <div class="form-footer">
                            <p class="save-message" id="save-message" role="status" aria-live="polite"></p>
                            <button class="save-button" type="submit">
                                <span>Save Changes</span>
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4"/></svg>
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>

    <script>
        document.getElementById('profile-form').addEventListener('submit', function (event) {
            event.preventDefault();
            document.getElementById('save-message').textContent = 'Your profile changes have been saved.';
        });
    </script>
</body>
</html>
