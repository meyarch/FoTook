# FoTook

FoTook is a Progressive Web App for discovering and booking freelance photographers. Developed as a Final Year Project (FYP) at Universiti Pendidikan Sultan Idris (UPSI) / ieeRICH, it brings customers, photographers, and administrators into one booking workflow.

## Overview

Customers can explore verified photographers, find a match using a reference image, and track a booking from checkout through delivery.

[Watch Demo Walkthrough](YOUR_YOUTUBE_LINK_HERE)

## Key Features

### Customer

- Sign up and log in, including Google sign-in.
- Discover photographers by location and coverage radius, or use AI Image Recommendation to match a reference photo.
- View verified profiles, portfolios, packages, and availability.
- Pin a shoot location on the map and book through ToyyibPay escrow checkout.
- View payment receipts and the booking timeline, and submit complaints.

### Photographer

- View dashboard statistics and export PDF reports.
- Review booking requests and check the shoot location on the map.
- Update booking stages and share delivery links.
- Manage portfolio photos, service packages, and the availability calendar.
- Maintain a profile and submit verification documents.

### Admin

- View the overview dashboard and export PDF reports.
- Review photographer verification submissions and manage user accounts.
- Inspect booking records, cancellation requests, and complaints.
- Record refunds and payouts with private receipts.

## Tech Stack

- **Backend** — Laravel 13, PHP 8.3+
- **Frontend** — Blade, JavaScript, CSS, Vite, Tailwind CSS
- **Database and storage** — PostgreSQL on Supabase, Supabase Storage
- **Integrations** — ToyyibPay, Google Maps, Google OAuth
- **PWA** — Web app manifest and service worker
- **Deployment** — Docker on Render

## Local Setup

Requirements include PHP 8.3 or newer, Composer, Node.js with npm, and a PostgreSQL database. The Docker image uses PHP 8.4.

```bash
git clone https://github.com/meyarch/FoTook.git
cd FoTook
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set your local database connection in `.env` before running migrations. Use a development database. Configure Supabase Storage, Google Maps, Google OAuth, and ToyyibPay credentials as needed for the features you want to use.

```bash
php artisan migrate
npm run build
php artisan serve
```

For frontend development, run `npm run dev` in a second terminal. On Windows PowerShell, use `Copy-Item .env.example .env` for the copy step.

## Deployment

The `Dockerfile` builds the frontend and runs Laravel with Nginx and PHP-FPM. The `render.yaml` blueprint defines the Render web service. Set the production URL, database connection, application key, and integration credentials in Render environment variables. The startup script runs pending migrations.

## Author

Ahmad Luqman Bin Mohamad Amri ([@meyarch](https://github.com/meyarch)) — Bachelor of Software Engineering, UPSI.
