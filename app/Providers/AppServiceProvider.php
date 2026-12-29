<?php

namespace App\Providers;

use App\Mail\BrevoTransport;
use App\Models\Booking;
use App\Models\PhotographerVerification;
use App\Models\Complaint;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('brevo', fn (): BrevoTransport => new BrevoTransport(config('services.brevo.api_key')));

        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        ViewFacade::composer('website', function (ViewContract $view): void {
            $user = Auth::user();
            $sidebarCounts = [
                'requests' => 0, 'photographer_bookings' => 0,
                'customer_bookings' => 0, 'customer_complaints' => 0,
                'verify' => 0, 'complaints' => 0,
                'cancellations' => 0,
            ];

            if ($user?->role === 'photographer') {
                $sidebarCounts['requests'] = $user->photographerBookings()
                    ->where('status', 'pending')
                    ->where('payment_status', 'held')
                    ->count();
                $sidebarCounts['photographer_bookings'] = $user->photographerBookings()
                    ->funded()->whereIn('status', ['confirmed', 'preparation', 'session', 'editing', 'delivered'])->count();
            }

            if ($user?->role === 'customer') {
                $sidebarCounts['customer_bookings'] = $user->customerBookings()
                    ->where(fn ($query) => $query->whereIn('payment_status', ['pending', 'unpaid', 'failed'])
                        ->orWhere(fn ($delivered) => $delivered->where('status', 'delivered')->where('payment_status', 'held')))
                    ->count();
                $sidebarCounts['customer_complaints'] = Complaint::query()->where('customer_id', $user->id)
                    ->whereIn('status', ['open', 'under_review'])->count();
            }

            if ($user?->role === 'admin') {
                $sidebarCounts['verify'] = PhotographerVerification::query()->where('status', 'pending')->count();
                $sidebarCounts['complaints'] = Booking::query()
                    ->where(fn ($query) => $query->where('payment_status', 'disputed')
                        ->orWhere('status', 'disputed')
                        ->orWhereHas('complaints', fn ($complaints) => $complaints->whereIn('status', ['open', 'under_review'])))
                    ->count()
                    + Booking::query()->where('status', 'completed')->where('payment_status', 'released')->whereNull('payout_paid_at')
                        ->whereDoesntHave('complaints', fn ($complaints) => $complaints->whereIn('status', ['open', 'under_review']))->count();
                $sidebarCounts['cancellations'] = Booking::query()->where('cancellation_status', 'requested')->count()
                    + Booking::query()->whereNotNull('cancelled_by')->where('refund_status', 'pending_refund')->count()
                    + Booking::query()->whereNotNull('cancelled_by')->where('photographer_comp_amount', '>', 0)
                        ->where('refund_status', 'refunded')->whereNull('payout_paid_at')->count();
            }

            $view->with([
                'sidebarCounts' => $sidebarCounts,
                'portalNotifications' => $user?->notifications()->latest()->limit(10)->get() ?? collect(),
                'unreadNotificationCount' => $user?->unreadNotifications()->count() ?? 0,
            ]);
        });
    }
}
