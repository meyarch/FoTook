<?php

use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MarketplaceController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$customerNavigation = [
    ['key' => 'discover', 'label' => 'Discover', 'url' => '/customer/discover', 'icon' => '◉'],
    ['key' => 'bookings', 'label' => 'My Bookings', 'url' => '/customer/bookings', 'icon' => '▦'],
    ['key' => 'complaints', 'label' => 'Complaints', 'url' => '/customer/complaints', 'icon' => '◇'],
    ['key' => 'profile', 'label' => 'Profile', 'url' => '/customer/profile', 'icon' => '◎'],
];

$photographerNavigation = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/photographer/dashboard', 'icon' => '▦'],
    ['key' => 'requests', 'label' => 'Booking Requests', 'url' => '/photographer/requests', 'icon' => '↗'],
    ['key' => 'bookings', 'label' => 'My Bookings', 'url' => '/photographer/bookings', 'icon' => '◷'],
    ['key' => 'portfolio', 'label' => 'Portfolio', 'url' => '/photographer/portfolio', 'icon' => '▧'],
    ['key' => 'packages', 'label' => 'Packages', 'url' => '/photographer/packages', 'icon' => '▤'],
    ['key' => 'availability', 'label' => 'Availability', 'url' => '/photographer/availability', 'icon' => '▦'],
    ['key' => 'reviews', 'label' => 'Reviews & Rating', 'url' => '/photographer/reviews', 'icon' => '☆'],
    ['key' => 'profile', 'label' => 'Profile', 'url' => '/photographer/profile', 'icon' => '◎'],
];

$adminNavigation = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/admin/dashboard', 'icon' => '▦'],
    ['key' => 'verify', 'label' => 'Verify Photographers', 'url' => '/admin/verify', 'icon' => '✓'],
    ['key' => 'bookings', 'label' => 'Booking Records', 'url' => '/admin/bookings', 'icon' => '◷'],
    ['key' => 'complaints', 'label' => 'Complaints & Escrow', 'url' => '/admin/complaints', 'icon' => '◇'],
    ['key' => 'accounts', 'label' => 'Manage Users', 'url' => '/admin/accounts', 'icon' => '♧'],
];

$pages = [
    '/' => ['page' => 'landing', 'title' => 'Find your photographer', 'role' => null, 'active' => null, 'name' => 'home'],
    '/customer/discover' => ['page' => 'customer-discover', 'title' => 'Discover Photographers', 'role' => 'Customer', 'active' => 'discover', 'navigation' => $customerNavigation, 'name' => 'customer.discover'],
    '/customer/photographer-profile' => ['page' => 'customer-photographer', 'title' => 'Photographer Profile', 'role' => 'Customer', 'active' => 'discover', 'navigation' => $customerNavigation, 'name' => 'customer.photographer'],
    '/customer/book' => ['page' => 'customer-book', 'title' => 'Book Photography Service', 'role' => 'Customer', 'active' => 'discover', 'navigation' => $customerNavigation, 'name' => 'customer.book'],
    '/customer/payment' => ['page' => 'customer-payment', 'title' => 'Secure Payment', 'role' => 'Customer', 'active' => 'bookings', 'navigation' => $customerNavigation, 'name' => 'customer.payment'],
    '/customer/bookings' => ['page' => 'customer-bookings', 'title' => 'My Bookings', 'role' => 'Customer', 'active' => 'bookings', 'navigation' => $customerNavigation, 'name' => 'customer.bookings'],
    '/customer/complaints' => ['page' => 'customer-complaints', 'title' => 'My Complaints', 'role' => 'Customer', 'active' => 'complaints', 'navigation' => $customerNavigation, 'name' => 'customer.complaints'],
    '/customer/complaint/new' => ['page' => 'customer-complaint-new', 'title' => 'File a Complaint', 'role' => 'Customer', 'active' => 'complaints', 'navigation' => $customerNavigation, 'name' => 'customer.complaint.new'],
    '/customer/profile' => ['page' => 'customer-profile', 'title' => 'My Profile', 'role' => 'Customer', 'active' => 'profile', 'navigation' => $customerNavigation, 'name' => 'customer.profile'],
    '/photographer/dashboard' => ['page' => 'photographer-dashboard', 'title' => 'Photographer Dashboard', 'role' => 'Photographer', 'active' => 'dashboard', 'navigation' => $photographerNavigation, 'name' => 'photographer.dashboard'],
    '/photographer/requests' => ['page' => 'photographer-requests', 'title' => 'Booking Requests', 'role' => 'Photographer', 'active' => 'requests', 'navigation' => $photographerNavigation, 'name' => 'photographer.requests'],
    '/photographer/bookings' => ['page' => 'photographer-bookings', 'title' => 'My Bookings', 'role' => 'Photographer', 'active' => 'bookings', 'navigation' => $photographerNavigation, 'name' => 'photographer.bookings'],
    '/photographer/portfolio' => ['page' => 'photographer-portfolio', 'title' => 'Portfolio', 'role' => 'Photographer', 'active' => 'portfolio', 'navigation' => $photographerNavigation, 'name' => 'photographer.portfolio'],
    '/photographer/packages' => ['page' => 'photographer-packages', 'title' => 'Service Packages', 'role' => 'Photographer', 'active' => 'packages', 'navigation' => $photographerNavigation, 'name' => 'photographer.packages'],
    '/photographer/availability' => ['page' => 'photographer-availability', 'title' => 'Manage Availability', 'role' => 'Photographer', 'active' => 'availability', 'navigation' => $photographerNavigation, 'name' => 'photographer.availability'],
    '/photographer/reviews' => ['page' => 'photographer-reviews', 'title' => 'Reviews & Rating', 'role' => 'Photographer', 'active' => 'reviews', 'navigation' => $photographerNavigation, 'name' => 'photographer.reviews'],
    '/photographer/profile' => ['page' => 'photographer-profile', 'title' => 'Manage Profile', 'role' => 'Photographer', 'active' => 'profile', 'navigation' => $photographerNavigation, 'name' => 'photographer.profile'],
    '/admin/dashboard' => ['page' => 'admin-dashboard', 'title' => 'Admin Dashboard', 'role' => 'Administrator', 'active' => 'dashboard', 'navigation' => $adminNavigation, 'name' => 'admin.dashboard'],
    '/admin/accounts' => ['page' => 'admin-accounts', 'title' => 'Manage Accounts', 'role' => 'Administrator', 'active' => 'accounts', 'navigation' => $adminNavigation, 'name' => 'admin.accounts'],
    '/admin/verify' => ['page' => 'admin-verify', 'title' => 'Verify Photographer Accounts', 'role' => 'Administrator', 'active' => 'verify', 'navigation' => $adminNavigation, 'name' => 'admin.verify'],
    '/admin/bookings' => ['page' => 'admin-bookings', 'title' => 'Monitor Booking Records', 'role' => 'Administrator', 'active' => 'bookings', 'navigation' => $adminNavigation, 'name' => 'admin.bookings'],
    '/admin/complaints' => ['page' => 'admin-complaints', 'title' => 'Manage Complaints', 'role' => 'Administrator', 'active' => 'complaints', 'navigation' => $adminNavigation, 'name' => 'admin.complaints'],
];

foreach ($pages as $uri => $pageData) {
    $route = Route::get($uri, function (MarketplaceController $marketplace, Request $request) use ($pageData): View {
        $pageData = $marketplace->hydrate($pageData, $request);

        return view('website', $pageData);
    })->name($pageData['name']);

    if ($pageData['role'] === 'Customer') {
        $route->middleware(['auth', 'role:customer']);
    } elseif ($pageData['role'] === 'Photographer') {
        $route->middleware(['auth', 'role:photographer']);
    } elseif ($pageData['role'] === 'Administrator') {
        $route->middleware(['auth', 'role:admin']);
    }
}

Route::post('/customer/book', [MarketplaceController::class, 'requestBooking'])->middleware(['auth', 'role:customer'])->name('customer.book.submit');
Route::post('/customer/discover/ai-match', [MarketplaceController::class, 'matchPhotographers'])->middleware(['auth', 'role:customer'])->name('customer.discover.match');
Route::post('/customer/payment', [MarketplaceController::class, 'pay'])->middleware(['auth', 'role:customer'])->name('customer.payment.submit');
Route::post('/customer/bookings/{booking}/release', [MarketplaceController::class, 'release'])->middleware(['auth', 'role:customer'])->name('customer.bookings.release');
Route::get('/customer/bookings/{booking}/state', [MarketplaceController::class, 'bookingState'])->middleware(['auth', 'role:customer'])->name('customer.bookings.state');
Route::post('/customer/bookings/{booking}/review', [MarketplaceController::class, 'review'])->middleware(['auth', 'role:customer'])->name('customer.bookings.review');
Route::post('/customer/bookings/{booking}/complaint', [MarketplaceController::class, 'fileComplaint'])->middleware(['auth', 'role:customer'])->name('customer.bookings.complaint');
Route::get('/admin/complaints/{complaint}/evidence/{index}', [MarketplaceController::class, 'evidence'])->middleware(['auth', 'role:admin'])->name('admin.complaints.evidence');
Route::post('/customer/profile', [MarketplaceController::class, 'updateCustomerProfile'])->middleware(['auth', 'role:customer'])->name('customer.profile.update');

Route::post('/photographer/bookings/{booking}/respond', [MarketplaceController::class, 'respondToBooking'])->middleware(['auth', 'role:photographer'])->name('photographer.bookings.respond');
Route::post('/photographer/bookings/{booking}/progress', [MarketplaceController::class, 'progress'])->middleware(['auth', 'role:photographer'])->name('photographer.bookings.progress');
Route::post('/photographer/profile', [MarketplaceController::class, 'updatePhotographerProfile'])->middleware(['auth', 'role:photographer'])->name('photographer.profile.update');
Route::post('/photographer/verification', [MarketplaceController::class, 'requestVerification'])->middleware(['auth', 'role:photographer'])->name('photographer.verification.submit');
Route::post('/photographer/packages', [MarketplaceController::class, 'createPackage'])->middleware(['auth', 'role:photographer'])->name('photographer.packages.store');
Route::put('/photographer/packages/{package}', [MarketplaceController::class, 'updatePackage'])->middleware(['auth', 'role:photographer'])->name('photographer.packages.update');
Route::delete('/photographer/packages/{package}', [MarketplaceController::class, 'deletePackage'])->middleware(['auth', 'role:photographer'])->name('photographer.packages.delete');
Route::post('/photographer/availability', [MarketplaceController::class, 'saveAvailability'])->middleware(['auth', 'role:photographer'])->name('photographer.availability.store');
Route::post('/photographer/portfolio', [MarketplaceController::class, 'createPortfolioItem'])->middleware(['auth', 'role:photographer'])->name('photographer.portfolio.store');
Route::put('/photographer/portfolio/{portfolioItem}', [MarketplaceController::class, 'updatePortfolioSubject'])->middleware(['auth', 'role:photographer'])->name('photographer.portfolio.subject');
Route::delete('/photographer/portfolio/{portfolioItem}', [MarketplaceController::class, 'deletePortfolioItem'])->middleware(['auth', 'role:photographer'])->name('photographer.portfolio.delete');

Route::post('/admin/verifications/{verification}', [MarketplaceController::class, 'verify'])->middleware(['auth', 'role:admin'])->name('admin.verifications.review');
Route::get('/admin/verifications/{verification}/evidence/{index}', [MarketplaceController::class, 'verificationEvidence'])->middleware(['auth', 'role:admin'])->name('admin.verifications.evidence');
Route::post('/admin/complaints/{complaint}', [MarketplaceController::class, 'resolveComplaint'])->middleware(['auth', 'role:admin'])->name('admin.complaints.resolve');
Route::put('/admin/accounts/{user}', [AdminAccountController::class, 'update'])->middleware(['auth', 'role:admin'])->name('admin.accounts.update');
Route::delete('/admin/accounts/{user}', [AdminAccountController::class, 'delete'])->middleware(['auth', 'role:admin'])->name('admin.accounts.delete');

Route::post('/admin/accounts/{user}/suspend', [AdminAccountController::class, 'suspend'])->middleware(['auth', 'role:admin'])->name('admin.accounts.suspend');
Route::post('/admin/accounts/{user}/ban', [AdminAccountController::class, 'ban'])->middleware(['auth', 'role:admin'])->name('admin.accounts.ban');
Route::post('/admin/accounts/{user}/activate', [AdminAccountController::class, 'activate'])->middleware(['auth', 'role:admin'])->name('admin.accounts.activate');
Route::post('/admin/accounts/admin', [AdminAccountController::class, 'createAdmin'])->middleware(['auth', 'role:admin'])->name('admin.accounts.create-admin');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware(['guest', 'throttle:5,1'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
