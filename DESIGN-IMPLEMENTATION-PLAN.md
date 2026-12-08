# FoTook Design Implementation Plan

## Design source

- Project: `ee8f09f9-f12a-48a3-8418-dcf40ef20a3e`
- Draft: `afb4bf4a-d6ad-45ee-91a2-3b7a60d83bab`
- Name: **Fotook - Midnight Blue & Cream Aesthetic**
- Status: Implemented from the user-provided exported HTML/CSS and extended across the shared FoTook experience. The export supplies the landing-page composition; its cream, midnight blue, green accent, and Inter system now carry through authentication and customer, photographer, and admin portals.
- Layout: fixed cream navigation; centered oversized two-line headline and supporting copy; looping photographer cards; two-column featured portfolio grid; circular explore CTA; near-black footer.
- Visual tokens from export: cream `#F5F1ED`, midnight blue `#1A3A52`, green `#22C55E`, muted gray `#6B7280`, near-black footer `#0F1419`, and Inter typography.
- Motion from export: staggered reveal-up text, 38-second marquee, grayscale-to-color image hover, and hover reveals.

## Codebase findings

- `resources/views/website.blade.php` renders the public landing page, authentication pages, and role-based customer, photographer, and admin pages.
- `routes/web.php` maps those page variants to the shared view and provides named route helpers used by the landing page.
- `resources/css/app.css` contains the application styles and responsive rules; new landing styles are scoped under `.landing-page`.
- `resources/js/app.js` owns existing demo interactions; a small observer pauses the landing marquee when hidden or off-screen.
- Vite already loads the CSS and JavaScript; no dependency was added.

## Implementation delivered

- Replaced the landing branch in `resources/views/website.blade.php` with the exported hero, photographer marquee, featured portfolios, explore action, and footer; the shared view continues to serve every other page.
- Mapped Superdesign preview URLs to existing FoTook routes rather than shipping draft-only hosts.
- Added landing color, typography, responsive layout, image, and motion styles in `resources/css/app.css`; added shared theme overrides for auth and all role portals, including navigation, cards, forms, tables, statuses, and mobile navigation.
- Loaded Inter and the cream browser theme color on every shared-view route.
- Kept portfolio captions visible without hover, added visible keyboard focus, paused the marquee on hover/focus and when hidden/off-screen, and provided a reduced-motion path.
- Omitted the export's custom cursor and third-party Tailwind, Iconify, and Petite-Vue scripts. Existing Blade, CSS, and route helpers cover the design without adding dependencies.

## Scope and verification

- This is a presentation-only refresh across the landing route, login/register, and every customer, photographer, and admin view. Route behavior and JavaScript interactions remain unchanged.
- The stock photographs and Inter font use remote Unsplash/Google Fonts assets; both endpoints returned HTTP 200.
- Browser check: login and registration rendered at a 356px viewport with readable forms and no horizontal overflow. Customer portal navigation redirected to login, so role-only views were not visually browsed.
- Current implementation: `npm run build`, `php artisan view:cache`, and PHPUnit passed (2 tests, 2 assertions).
