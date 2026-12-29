<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Payment;
use App\Models\PhotographerPackage;
use App\Models\PhotographerProfile;
use App\Models\PhotographerVerification;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\User;
use App\Models\VerificationLog;
use App\Notifications\PortalNotification;
use App\Services\ColorMoodAnalyzerService;
use App\Services\ImageOptimizerService;
use App\Services\LocationDistance;
use App\Services\PortalNotificationDispatcher;
use App\Services\SubjectClassifierService;
use App\Services\SupabaseStorageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class MarketplaceController extends Controller
{
    public function hydrate(array $pageData, Request $request): array
    {
        $user = $request->user();
        if ($user !== null) {
            Booking::expirePendingRequests();
        }

        return match ($pageData['page']) {
            'customer-discover' => [...$pageData, 'photographers' => $this->discoverPhotographers($request)],
            'customer-photographer', 'customer-book' => [...$pageData, ...$this->photographerPageData($request)],
            'customer-payment' => [...$pageData, ...$this->customerPaymentData($request)],
            'customer-bookings' => [...$pageData, ...$this->bookingListing($request, $user, true), 'reviewBookingId' => $request->session()->get('review_booking')],
            'customer-complaints' => [...$pageData, ...$this->customerComplaintListing($request, $user)],
            'customer-complaint-new' => [...$pageData, 'booking' => $this->eligibleComplaintBooking($request), 'eligibleBookings' => $user->customerBookings()->with(['photographer', 'package'])->where('status', 'delivered')->where('payment_status', 'held')->latest()->get()],
            'photographer-requests' => [...$pageData, ...$this->photographerRequestListing($request, $user)],
            'photographer-dashboard' => [...$pageData, ...$this->photographerDashboardData($user)],
            'photographer-bookings' => [...$pageData, ...$this->bookingListing($request, $user, false)],
            'photographer-profile' => [...$pageData, 'profile' => $user->photographerProfile()->firstOrCreate(['user_id' => $user->id]), 'verification' => $user->verifications()->latest()->first()],
            'photographer-packages' => [...$pageData, 'packages' => $user->packages()->latest()->get()],
            'photographer-portfolio' => [...$pageData, 'portfolioItems' => $user->portfolioItems()->orderBy('sort_order')->latest()->get()],
            'photographer-availability' => [...$pageData, ...$this->availabilityPageData($user, $request)],
            'photographer-reviews' => [...$pageData, 'reviews' => Review::query()->with(['customer', 'booking'])->where('photographer_id', $user->id)->latest()->get()],
            'admin-dashboard' => [...$pageData, ...$this->adminDashboardData(), 'recentExpiredBookings' => Booking::query()->with(['customer', 'photographer'])->where('status', 'rejected_expired')->latest('updated_at')->take(5)->get()],
            'admin-accounts' => [...$pageData, ...$this->accountListing($request)],
            'admin-verify' => [...$pageData, ...$this->verificationListing($request)],
            'admin-bookings' => [...$pageData, ...$this->adminBookingRecords($request),
                'pendingCancellations' => Booking::query()->with(['customer', 'photographer'])->where('cancellation_status', 'requested')->latest('cancelled_at')->get(),
                'pendingRefunds' => Booking::query()->with(['customer', 'photographer'])->where('refund_status', 'pending_refund')->latest('cancelled_at')->get(),
                'pendingPayouts' => Booking::query()->with(['customer', 'photographer'])->where('refund_status', 'refunded')
                    ->where('photographer_comp_amount', '>', 0)->whereNull('payout_paid_at')->latest('refunded_at')->get()],
            'admin-cancellations' => [...$pageData, ...$this->cancellationListing($request)],
            'admin-complaints' => [...$pageData, ...$this->complaintListing($request)],
            default => $pageData,
        };
    }

    public function adminReport(Request $request): Response
    {
        $bookings = Booking::query()->with(['customer', 'photographer'])->latest('created_at')->take(25)->get();
        $completedBookings = Booking::query()->where('status', 'completed');

        return Pdf::loadView('reports.admin-pdf', [
            'admin' => $request->user(),
            'generatedAt' => now(),
            'stats' => $this->adminStats(),
            'bookingOutcomes' => $this->bookingOutcomeCounts(),
            'platformRevenue' => (clone $completedBookings)->sum('platform_fee'),
            'releasedPayouts' => Payment::query()->where('status', 'released')->sum('amount'),
            'bookings' => $bookings,
        ])->setOption('enable_php', true)->setPaper('a4', 'portrait')->download('fotook-admin-report-'.now()->format('Y-m-d').'.pdf');
    }

    public function photographerReport(Request $request): Response
    {
        $photographer = $request->user();

        return Pdf::loadView('reports.photographer-pdf', [
            'photographer' => $photographer,
            'profile' => $photographer->photographerProfile,
            'generatedAt' => now(),
            'dashboard' => $this->photographerDashboardData($photographer),
            'bookings' => Booking::query()->funded()->with(['customer', 'package'])
                ->where('photographer_id', $photographer->id)->latest('created_at')->get(),
        ])->setOption('enable_php', true)->setPaper('a4', 'portrait')->download('fotook-studio-report-'.now()->format('Y-m-d').'.pdf');
    }

    public function requestBooking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'photographer_id' => ['required', 'integer', 'exists:users,id'],
            'package_id' => ['required', 'integer', 'exists:photographer_packages,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'location' => ['required', 'string', 'max:255'],
            'session_latitude' => ['nullable', 'required_with:session_longitude', 'numeric', 'between:-90,90'],
            'session_longitude' => ['nullable', 'required_with:session_latitude', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $photographer = $this->verifiedPhotographer((int) $data['photographer_id']);
        $distance = LocationDistance::fromProfile($photographer->photographerProfile, $data['session_latitude'] ?? null, $data['session_longitude'] ?? null);
        if ($photographer->photographerProfile->latitude !== null && $photographer->photographerProfile->longitude !== null) {
            if ($distance === null) {
                return back()->withInput()->withErrors(['location' => 'Select a shoot location on the map.']);
            }
            $coverageRadius = (float) $photographer->photographerProfile->coverage_radius_km;
            if ($distance > $coverageRadius + 0.1) {
                return back()->withInput()->withErrors([
                    'location' => sprintf("The selected location is outside this photographer's service coverage area (%.1f km away; max %.0f km).", $distance, $coverageRadius),
                ]);
            }
        }
        $package = PhotographerPackage::query()->where('photographer_id', $photographer->id)->where('is_active', true)->findOrFail($data['package_id']);
        $startsAt = Carbon::parse($data['starts_at']);
        if ($startsAt->lte(now()->addHours(2))) {
            return back()->withInput()->withErrors(['starts_at' => 'Choose a session at least 2 hours from now.']);
        }
        $endsAt = $startsAt->copy()->addMinutes($package->duration_minutes);
        if (! $this->isBookableTime($photographer, $startsAt, $endsAt)) {
            return back()->withInput()->withErrors(['starts_at' => 'Choose an available whole-hour time within the photographer’s schedule.']);
        }

        $request->session()->put('fotook.checkout', [
            'photographer_id' => $photographer->id,
            'package_id' => $package->id,
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
            'location' => $data['location'],
            'session_latitude' => $data['session_latitude'] ?? null,
            'session_longitude' => $data['session_longitude'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('customer.payment');
    }

    public function matchPhotographers(Request $request, ColorMoodAnalyzerService $colors, SubjectClassifierService $subjects, ImageOptimizerService $optimizer): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('customer.discover');
        }

        $data = $request->validate([
            'reference_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'subject_override' => ['nullable', Rule::in(SubjectClassifierService::SUBJECTS)],
            'preview' => ['nullable', 'boolean'],
        ]);
        $imagePath = tempnam(sys_get_temp_dir(), 'fotook-match-');
        if ($imagePath === false) {
            return response()->json(['message' => 'Could not prepare the reference photo for analysis. Please try again.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        try {
            $optimizedImage = $optimizer->optimize($request->file('reference_image')->getRealPath(), 1024);
            if (file_put_contents($imagePath, $optimizedImage) === false) {
                throw new \RuntimeException('Could not save the optimized reference photo.');
            }
            $analysis = [...$colors->analyze($imagePath), ...$subjects->analyze($imagePath)];
        } catch (\Throwable $exception) {
            Log::error('AI Match reference photo analysis failed.', ['exception' => $exception]);

            return response()->json(['message' => 'Could not analyze this reference photo. Use a valid JPEG, PNG, or WebP under 20 MB and try again.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } finally {
            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }
        $analysis['detected_subject'] = $data['subject_override'] ?? $analysis['detected_subject'];

        if ($request->boolean('preview')) {
            $preview = $analysis;
            unset($preview['embedding']);

            return response()->json($preview);
        }

        $photographers = $this->filteredPhotographers($request)->map(function (array $result) use ($analysis): ?array {
                $photographer = $result['user'];
                $best = $photographer->portfolioItems->map(function (PortfolioItem $item) use ($analysis): array {
                    $subjectMatch = $item->subject_label === $analysis['detected_subject'] ? 1.0 : 0.0;
                    $colorMatch = $this->colorSimilarity($analysis['color_profile'], $item->color_profile ?? []);
                    $embedding = $item->embedding;
                    if (is_string($embedding)) {
                        $embedding = json_decode($embedding, true);
                    }
                    $visualMatch = $analysis['embedding'] !== null && is_array($embedding)
                        ? $this->embeddingSimilarity($analysis['embedding'], $embedding)
                        : 0.0;

                    return ['item' => $item, 'score' => 50 * $subjectMatch + 35 * $colorMatch + 15 * $visualMatch];
                })->sortByDesc('score')->first();

                if ($best === null) {
                    return null;
                }

                $item = $best['item'];

                return [
                    'id' => $photographer->id,
                    'name' => $photographer->photographerProfile->display_name ?: $photographer->name,
                    'url' => route('customer.photographer', ['photographer_id' => $photographer->id]),
                    'match' => (int) round($best['score']),
                    'subject' => $item->subject_label,
                    'mood' => $item->mood_label,
                    'color_profile' => $item->color_profile,
                    'image_url' => $item->image_url,
                    'title' => $item->title,
                ];
            })->filter()->sortByDesc('match')->values();

        unset($analysis['embedding']);

        return response()->json(['analysis' => $analysis, 'matches' => $photographers]);
    }

    public function pay(Request $request): RedirectResponse
    {
        $request->validate(['payment_method' => ['required', Rule::in(['card', 'fpx', 'ewallet'])]]);
        $checkout = $request->session()->get('fotook.checkout');

        if (! is_array($checkout)) {
            return redirect()->route('customer.discover')->withErrors(['booking' => 'Choose a photographer and available session first.']);
        }

        $booking = DB::transaction(function () use ($checkout, $request): Booking {
            $photographer = $this->verifiedPhotographer((int) $checkout['photographer_id']);
            $distance = LocationDistance::fromProfile($photographer->photographerProfile, $checkout['session_latitude'] ?? null, $checkout['session_longitude'] ?? null);
            if ($photographer->photographerProfile->latitude !== null && $photographer->photographerProfile->longitude !== null
                && ($distance === null || $distance > $photographer->photographerProfile->coverage_radius_km)) {
                abort(409, 'The shoot location is outside the photographer’s current coverage. Choose another location.');
            }
            $package = PhotographerPackage::query()->where('photographer_id', $photographer->id)->where('is_active', true)->findOrFail($checkout['package_id']);
            User::query()->whereKey($photographer->id)->lockForUpdate()->firstOrFail();
            $startsAt = Carbon::parse($checkout['starts_at']);
            $endsAt = Carbon::parse($checkout['ends_at']);
            if ($startsAt->lte(now()->addHours(2))) {
                abort(409, 'This session is now less than 2 hours away. Choose another time.');
            }
            if (! $this->isBookableTime($photographer, $startsAt, $endsAt)) {
                abort(409, 'This session time has just become unavailable. Choose another whole-hour time.');
            }
            if ($startsAt->diffInMinutes($endsAt) < $package->duration_minutes) {
                abort(409, 'The selected time slot is too short for this package.');
            }

            $subtotal = (float) $package->price;
            $fee = round($subtotal * 0.05, 2);
            $paidAt = now();
            $booking = Booking::query()->create([
                'reference' => 'FT-'.strtoupper(bin2hex(random_bytes(5))),
                'customer_id' => $request->user()->id,
                'photographer_id' => $photographer->id,
                'package_id' => $package->id,
                'package_name' => $package->name,
                'session_starts_at' => $startsAt,
                'session_ends_at' => $endsAt,
                'location' => $checkout['location'],
                'session_latitude' => $checkout['session_latitude'] ?? null,
                'session_longitude' => $checkout['session_longitude'] ?? null,
                'customer_notes' => $checkout['notes'],
                'subtotal' => $subtotal,
                'platform_fee' => $fee,
                'currency' => $package->currency,
                'status' => 'pending',
                'payment_status' => 'held',
                'expires_at' => Booking::calculateResponseDeadline($startsAt, $paidAt),
            ]);
            $booking->payments()->create([
                'provider' => 'demo',
                'provider_reference' => 'DEMO-'.strtoupper(bin2hex(random_bytes(6))),
                'amount' => $subtotal + $fee,
                'currency' => $package->currency,
                'status' => 'held',
                'paid_at' => $paidAt,
                'metadata' => ['method' => $request->string('payment_method')->toString(), 'simulated' => true],
            ]);
            return $booking;
        });

        $request->session()->forget('fotook.checkout');

        return redirect()->route('customer.bookings')->with('status', "Payment for {$booking->reference} is held safely.");
    }

    public function respondToBooking(Request $request, Booking $booking): RedirectResponse
    {
        Booking::expirePendingRequests();
        abort_unless($booking->photographer_id === $request->user()->id && $booking->status === 'pending' && $booking->payment_status === 'held', 404);
        $data = $request->validate(['decision' => ['required', Rule::in(['accept', 'reject'])]]);

        $autoRejectedBookings = collect();
        $responded = DB::transaction(function () use ($booking, $data, &$autoRejectedBookings): bool {
            User::query()->whereKey($booking->photographer_id)->lockForUpdate()->firstOrFail();
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'pending' || $booking->payment_status !== 'held' || ($booking->expires_at !== null && $booking->expires_at->lte(now()))) {
                return false;
            }
            if ($data['decision'] === 'accept') {
                if (Booking::hasScheduleConflict($booking->photographer_id, $booking->session_starts_at, $booking->sessionEnd(), $booking->id)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'booking' => 'This request conflicts with an accepted booking or unavailable time. Its payment was not changed.',
                    ]);
                }

                $booking->update(['status' => 'confirmed', 'accepted_at' => now()]);
                $availability = AvailabilitySlot::query()->where('photographer_id', $booking->photographer_id)
                    ->where('starts_at', $booking->session_starts_at)->first();
                if ($availability !== null) {
                    $availability->update(['ends_at' => $booking->sessionEnd(), 'status' => 'booked']);
                } else {
                    AvailabilitySlot::query()->create([
                        'photographer_id' => $booking->photographer_id,
                        'starts_at' => $booking->session_starts_at,
                        'ends_at' => $booking->sessionEnd(),
                        'status' => 'booked',
                    ]);
                }

                $autoRejectedBookings = Booking::query()->with('customer')->where('photographer_id', $booking->photographer_id)
                    ->where('id', '<>', $booking->id)->where('status', 'pending')->where('payment_status', 'held')
                    ->where('session_starts_at', '>=', $booking->session_starts_at->copy()->subHours(25))
                    ->where('session_starts_at', '<', $booking->sessionEnd()->copy()->addHour())
                    ->with('package:id,duration_minutes')->lockForUpdate()->get()
                    ->filter(fn (Booking $request): bool => $request->overlapsSchedule($booking->session_starts_at, $booking->sessionEnd()));
                foreach ($autoRejectedBookings as $conflictingRequest) {
                    $conflictingRequest->update([
                        'status' => 'rejected',
                        'payment_status' => 'refunded',
                        'rejection_reason' => 'Automatically rejected because another booking was accepted for this time slot.',
                    ]);
                    $conflictingRequest->payments()->where('status', 'held')->update(['status' => 'refunded']);
                }

                return true;
            }

            $booking->update([
                'status' => 'rejected',
                'cancelled_by' => 'photographer',
                'cancel_reason' => 'The photographer declined this booking request.',
                'cancelled_at' => now(),
                'cancellation_status' => 'approved',
                'refund_status' => 'pending_refund',
                'refund_amount' => round((float) $booking->subtotal + (float) $booking->platform_fee, 2),
                'cancellation_fee' => 0,
                'photographer_comp_amount' => 0,
                'platform_fee_amount' => 0,
                'rejection_reason' => 'The photographer declined this booking request.',
            ]);

            return true;
        });

        if (! $responded) {
            return back()->withErrors(['booking' => 'This request has expired and its payment has been refunded.']);
        }

        $this->notifyUser($booking->customer, new PortalNotification(
            $data['decision'] === 'accept' ? 'Booking accepted' : 'Booking declined',
            $data['decision'] === 'accept'
                ? "{$booking->reference} was accepted."
                : "{$booking->reference} was declined. Add bank details in My Bookings so Admin can process the full refund.",
            '/customer/bookings', '✓'
        ));
        if ($data['decision'] === 'reject') {
            $this->notifyAdmins('Refund needs processing', "{$booking->reference} was declined and needs a full manual refund.", '/admin/bookings', '$');
        }
        foreach ($autoRejectedBookings as $conflictingRequest) {
            $this->notifyUser($conflictingRequest->customer, new PortalNotification(
                'Booking time was taken',
                "{$conflictingRequest->reference} was automatically rejected because another session was accepted for this time. Your payment is being refunded.",
                '/customer/bookings', '↻'
            ));
        }

        return back()->with('status', $data['decision'] === 'accept'
            ? 'Booking accepted. It is now in My Bookings.'
            : 'Booking rejected. The full refund is waiting for Admin processing.');
    }

    public function bookingState(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);
        $booking->refresh();

        return response()->json(['status' => $booking->status, 'payment_status' => $booking->payment_status]);
    }

    public function receipt(Request $request, Booking $booking)
{
    $isCustomer = $booking->customer_id === $request->user()->id;
    $isAdmin = $request->user()->role === 'admin';
    abort_unless(($isCustomer || $isAdmin) && $booking->isFunded(), 404);

    $booking->load(['photographer.photographerProfile', 'package', 'payments']);

    return view('website', [
        'page' => 'customer-receipt',
        'title' => 'Payment Receipt',
        'role' => $isAdmin ? 'Administrator' : 'Customer',
        'active' => 'bookings',
        'navigation' => $isAdmin ? [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/admin/dashboard', 'icon' => '▦'],
            ['key' => 'verify', 'label' => 'Verify Photographers', 'url' => '/admin/verify', 'icon' => '✓'],
            ['key' => 'bookings', 'label' => 'Booking Records', 'url' => '/admin/bookings', 'icon' => '◷'],
            ['key' => 'cancellations', 'label' => 'Cancellation Issues', 'url' => '/admin/cancellation-issues', 'icon' => '!'],
            ['key' => 'complaints', 'label' => 'Complaints & Payments', 'url' => '/admin/complaints', 'icon' => '◇'],
            ['key' => 'accounts', 'label' => 'Manage Users', 'url' => '/admin/accounts', 'icon' => '♧'],
        ] : [
            ['key' => 'discover', 'label' => 'Discover', 'url' => '/customer/discover', 'icon' => '◉'],
            ['key' => 'bookings', 'label' => 'My Bookings', 'url' => '/customer/bookings', 'icon' => '▦'],
            ['key' => 'complaints', 'label' => 'Complaints', 'url' => '/customer/complaints', 'icon' => '◇'],
            ['key' => 'profile', 'label' => 'Profile', 'url' => '/customer/profile', 'icon' => '◎'],
        ],
        'booking' => $booking,
    ]);
}

    public function progress(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->photographer_id === $request->user()->id, 404);
        $data = $request->validate(['direction' => ['required', Rule::in(['next', 'previous'])]]);
        $stages = ['confirmed', 'preparation', 'session', 'editing', 'delivered'];
        $index = array_search($booking->status, $stages, true);

        if ($index === false || $booking->payment_status !== 'held' || $booking->cancellation_status === 'requested') {
            return back()->withErrors(['booking' => 'This booking cannot be progressed.']);
        }

        $next = $index + ($data['direction'] === 'next' ? 1 : -1);
        if (! isset($stages[$next])) {
            return back()->withErrors(['booking' => 'The booking is already at the end of its timeline.']);
        }

        $booking->update(['status' => $stages[$next]]);
        $this->notifyUser($booking->customer, new PortalNotification(
            $stages[$next] === 'delivered' ? 'Photos delivered' : 'Booking updated',
            "{$booking->reference} is now marked {$stages[$next]}.",
            '/customer/bookings', $stages[$next] === 'delivered' ? '✦' : '•'
        ));

        return back()->with('status', 'Booking timeline updated.');
    }

    public function release(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id && $booking->status === 'delivered' && $booking->payment_status === 'held', 404);

        DB::transaction(function () use ($booking): void {
            $booking->update(['status' => 'completed', 'payment_status' => 'released', 'completed_at' => now()]);
            $booking->payments()->where('status', 'held')->update(['status' => 'released', 'released_at' => now()]);
        });
        $this->notifyUser($booking->photographer, new PortalNotification(
            'Payment released', "Payment for {$booking->reference} was released.", '/photographer/bookings', '✓'
        ));

        return redirect(route('customer.bookings').'#review-'.$booking->id)->with('review_booking', $booking->id)->with('status', 'Payment released. You can now leave a review.');
    }

    public function fileComplaint(Request $request, SupabaseStorageService $storage, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id && $booking->status === 'delivered' && $booking->payment_status === 'held', 404);
        $data = $request->validate([
            'reason' => ['required', 'string', Rule::in(['Photographer no-show', 'Poor photo quality', 'Late delivery', 'Unprofessional behavior', 'Other'])],
            'description' => ['required', 'string', 'max:5000'],
            'refund_bank_name' => ['required', 'string', 'max:255'],
            'refund_account_number' => ['required', 'string', 'max:100'],
            'refund_account_name' => ['required', 'string', 'max:255'],
            'refund_phone' => ['nullable', 'string', 'max:32'],
            'evidence.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'],
        ]);
        $paths = [];
        try {
            foreach ($request->file('evidence', []) as $file) {
                $path = 'complaint-evidence/'.Str::uuid().'.'.$file->extension();
                $paths[] = $storage->uploadPrivate($path, file_get_contents($file->getRealPath()), $file->getMimeType());
            }
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                $storage->delete($path);
            }
            throw $exception;
        }

        try {
            $complaint = DB::transaction(function () use ($booking, $data, $paths, $request): Complaint {
                $complaint = Complaint::query()->create([
                    'reference' => 'CMT-'.strtoupper(bin2hex(random_bytes(4))),
                    'booking_id' => $booking->id,
                    'customer_id' => $request->user()->id,
                    'photographer_id' => $booking->photographer_id,
                    'reason' => $data['reason'],
                    'description' => $data['description'],
                    'refund_bank_name' => $data['refund_bank_name'],
                    'refund_account_number' => $data['refund_account_number'],
                    'refund_account_name' => $data['refund_account_name'],
                    'refund_phone' => $data['refund_phone'] ?? null,
                    'evidence' => $paths,
                    'status' => 'open',
                ]);
                $booking->update(['status' => 'disputed', 'payment_status' => 'disputed']);
                $booking->payments()->where('status', 'held')->update(['status' => 'disputed']);

                return $complaint;
            });
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                $storage->delete($path);
            }
            throw $exception;
        }

        $this->notifyUser($booking->photographer, new PortalNotification(
            'Complaint opened', "A complaint was filed for {$booking->reference}.", '/photographer/bookings', '!'
        ));
        $this->notifyAdmins('New complaint filed', "{$complaint->reference} needs review.", '/admin/complaints', '!');

        return redirect()->route('customer.complaints')->with('status', 'Complaint filed. Payment is protected while an administrator reviews it.');
    }

    public function resolveComplaint(Request $request, SupabaseStorageService $storage, Complaint $complaint): RedirectResponse
    {
        abort_unless($complaint->status === 'open', 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'resolution' => ['required', 'string', 'max:2000'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'],
        ]);
        if ($data['decision'] === 'approve') {
            abort_unless(filled($complaint->refund_bank_name) && filled($complaint->refund_account_number) && filled($complaint->refund_account_name), 409, 'Customer refund bank details are required.');
        } else {
            $profile = PhotographerProfile::query()->where('user_id', $complaint->photographer_id)->first();
            abort_unless(filled($profile?->bank_name) && filled($profile?->bank_account_number) && filled($profile?->bank_account_name), 409, 'Photographer payout bank details are required.');
        }
        $booking = $complaint->booking;
        $file = $data['receipt'];
        $folder = $data['decision'] === 'approve' ? 'refunds' : 'payouts';
        $storedPath = $storage->uploadPrivate(
            $folder.'/'.$booking->id.'/'.Str::uuid().'.'.$file->extension(),
            file_get_contents($file->getRealPath()),
            $file->getMimeType(),
            config('services.supabase.receipts_bucket'),
        );

        try {
            DB::transaction(function () use ($complaint, $data, $request, $storedPath): void {
                $lockedComplaint = Complaint::query()->whereKey($complaint->id)->lockForUpdate()->firstOrFail();
                abort_unless($lockedComplaint->status === 'open', 409);
                $booking = Booking::query()->whereKey($lockedComplaint->booking_id)->lockForUpdate()->firstOrFail();
                $approved = $data['decision'] === 'approve';
                $total = round((float) $booking->subtotal + (float) $booking->platform_fee, 2);
                $bookingUpdate = [
                    'status' => $approved ? 'refunded' : 'completed',
                    'payment_status' => $approved ? 'refunded' : 'released',
                    'completed_at' => $approved ? null : now(),
                    'refund_bank_name' => $lockedComplaint->refund_bank_name,
                    'refund_account_number' => $lockedComplaint->refund_account_number,
                    'refund_account_name' => $lockedComplaint->refund_account_name,
                    'refund_phone' => $lockedComplaint->refund_phone,
                ];
                if ($approved) {
                    $bookingUpdate += [
                        'refund_status' => 'refunded', 'refund_amount' => $total,
                        'refund_receipt_path' => $storedPath, 'refunded_at' => now(),
                    ];
                } else {
                    $platformFee = round($total * 0.05, 2);
                    $bookingUpdate += [
                        'platform_fee_amount' => $platformFee,
                        'photographer_comp_amount' => round($total - $platformFee, 2),
                        'payout_receipt_path' => $storedPath, 'payout_paid_at' => now(),
                    ];
                }
                $lockedComplaint->update([
                    'status' => $approved ? 'resolved_approved' : 'resolved_rejected',
                    'resolution' => $data['resolution'], 'resolved_at' => now(),
                    'assigned_admin_id' => $request->user()->id,
                ]);
                $booking->update($bookingUpdate);
                $booking->payments()->where('status', 'disputed')->update([
                    'status' => $approved ? 'refunded' : 'released',
                    'released_at' => $approved ? null : now(),
                ]);
            });
        } catch (\Throwable $exception) {
            $storage->delete($storedPath);

            throw $exception;
        }

        if ($data['decision'] === 'approve') {
            $this->notifyUser($complaint->customer, new PortalNotification(
                'Complaint resolved', "Your complaint {$complaint->reference} was approved. The refund is marked as paid.", '/customer/complaints', '$'
            ));
        } else {
            $this->notifyUser($complaint->photographer, new PortalNotification(
                'Complaint resolved', "Complaint {$complaint->reference} was rejected. Payment was released and payout marked as paid.", '/photographer/bookings', '✓'
            ));
        }

        return back()->with('status', $data['decision'] === 'approve' ? 'Complaint approved and refund marked as paid.' : 'Complaint rejected and payout marked as paid.');
    }

    public function review(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id && $booking->status === 'completed' && $booking->payment_status === 'released', 404);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:3000']]);
        $review = Review::query()->firstOrCreate(['booking_id' => $booking->id], [
            'customer_id' => $request->user()->id,
            'photographer_id' => $booking->photographer_id,
            ...$data,
        ]);
        if ($review->wasRecentlyCreated) {
            $this->notifyUser($booking->photographer, new PortalNotification(
                'New customer review', "A customer reviewed {$booking->reference}.", '/photographer/reviews', '☆'
            ));
        }

        return back()->with('status', 'Thank you for sharing your review.');
    }

    public function updatePhotographerProfile(Request $request, SupabaseStorageService $storage, ImageOptimizerService $optimizer): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'coverage_radius_km' => ['nullable', 'integer', 'between:5,200'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:100'],
            'specialties' => ['required', 'string', 'max:500'],
            'bio' => ['required', 'string', 'max:5000'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_phone' => ['nullable', 'string', 'max:32'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ]);
        $user = $request->user();
        $profile = $user->photographerProfile()->firstOrCreate(['user_id' => $user->id]);
        $profileImages = [];
        $failedInput = 'avatar';
        try {
            foreach (['avatar' => ['avatar_url', 512], 'banner' => ['banner_url', 1600]] as $input => [$column, $maxDimension]) {
                if ($request->hasFile($input)) {
                    $failedInput = $input;
                    $profileImages[$column] = $storage->upload(
                        'profiles/'.$user->id.'/'.$input.'-'.Str::uuid().'.webp',
                        $optimizer->optimize($request->file($input)->getRealPath(), $maxDimension),
                        'image/webp',
                    );
                }
            }
        } catch (\Throwable $exception) {
            Log::error('Photographer profile image upload failed.', [
                'user_id' => $user->id,
                'field' => $failedInput,
                'exception' => $exception,
            ]);
            foreach ($profileImages as $newImage) {
                $storage->delete($newImage);
            }

            return back()->withErrors([$failedInput => 'Could not save this image. Please try again.'])->withInput();
        }
        $oldProfileImages = array_filter([
            'profile_avatar' => isset($profileImages['avatar_url']) ? $profile->avatar_url : null,
            'user_avatar' => isset($profileImages['avatar_url']) ? $user->avatar_url : null,
            'banner' => isset($profileImages['banner_url']) ? $profile->banner_url : null,
        ]);
        $userData = ['name' => $data['display_name'], 'phone' => $data['phone'] ?? null];
        if (isset($profileImages['avatar_url'])) {
            $userData['avatar_url'] = $profileImages['avatar_url'];
        }
        $user->update($userData);
        $profile->update([
            'display_name' => $data['display_name'], 'location' => $data['location'],
            'location_name' => $data['location'],
            'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null,
            'coverage_radius_km' => $data['coverage_radius_km'] ?? $profile->coverage_radius_km ?? 30,
            'years_experience' => $data['years_experience'] ?? null,
            'specialties' => array_values(array_filter(array_map('trim', explode(',', $data['specialties'])))),
            'bio' => $data['bio'],
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account_number' => $data['bank_account_number'] ?? null,
            'bank_account_name' => $data['bank_account_name'] ?? null,
            'bank_phone' => $data['bank_phone'] ?? null,
            ...$profileImages,
        ]);
        foreach (array_unique($oldProfileImages) as $oldImage) {
            $storage->delete($oldImage);
        }

        return back()->with('status', 'Profile updated.');
    }

    public function requestVerification(Request $request, SupabaseStorageService $storage): RedirectResponse
    {
        $data = $request->validate(['documents' => ['required', 'array', 'min:1', 'max:5'], 'documents.*' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480']]);
        $paths = [];
        try {
            foreach ($data['documents'] as $file) {
                $path = 'photographer-verifications/'.Str::uuid().'.'.$file->extension();
                $paths[] = $storage->uploadPrivate($path, file_get_contents($file->getRealPath()), $file->getMimeType());
            }
            DB::transaction(function () use ($request, $paths): void {
                $request->user()->verifications()->create(['documents' => $paths, 'status' => 'pending', 'submitted_at' => now()]);
                $request->user()->photographerProfile()->updateOrCreate(['user_id' => $request->user()->id], ['verification_status' => 'pending']);
            });
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                $storage->delete($path);
            }
            throw $exception;
        }

        $this->notifyAdmins('Verification request received', "{$request->user()->name} submitted photographer credentials.", '/admin/verify', '✓');

        return back()->with('status', 'Verification submitted for review.');
    }

    public function verify(Request $request, PhotographerVerification $verification): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'review_notes' => ['nullable', 'string', 'max:2000']]);
        $status = $data['decision'] === 'approve' ? 'approved' : 'rejected';
        DB::transaction(function () use ($request, $verification, $status, $data): void {
            $verification = PhotographerVerification::query()->whereKey($verification->id)->lockForUpdate()->firstOrFail();
            abort_unless($verification->status === 'pending', 404);
            $profile = PhotographerProfile::query()->where('user_id', $verification->photographer_id)->lockForUpdate()->firstOrFail();
            $verification->update(['status' => $status, 'reviewed_by' => $request->user()->id, 'review_notes' => $data['review_notes'] ?? null, 'reviewed_at' => now()]);
            $profile->update(['verification_status' => $status]);
            $this->logVerificationDecision($verification->photographer, $request->user(), $status, $data['review_notes'] ?? null);
        });
        $this->notifyUser($verification->photographer, new PortalNotification(
            $status === 'approved' ? 'Verification approved' : 'Verification not approved',
            $status === 'approved' ? 'Your photographer account is verified and ready to receive bookings.' : 'Your verification request was rejected. Review the admin note in your profile.',
            '/photographer/profile', $status === 'approved' ? '✓' : '!'
        ));

        return back()->with('status', "Photographer verification {$status}.");
    }

    public function revokeVerification(Request $request, PhotographerProfile $profile): RedirectResponse
    {
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $profile, $data): void {
            $profile = PhotographerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($profile->verification_status, ['approved', 'verified'], true), 409);
            $profile->update(['verification_status' => 'revoked']);
            $this->logVerificationDecision($profile->user, $request->user(), 'revoked', $data['review_notes'] ?? null);
        });
        $this->notifyUser($profile->user, new PortalNotification(
            'Verification revoked', 'Your verified status was removed. Contact support if you need details.', '/photographer/profile', '!'
        ));

        return redirect()->route('admin.verify', ['tab' => 'verified'])
            ->with('status', 'Verification revoked. Existing bookings remain unchanged.');
    }

    private function logVerificationDecision(User $photographer, User $admin, string $action, ?string $note): void
    {
        VerificationLog::query()->create([
            'photographer_id' => $photographer->id, 'photographer_name' => $photographer->name,
            'admin_id' => $admin->id, 'admin_name' => $admin->name, 'action' => $action, 'note' => $note,
        ]);
    }

    private function notifyAdmins(string $title, string $message, string $url, string $icon): void
    {
        User::query()->where('role', 'admin')->each(fn (User $admin) => $this->notifyUser(
            $admin, new PortalNotification($title, $message, $url, $icon)
        ));
    }

    private function notifyUser(User $user, PortalNotification $notification): void
    {
        app(PortalNotificationDispatcher::class)->sendAfterResponse($user, $notification);
    }

    public function createPackage(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'], 'price' => ['required', 'numeric', 'min:1', 'max:1000000'], 'duration_hours' => ['required', 'integer', 'min:1', 'max:24'], 'photo_count' => ['nullable', 'integer', 'min:0', 'max:10000']]);
        $data['duration_minutes'] = $data['duration_hours'] * 60;
        unset($data['duration_hours']);
        $request->user()->packages()->create([...$data, 'currency' => 'MYR', 'is_active' => true]);

        return back()->with('status', 'Package added.');
    }

    public function updatePackage(Request $request, PhotographerPackage $package): RedirectResponse
    {
        abort_unless($package->photographer_id === $request->user()->id, 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'], 'price' => ['required', 'numeric', 'min:1', 'max:1000000'], 'duration_hours' => ['required', 'numeric', 'min:1', 'max:24'], 'photo_count' => ['nullable', 'integer', 'min:0', 'max:10000'], 'is_active' => ['sometimes', 'boolean']]);
        $durationMinutes = (int) round((float) $data['duration_hours'] * 60);
        if ($durationMinutes % 60 !== 0 && $durationMinutes !== $package->duration_minutes) {
            return back()->withInput()->withErrors(['duration_hours' => 'Choose a whole number of hours.']);
        }
        $data['duration_minutes'] = $durationMinutes;
        unset($data['duration_hours']);
        $package->update([...$data, 'is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Package updated.');
    }

    public function deletePackage(Request $request, PhotographerPackage $package): RedirectResponse
    {
        abort_unless($package->photographer_id === $request->user()->id, 404);
        $package->delete();

        return back()->with('status', 'Package deleted.');
    }

    public function deletePortfolioItem(Request $request, SupabaseStorageService $storage, PortfolioItem $portfolioItem): RedirectResponse
    {
        abort_unless($portfolioItem->photographer_id === $request->user()->id, 404);
        $isSupabaseImage = $storage->isSupabasePublicUrl($portfolioItem->image_url);
        if (! $storage->delete($portfolioItem->image_url)) {
            return back()->withErrors(['portfolio' => 'The image could not be deleted from Supabase Storage.']);
        }
        if (! $isSupabaseImage) {
            $path = parse_url($portfolioItem->image_url, PHP_URL_PATH) ?: $portfolioItem->image_url;
            if (str_starts_with($path, '/storage/')) {
                Storage::disk('public')->delete(substr($path, strlen('/storage/')));
            }
        }
        $portfolioItem->delete();

        return back()->with('status', 'Portfolio item removed.');
    }

    public function saveAvailability(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'availability_mode' => ['required', Rule::in(['always', 'custom'])],
            'month' => ['required', 'date_format:Y-m'],
            'weekly_schedule' => ['nullable', 'array'],
            'weekly_schedule.*.enabled' => ['nullable', 'boolean'],
            'weekly_schedule.*.start' => ['required', 'date_format:H:i'],
            'weekly_schedule.*.end' => ['required', 'date_format:H:i', 'after:weekly_schedule.*.start'],
            'unavailable_dates' => ['nullable', 'array'],
            'unavailable_dates.*' => ['date_format:Y-m-d'],
        ]);
        $month = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
        $unavailableDates = collect($data['unavailable_dates'] ?? [])->unique()->filter(function (string $date) use ($month): bool {
            return Carbon::parse($date)->isSameMonth($month);
        });
        $schedule = [];
        foreach (range(0, 6) as $day) {
            $entry = $data['weekly_schedule'][$day] ?? [];
            $schedule[$day] = [
                'enabled' => (bool) ($entry['enabled'] ?? false),
                'start' => $entry['start'] ?? '09:00',
                'end' => $entry['end'] ?? '17:00',
            ];
        }
        $user = $request->user();
        DB::transaction(function () use ($user, $data, $month, $unavailableDates, $schedule): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $profile = $user->photographerProfile()->firstOrCreate(['user_id' => $user->id]);
            $profile->update(['availability_mode' => $data['availability_mode'], 'weekly_schedule' => $schedule]);

            $endMonth = $month->copy()->endOfMonth();
            $user->availabilitySlots()->where('status', 'unavailable')->whereBetween('starts_at', [$month, $endMonth])->delete();
            foreach ($unavailableDates as $date) {
                $day = Carbon::parse($date)->startOfDay();
                if (Booking::query()->blockingAvailability()->where('photographer_id', $user->id)->whereDate('session_starts_at', $date)->exists()) {
                    continue;
                }
                $user->availabilitySlots()->where('status', 'available')->whereDate('starts_at', $date)->delete();
                $user->availabilitySlots()->create(['starts_at' => $day, 'ends_at' => $day->copy()->endOfDay(), 'status' => 'unavailable']);
            }
        });

        return redirect()->route('photographer.availability', ['month' => $data['month']])->with('status', 'Availability saved.');
    }

    public function updateCustomerProfile(Request $request, SupabaseStorageService $storage, ImageOptimizerService $optimizer): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:32'], 'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480']]);
        if ($request->hasFile('avatar')) {
            $user = $request->user();
            $oldAvatar = $user->avatar_url;
            try {
                $data['avatar_url'] = $storage->upload(
                    'profiles/'.$user->id.'/avatar-'.Str::uuid().'.webp',
                    $optimizer->optimize($request->file('avatar')->getRealPath(), 512),
                    'image/webp',
                );
            } catch (\Throwable $exception) {
                Log::error('Customer profile avatar upload failed.', ['user_id' => $user->id, 'exception' => $exception]);

                return back()->withErrors(['avatar' => 'Could not save your profile photo. Please try again.'])->withInput();
            }
        } else {
            $oldAvatar = null;
        }
        unset($data['avatar']);
        $request->user()->update($data);
        if ($oldAvatar && $oldAvatar !== ($data['avatar_url'] ?? null)) {
            $storage->delete($oldAvatar);
        }

        return back()->with('status', 'Profile updated.');
    }

    public function createPortfolioItem(
        Request $request,
        ColorMoodAnalyzerService $colors,
        SubjectClassifierService $subjects,
        ImageOptimizerService $optimizer,
        SupabaseStorageService $storage,
    ): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(SubjectClassifierService::SUBJECTS)],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ]);
        $image = $request->file('image');
        $path = $image->getRealPath();
        $analysis = [...$colors->analyze($path), ...$subjects->analyze($path)];
        $imageUrl = $storage->upload('portfolio/'.Str::uuid().'.webp', $optimizer->optimize($path, 1600), 'image/webp');
        try {
            DB::transaction(function () use ($request, $data, $image, $imageUrl, $analysis): void {
                $item = $request->user()->portfolioItems()->create([
                    'title' => ($data['title'] ?? null) ?: pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME),
                    'description' => $data['description'] ?? null,
                    'category' => $data['category'] ?? null,
                    'image_url' => $imageUrl,
                ]);
                $item->storeAnalysis($analysis);
            });
        } catch (\Throwable $exception) {
            $storage->delete($imageUrl);
            throw $exception;
        }

        return back()->with('status', 'Portfolio photo added and analyzed.');
    }

    public function updatePortfolioSubject(Request $request, PortfolioItem $portfolioItem): RedirectResponse
    {
        abort_unless($portfolioItem->photographer_id === $request->user()->id, 404);
        $data = $request->validate(['category' => ['nullable', Rule::in(SubjectClassifierService::SUBJECTS)]]);
        $portfolioItem->update(['category' => $data['category'] ?: null]);

        return back()->with('status', 'Portfolio subject updated.');
    }

    public function evidence(Request $request, SupabaseStorageService $storage, Complaint $complaint, int $index): Response
    {
        if ($request->routeIs('customer.complaints.evidence')) {
            abort_unless($complaint->customer_id === $request->user()->id, 404);
        }

        $path = $complaint->evidence[$index] ?? abort(404);
        if (str_starts_with($path, 'supabase-private:')) {
            return $storage->downloadPrivate($path);
        }
        abort_unless(Storage::exists($path), 404);

        return Storage::download($path);
    }

    public function verificationEvidence(Request $request, SupabaseStorageService $storage, PhotographerVerification $verification, int $index): Response
    {
        $path = $verification->documents[$index] ?? abort(404);
        if (str_starts_with($path, 'supabase-private:')) {
            return $storage->downloadPrivate($path);
        }
        abort_unless(Storage::exists($path), 404);

        return Storage::download($path);
    }

    private function discoverPhotographers(Request $request): array
    {
        return $this->filteredPhotographers($request)->map(fn (array $result): array => [
            ...$this->discoveryCard($result['user']),
            'distance_km' => $result['distance'],
            'coverage_radius_km' => $result['user']->photographerProfile->coverage_radius_km ?? 30,
        ])->values()->all();
    }

    /** @return Collection<int, array{user: User, distance: ?float}> */
    private function filteredPhotographers(Request $request): Collection
    {
        $coordinates = $request->validate([
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
        ]);
        $latitude = $coordinates['lat'] ?? null;
        $longitude = $coordinates['lng'] ?? null;
        $photographers = $this->filteredPhotographersQuery($request)->get()->map(fn (User $photographer): array => [
            'user' => $photographer,
            'distance' => LocationDistance::fromProfile($photographer->photographerProfile, $latitude, $longitude),
        ]);

        if ($latitude !== null && $longitude !== null) {
            $photographers = $photographers->filter(function (array $result): bool {
                $profile = $result['user']->photographerProfile;
                return $result['distance'] !== null
                    && $result['distance'] <= (float) ($profile->coverage_radius_km ?? 30);
            })->sort(fn (array $first, array $second): int => ($first['distance'] ?? INF) <=> ($second['distance'] ?? INF));
        }

        return $photographers->values();
    }

    private function filteredPhotographersQuery(Request $request): Builder
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:255'],
            'style' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_rating' => ['nullable', 'numeric', 'between:0,5'],
            'available_on' => ['nullable', 'date'],
        ]);
        $query = User::query()->with(['photographerProfile', 'packages' => fn ($builder) => $builder->where('is_active', true), 'portfolioItems' => fn ($builder) => $builder->orderBy('sort_order'), 'verifications']);
        $query->where('role', 'photographer')->where('status', 'active')->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereIn('verification_status', ['approved', 'verified']));
        $search = mb_strtolower(trim($request->string('q')->toString()));
        if ($search !== '') {
            $terms = $search === 'kl' ? ['kl', 'kuala lumpur'] : [$search];
            $query->where(function (Builder $matches) use ($terms): void {
                foreach ($terms as $term) {
                    $pattern = '%'.$term.'%';
                    $matches->orWhereRaw('LOWER(users.name) LIKE ?', [$pattern])
                        ->orWhereHas('photographerProfile', fn (Builder $profile) => $profile
                            ->whereRaw('LOWER(COALESCE(display_name, \'\')) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(COALESCE(location, \'\')) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(COALESCE(location_name, \'\')) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(COALESCE(bio, \'\')) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(CAST(specialties AS TEXT)) LIKE ?', [$pattern]))
                        ->orWhereHas('packages', fn (Builder $package) => $package->where('is_active', true)
                            ->where(fn (Builder $text) => $text->whereRaw('LOWER(name) LIKE ?', [$pattern])
                                ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$pattern])))
                        ->orWhereHas('portfolioItems', fn (Builder $portfolio) => $portfolio
                            ->whereRaw('LOWER(title) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$pattern]));
                }
            });
        }
        $location = trim($request->string('location')->toString());
        if ($location !== '' && ! $request->filled('lat')) {
            $terms = $this->locationSearchTerms($location);

            $query->whereHas('photographerProfile', function (Builder $profile) use ($terms): void {
                $profile->where(function (Builder $locations) use ($terms): void {
                    foreach ($terms as $term) {
                        $locations->orWhereRaw('LOWER(location) LIKE ?', ['%'.mb_strtolower($term).'%'])
                            ->orWhereRaw('LOWER(COALESCE(location_name, \'\')) LIKE ?', ['%'.mb_strtolower($term).'%']);
                    }
                });
            });
        }
        $style = mb_strtolower(trim($request->string('style')->toString()));
        if ($style !== '') {
            $query->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereRaw('LOWER(CAST(specialties AS TEXT)) LIKE ?', ['%'.$style.'%']));
        }
        if ($request->filled('max_price') || $request->filled('min_price')) {
            $query->whereHas('packages', function (Builder $package) use ($request): void {
                $package->where('is_active', true);
                if ($request->filled('min_price')) {
                    $package->where('price', '>=', (float) $request->input('min_price'));
                }
                if ($request->filled('max_price')) {
                    $package->where('price', '<=', (float) $request->input('max_price'));
                }
            });
        }
        if ($request->filled('available_on')) {
            $date = Carbon::parse($request->input('available_on'));
            $dayStart = $date->copy()->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();
            $query->whereDoesntHave('availabilitySlots', fn (Builder $slot) => $slot->where('status', 'unavailable')
                ->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart))
                ->whereDoesntHave('photographerBookings', fn (Builder $booking) => $booking->blockingAvailability()
                    ->where('session_starts_at', '<', $dayEnd)->where('session_ends_at', '>', $dayStart));
        }
        if ($request->filled('min_rating')) {
            $query->whereRaw('(SELECT AVG(rating) FROM reviews WHERE reviews.photographer_id = users.id) >= ?', [$request->float('min_rating')]);
        }

        return $query;
    }

    /** @return array<int, string> */
    private function locationSearchTerms(string $location): array
    {
        $normalized = mb_strtolower(trim($location));
        $aliases = [
            'johor' => ['johor', 'johor bahru', 'batu pahat', 'muar', 'kluang'],
            'kedah' => ['kedah', 'alor setar', 'sungai petani', 'langkawi', 'kulim'],
            'kelantan' => ['kelantan', 'kota bharu'],
            'melaka' => ['melaka', 'malacca'],
            'negeri sembilan' => ['negeri sembilan', 'seremban', 'port dickson'],
            'pahang' => ['pahang', 'kuantan', 'cameron highlands', 'bentong'],
            'penang' => ['penang', 'pulau pinang', 'george town', 'georgetown', 'butterworth'],
            'perak' => ['perak', 'ipoh', 'taiping', 'teluk intan'],
            'perlis' => ['perlis', 'kangar'],
            'sabah' => ['sabah', 'kota kinabalu', 'sandakan', 'tawau'],
            'sarawak' => ['sarawak', 'kuching', 'miri', 'sibu'],
            'selangor' => ['selangor', 'shah alam', 'petaling jaya', 'subang jaya', 'klang', 'kajang', 'cyberjaya'],
            'terengganu' => ['terengganu', 'kuala terengganu', 'dungun'],
            'kuala lumpur' => ['kuala lumpur', 'wilayah persekutuan kuala lumpur', 'federal territory of kuala lumpur'],
            'putrajaya' => ['putrajaya'],
            'labuan' => ['labuan'],
        ];
        $matched = [];
        foreach ($aliases as $terms) {
            foreach ($terms as $term) {
                if (str_contains($normalized, $term)) {
                    $matched[] = $term;
                }
            }
        }
        if (preg_match('/\bkl\b/u', $normalized) === 1) {
            $matched[] = 'kuala lumpur';
        }
        if ($matched !== []) {
            return array_values(array_unique($matched));
        }

        $segments = array_values(array_filter(array_map(
            static fn (string $segment): string => trim(preg_replace('/\b\d{5}\b/u', '', $segment) ?? ''),
            explode(',', $normalized),
        ), static fn (string $segment): bool => $segment !== '' && $segment !== 'malaysia'));

        return array_slice($segments, -2);
    }

    private function discoveryCard(User $photographer): array
    {
        $profile = $photographer->photographerProfile;
        $firstPortfolioImage = $photographer->portfolioItems->first()?->image_url;

        return [
            'id' => $photographer->id,
            'name' => $profile->display_name ?: $photographer->name,
            'place' => $profile->location ?: 'Location not set',
            'style' => implode(', ', $profile->specialties ?? []),
            'rating' => number_format((float) Review::query()->where('photographer_id', $photographer->id)->avg('rating'), 1),
            'reviews' => (string) Review::query()->where('photographer_id', $photographer->id)->count(),
            'price' => $photographer->packages->min('price') ? 'MYR '.number_format((float) $photographer->packages->min('price'), 2) : 'MYR 0.00',
            'photo' => $firstPortfolioImage ?: 'photo-1534528741775-53994a69daeb',
            'banner' => $profile->banner_url ?: $firstPortfolioImage,
            'avatar' => $profile->avatar_url ?: $photographer->avatar_url,
            'portfolioItems' => $photographer->portfolioItems,
        ];
    }

    /** @param array{swatches?: array, lightness?: float, saturation?: float} $first
     *  @param array{swatches?: array, lightness?: float, saturation?: float} $second
     */
    private function colorSimilarity(array $first, array $second): float
    {
        $firstSwatches = $first['swatches'] ?? [];
        $secondSwatches = $second['swatches'] ?? [];
        if ($firstSwatches === [] || $secondSwatches === []) {
            return 0.0;
        }

        $distance = 0.0;
        foreach ($firstSwatches as $swatch) {
            $distances = array_map(static function (array $candidate) use ($swatch): float {
                $lab = $candidate['lab'] ?? ['l' => 0, 'a' => 0, 'b' => 0];
                $source = $swatch['lab'] ?? ['l' => 0, 'a' => 0, 'b' => 0];

                return sqrt(($source['l'] - $lab['l']) ** 2 + ($source['a'] - $lab['a']) ** 2 + ($source['b'] - $lab['b']) ** 2);
            }, $secondSwatches);
            $distance += min($distances);
        }
        $color = max(0, 1 - $distance / count($firstSwatches) / 100);
        $lightness = max(0, 1 - abs(($first['lightness'] ?? 0) - ($second['lightness'] ?? 0)) / 100);
        $saturation = max(0, 1 - abs(($first['saturation'] ?? 0) - ($second['saturation'] ?? 0)) / 100);

        return $color * 0.7 + $lightness * 0.2 + $saturation * 0.1;
    }

    /** @param ?array<int, float> $first
     *  @param ?array<int, float> $second
     */
    private function embeddingSimilarity(?array $first, ?array $second): float
    {
        if ($first === null || $second === null || count($first) !== 512 || count($second) !== 512) {
            return 0.0;
        }

        $dot = 0.0;
        $firstNorm = 0.0;
        $secondNorm = 0.0;
        foreach ($first as $index => $value) {
            $dot += $value * $second[$index];
            $firstNorm += $value ** 2;
            $secondNorm += $second[$index] ** 2;
        }

        return $firstNorm === 0.0 || $secondNorm === 0.0 ? 0.0 : max(0, ($dot / sqrt($firstNorm * $secondNorm) + 1) / 2);
    }

    private function photographerPageData(Request $request): array
    {
        $query = User::query()->with(['photographerProfile', 'packages' => fn ($builder) => $builder->where('is_active', true), 'portfolioItems' => fn ($builder) => $builder->orderBy('sort_order'), 'verifications']);
        $query->where('role', 'photographer')->where('status', 'active')->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereIn('verification_status', ['approved', 'verified']));
        $photographerId = $request->integer('photographer_id') ?: $request->integer('photographer');
        $photographer = $photographerId ? $query->findOrFail($photographerId) : $query->firstOrFail();
        $availabilityMode = $photographer->photographerProfile->availability_mode ?: 'always';
        $bookingSchedule = $photographer->photographerProfile->weekly_schedule ?? [];
        $bookedIntervals = Booking::query()->blockingAvailability()->with('package:id,duration_minutes')
            ->where('photographer_id', $photographer->id)->where('session_starts_at', '>', now()->subDay())
            ->get(['session_starts_at', 'session_ends_at', 'package_id'])
            ->map(fn (Booking $booking): array => ['start' => $booking->session_starts_at->toIso8601String(), 'end' => $booking->sessionEnd()->toIso8601String(), 'status' => 'booked']);
        $unavailableIntervals = $photographer->availabilitySlots()->where('status', 'unavailable')->where('ends_at', '>', now())->get(['starts_at', 'ends_at'])->map(fn (AvailabilitySlot $slot): array => ['start' => $slot->starts_at->toIso8601String(), 'end' => $slot->ends_at->toIso8601String(), 'status' => 'unavailable']);

        return [
            'photographer' => $photographer,
            'packages' => $photographer->packages,
            'portfolioItems' => $photographer->portfolioItems,
            'reviews' => Review::query()->with('customer')->where('photographer_id', $photographer->id)->latest()->get(),
            'bookingSchedule' => $bookingSchedule,
            'availabilityMode' => $availabilityMode,
            'availabilitySummary' => $this->availabilitySummary($availabilityMode, $bookingSchedule),
            'minimumBookingAt' => now()->addHours(2)->toIso8601String(),
            'blockedIntervals' => $bookedIntervals->concat($unavailableIntervals)->values(),
            'averageRating' => number_format((float) Review::query()->where('photographer_id', $photographer->id)->avg('rating'), 1),
        ];
    }

    /** @return array{checkout: mixed, responseWindowLabel: ?string} */
    private function customerPaymentData(Request $request): array
    {
        $checkout = $request->session()->get('fotook.checkout');

        return [
            'checkout' => $checkout,
            'responseWindowLabel' => is_array($checkout) && isset($checkout['starts_at'])
                ? Booking::responseWindowLabel(Carbon::parse($checkout['starts_at']))
                : null,
        ];
    }

    /** @param array<int|string, array<string, mixed>> $schedule */
    private function availabilitySummary(string $mode, array $schedule): string
    {
        if ($mode !== 'custom') {
            return 'Available 24/7 (Flexible Hours)';
        }

        $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $activeDays = [];
        foreach ([1, 2, 3, 4, 5, 6, 0] as $position => $day) {
            $hours = $schedule[$day] ?? null;
            if (is_array($hours) && ($hours['enabled'] ?? false) && isset($hours['start'], $hours['end'])) {
                $activeDays[] = ['day' => $day, 'position' => $position, 'start' => $hours['start'], 'end' => $hours['end']];
            }
        }

        if ($activeDays === []) {
            return 'Available: No working hours set';
        }

        $groups = [];
        foreach ($activeDays as $activeDay) {
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['end_position'] === $activeDay['position'] - 1 && $groups[$last]['start'] === $activeDay['start'] && $groups[$last]['end'] === $activeDay['end']) {
                $groups[$last]['end_day'] = $activeDay['day'];
                $groups[$last]['end_position'] = $activeDay['position'];
                continue;
            }
            $groups[] = ['start_day' => $activeDay['day'], 'end_day' => $activeDay['day'], 'end_position' => $activeDay['position'], 'start' => $activeDay['start'], 'end' => $activeDay['end']];
        }

        $summary = collect($groups)->map(function (array $group) use ($dayNames): string {
            $days = $group['start_day'] === $group['end_day']
                ? $dayNames[$group['start_day']]
                : $dayNames[$group['start_day']].'–'.$dayNames[$group['end_day']];

            return $days.', '.Carbon::createFromFormat('H:i', $group['start'])->format('g:i A').' – '.Carbon::createFromFormat('H:i', $group['end'])->format('g:i A');
        })->implode(' · ');

        return 'Available: '.$summary;
    }

    /** @return array<string, mixed> */
    private function availabilityPageData(User $user, Request $request): array
    {
        $monthValue = $request->query('month');
        $monthNumber = is_string($monthValue) && preg_match('/^\d{4}-(\d{2})$/', $monthValue) ? (int) substr($monthValue, 5, 2) : 0;
        $month = is_string($monthValue) && preg_match('/^\d{4}-\d{2}$/', $monthValue) && $monthNumber >= 1 && $monthNumber <= 12
            ? Carbon::createFromFormat('Y-m', $monthValue)->startOfMonth()
            : now()->startOfMonth();
        $profile = $user->photographerProfile()->firstOrCreate(['user_id' => $user->id]);
        $schedule = $profile->weekly_schedule ?? [];
        $slots = $user->availabilitySlots()->whereBetween('starts_at', [$month->copy()->startOfWeek(), $month->copy()->endOfMonth()->endOfWeek()])->get();
        $bookedDates = Booking::query()->blockingAvailability()->where('photographer_id', $user->id)
            ->whereBetween('session_starts_at', [$month->copy()->startOfWeek(), $month->copy()->endOfMonth()->endOfWeek()])
            ->pluck('session_starts_at')->map(fn ($date): string => Carbon::parse($date)->toDateString());
        $calendar = [];
        $cursor = $month->copy()->startOfWeek();
        $lastDay = $month->copy()->endOfMonth()->endOfWeek();
        while ($cursor->lte($lastDay)) {
            $week = [];
            for ($day = 0; $day < 7; $day++) {
                $date = $cursor->toDateString();
                $daySlots = $slots->filter(fn (AvailabilitySlot $slot): bool => $slot->starts_at->toDateString() === $date);
                $week[] = [
                    'date' => $date,
                    'number' => $cursor->day,
                    'in_month' => $cursor->month === $month->month,
                    'booked' => $bookedDates->contains($date),
                    'unavailable' => $daySlots->contains('status', 'unavailable'),
                    'disabled' => $cursor->lt(today()) || $bookedDates->contains($date),
                ];
                $cursor->addDay();
            }
            $calendar[] = $week;
        }

        return [
            'availability' => $slots->sortBy('starts_at')->values(),
            'availabilityMode' => $profile->availability_mode ?: 'always',
            'weeklySchedule' => $schedule,
            'availabilityMonth' => $month->format('Y-m'),
            'calendarWeeks' => $calendar,
        ];
    }

    private function isBookableTime(User $photographer, Carbon $startsAt, Carbon $endsAt): bool
    {
        $profile = $photographer->photographerProfile;
        if ($profile === null || $startsAt->lte(now()) || $endsAt->lte($startsAt) || $startsAt->minute !== 0 || $startsAt->second !== 0 || ! $startsAt->isSameDay($endsAt->copy()->subSecond())) {
            return false;
        }
        if ($photographer->availabilitySlots()->where('status', 'unavailable')->whereDate('starts_at', $startsAt->toDateString())->exists()) {
            return false;
        }
        if ($profile->availability_mode === 'custom') {
            $day = $profile->weekly_schedule[$startsAt->dayOfWeek] ?? null;
            if (! is_array($day) || ! ($day['enabled'] ?? false)) {
                return false;
            }
            $workStarts = Carbon::parse($startsAt->toDateString().' '.$day['start']);
            $workEnds = Carbon::parse($startsAt->toDateString().' '.$day['end']);
            if ($startsAt->lt($workStarts) || $endsAt->gt($workEnds)) {
                return false;
            }
        }

        return ! Booking::hasScheduleConflict($photographer->id, $startsAt, $endsAt);
    }

    private function verifiedPhotographer(int $id): User
    {
        return User::query()->where('role', 'photographer')->where('status', 'active')->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereIn('verification_status', ['approved', 'verified']))->findOrFail($id);
    }

    private function eligibleComplaintBooking(Request $request): ?Booking
    {
        $booking = $request->integer('booking_id');

        return $request->user()->customerBookings()->with(['photographer', 'package'])->where('status', 'delivered')->where('payment_status', 'held')->when($booking, fn (Builder $query) => $query->whereKey($booking))->latest()->first();
    }

    /** @return array<string, mixed> */
    private function photographerDashboardData(User $user): array
    {
        $bookings = Booking::query()->funded()->where('photographer_id', $user->id);
        $releasedPayments = Payment::query()->where('status', 'released')->whereHas('booking', fn (Builder $booking) => $booking->where('photographer_id', $user->id));
        $reviews = Review::query()->where('photographer_id', $user->id);
        $statusCounts = array_fill_keys(['Pending', 'Active', 'Completed', 'Refunded / Cancelled', 'Disputed'], 0);
        $statusRows = (clone $bookings)->selectRaw("CASE
                WHEN payment_status = 'disputed' OR status = 'disputed' THEN 'Disputed'
                WHEN payment_status = 'refunded' OR status IN ('cancelled', 'rejected_expired') THEN 'Refunded / Cancelled'
                WHEN payment_status = 'released' OR status = 'completed' THEN 'Completed'
                WHEN payment_status = 'held' AND status = 'pending' THEN 'Pending'
                ELSE 'Active'
            END AS dashboard_status, COUNT(*) AS status_count")
            ->groupBy('dashboard_status')->get();
        foreach ($statusRows as $statusRow) {
            $statusCounts[$statusRow->dashboard_status] = (int) $statusRow->status_count;
        }
        $activeStatuses = ['confirmed', 'preparation', 'session', 'editing', 'delivered'];

        return [
            'pendingCount' => (clone $bookings)->where('status', 'pending')->where('payment_status', 'held')->count(),
            'activeCount' => (clone $bookings)->whereIn('status', $activeStatuses)->count(),
            'earnings' => (clone $releasedPayments)->sum('amount'),
            'averageRating' => number_format((float) (clone $reviews)->avg('rating'), 1),
            'recentRequests' => $user->photographerBookings()->funded()->with(['customer', 'package'])->where('status', 'pending')->where('payment_status', 'held')->latest()->take(3)->get(),
            'dashboardGrowth' => [
                'pending' => $this->percentageChange((clone $bookings)->where('status', 'pending')->where('payment_status', 'held'), 'created_at', 'COUNT(*)'),
                'active' => $this->percentageChange((clone $bookings)->whereIn('status', $activeStatuses), 'created_at', 'COUNT(*)'),
                'earnings' => $this->percentageChange(clone $releasedPayments, 'released_at', 'SUM(amount)'),
                'rating' => $this->percentageChange(clone $reviews, 'created_at', 'AVG(rating)'),
            ],
            'earningsTrend' => $this->sixMonthSeries(clone $releasedPayments, 'released_at', 'SUM(amount)'),
            'completedBookingsTrend' => $this->sixMonthSeries(
                (clone $bookings)->where('status', 'completed'),
                'completed_at',
                'COUNT(*)'
            ),
            'bookingStatusBreakdown' => [
                'labels' => array_keys($statusCounts),
                'values' => array_values($statusCounts),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function listingOptions(Request $request, array $filterOptions, array $sortOptions, ?string $searchPlaceholder = null, array $defaults = []): array
    {
        $parameters = $request->query();
        $filters = ['search' => $searchPlaceholder && is_string($parameters['search'] ?? null) ? trim(mb_substr($parameters['search'], 0, 200)) : ''];
        foreach ($filterOptions as $name => $options) {
            $value = array_key_exists($name, $parameters) ? ($parameters[$name] ?? '') : ($defaults[$name] ?? '');
            $filters[$name] = is_string($value) && array_key_exists($value, $options['options']) ? $value : '';
        }
        $sort = $parameters['sort'] ?? 'newest';
        $filters['sort'] = is_string($sort) && array_key_exists($sort, $sortOptions) ? $sort : 'newest';
        $active = $filters['search'] !== '' || $filters['sort'] !== 'newest';
        foreach (array_keys($filterOptions) as $name) {
            $active = $active || $filters[$name] !== ($defaults[$name] ?? '')
                || (array_key_exists($name, $parameters) && $filters[$name] !== '');
        }

        return compact('filters', 'filterOptions', 'sortOptions', 'searchPlaceholder', 'active');
    }

    /** @return array<string, mixed> */
    private function customerComplaintListing(Request $request, User $user): array
    {
        $listing = $this->listingOptions($request, ['status' => ['label' => 'Status', 'options' => [
            '' => 'All statuses', 'open' => 'Open', 'under_review' => 'Under review',
            'resolved_approved' => 'Resolved · refund', 'resolved_rejected' => 'Resolved · release',
        ]]], ['newest' => 'Newest', 'oldest' => 'Oldest'], 'Search complaint, booking, or photographer');
        $query = Complaint::query()->with(['booking', 'photographer'])->where('customer_id', $user->id);
        if ($listing['filters']['status'] !== '') {
            $query->where('status', $listing['filters']['status']);
        }
        $search = $listing['filters']['search'];
        if ($search !== '') {
            $query->where(fn (Builder $complaint) => $complaint->whereLike('reference', "%{$search}%")
                ->orWhereLike('reason', "%{$search}%")->orWhereLike('description', "%{$search}%")
                ->orWhereHas('booking', fn (Builder $booking) => $booking->whereLike('reference', "%{$search}%"))
                ->orWhereHas('photographer', fn (Builder $photographer) => $photographer->whereLike('name', "%{$search}%")));
        }
        $query->orderBy('created_at', $listing['filters']['sort'] === 'oldest' ? 'asc' : 'desc')->orderByDesc('id');

        return ['complaints' => $query->paginate(20)->withQueryString(), 'listing' => $listing];
    }

    /** @return array<string, mixed> */
    private function photographerRequestListing(Request $request, User $user): array
    {
        $listing = $this->listingOptions($request, [], [
            'newest' => 'Soonest expiring', 'oldest' => 'Latest expiring',
        ], 'Search customer, booking, or package');
        $query = $user->photographerBookings()->with(['customer', 'package'])
            ->where('status', 'pending')->where('payment_status', 'held');
        $search = $listing['filters']['search'];
        if ($search !== '') {
            $query->where(fn (Builder $booking) => $booking->whereLike('reference', "%{$search}%")
                ->orWhereLike('package_name', "%{$search}%")
                ->orWhereHas('customer', fn (Builder $customer) => $customer->whereLike('name', "%{$search}%")));
        }
        $direction = $listing['filters']['sort'] === 'oldest' ? 'desc' : 'asc';
        $query->orderByRaw("COALESCE(expires_at, session_starts_at) {$direction}")
            ->orderBy('session_starts_at', $direction)->orderBy('id');

        return ['bookings' => $query->paginate(20)->withQueryString(), 'listing' => $listing];
    }

    /** @return array<string, mixed> */
    private function cancellationListing(Request $request): array
    {
        $listing = $this->listingOptions($request, ['queue' => ['label' => 'Queue', 'options' => [
            '' => 'All queues', 'requests' => 'Pending requests', 'refunds' => 'Pending refunds',
            'compensation' => 'Pending compensation', 'history' => 'History',
        ]]], ['newest' => 'Newest', 'oldest' => 'Oldest'], 'Search booking, customer, photographer, or reason');
        $queue = $listing['filters']['queue'];
        $search = $listing['filters']['search'];
        $direction = $listing['filters']['sort'] === 'oldest' ? 'asc' : 'desc';
        $pendingCancellations = Booking::query()->with(['customer', 'photographer.photographerProfile'])
            ->where('cancellation_status', 'requested');
        $pendingRefunds = Booking::query()->with(['customer', 'photographer.photographerProfile'])
            ->whereNotNull('cancelled_by')->where('refund_status', 'pending_refund');
        $pendingPayouts = Booking::query()->with(['customer', 'photographer.photographerProfile'])
            ->whereNotNull('cancelled_by')->where('refund_status', 'refunded')->where('photographer_comp_amount', '>', 0)
            ->whereNull('payout_paid_at');
        $cancellationHistory = Booking::query()->with(['customer', 'photographer.photographerProfile', 'payments'])
            ->where(fn (Builder $bookings) => $bookings->whereIn('cancellation_status', ['approved', 'rejected'])
                ->orWhereIn('status', ['cancelled', 'rejected']));
        foreach ([$pendingCancellations, $pendingRefunds, $pendingPayouts, $cancellationHistory] as $query) {
            $this->searchCancellationBookings($query, $search);
        }

        return [
            'listing' => $listing,
            'cancellationQueue' => $queue,
            'pendingCancellations' => $queue === 'history' || in_array($queue, ['refunds', 'compensation'], true)
                ? collect() : $pendingCancellations->orderBy('cancelled_at', $direction)->orderByDesc('id')->get(),
            'pendingRefunds' => in_array($queue, ['requests', 'compensation', 'history'], true)
                ? collect() : $pendingRefunds->orderBy('cancelled_at', $direction)->orderByDesc('id')->get(),
            'pendingPayouts' => in_array($queue, ['requests', 'refunds', 'history'], true)
                ? collect() : $pendingPayouts->orderBy('refunded_at', $direction)->orderByDesc('id')->get(),
            'cancellationHistory' => in_array($queue, ['requests', 'refunds', 'compensation'], true)
                ? Booking::query()->whereRaw('1 = 0')->paginate(20)->withQueryString()
                : $cancellationHistory->orderBy('cancelled_at', $direction)->orderByDesc('id')->paginate(20)->withQueryString(),
        ];
    }

    private function searchCancellationBookings(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }
        $query->where(fn (Builder $booking) => $booking->whereLike('reference', "%{$search}%")
            ->orWhereLike('cancel_reason', "%{$search}%")
            ->orWhereHas('customer', fn (Builder $customer) => $customer->whereLike('name', "%{$search}%"))
            ->orWhereHas('photographer', fn (Builder $photographer) => $photographer->whereLike('name', "%{$search}%")));
    }

    /** @return array<string, mixed> */
    private function bookingListing(Request $request, User $user, bool $customer): array
    {
        $statuses = ['' => 'All', 'held' => 'HELD', 'released' => 'RELEASED', 'refunded' => 'REFUNDED', 'disputed' => 'DISPUTED'];
        if ($customer) {
            $statuses = ['' => 'All', 'pending' => 'PAYMENT PENDING', ...array_diff_key($statuses, ['' => true])];
        }
        $listing = $this->listingOptions($request, ['status' => ['label' => 'Payment status', 'options' => $statuses]], [
            'newest' => 'Newest shoot date', 'oldest' => 'Oldest shoot date',
        ], $customer ? 'Search booking, photographer, or package' : 'Search booking, customer, or package');
        $query = Booking::query()->where($customer ? 'customer_id' : 'photographer_id', $user->id)
            ->with(['customer', 'photographer.photographerProfile', 'package', 'payments', 'review']);
        if (! $customer) {
            $query->funded()->whereNot(fn (Builder $booking) => $booking->where('status', 'cancelled')->where('payment_status', 'disputed'));
            $query->whereIn('status', ['confirmed', 'preparation', 'session', 'editing', 'delivered', 'disputed', 'completed', 'refunded', 'cancelled']);
        }
        $status = $listing['filters']['status'];
        $search = $listing['filters']['search'];
        if ($search !== '') {
            $query->where(fn (Builder $booking) => $booking->whereLike('reference', "%{$search}%")
                ->orWhereLike('package_name', "%{$search}%")
                ->orWhereHas($customer ? 'photographer' : 'customer', fn (Builder $person) => $person->whereLike('name', "%{$search}%")));
        }
        if ($status === 'pending') {
            $query->whereIn('payment_status', ['pending', 'unpaid', 'failed']);
        } elseif ($status !== '') {
            $query->where('payment_status', $status);
        }
        if ($customer && $request->session()->has('review_booking') && ! $listing['active']) {
            $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$request->session()->get('review_booking')]);
        }
        $query->orderBy('session_starts_at', $listing['filters']['sort'] === 'oldest' ? 'asc' : 'desc')->orderByDesc('id');

        return ['bookings' => $query->paginate(20)->withQueryString(), 'listing' => $listing];
    }

    /** @return array<string, mixed> */
    private function complaintListing(Request $request): array
    {
        $tab = in_array($request->query('tab'), ['complaints', 'payouts'], true) ? $request->query('tab') : 'complaints';
        $filterOptions = $tab === 'complaints' ? ['status' => ['label' => 'Status', 'options' => [
            '' => 'All statuses', 'open' => 'Open', 'under_review' => 'Under review',
            'resolved_approved' => 'Resolved · refund', 'resolved_rejected' => 'Resolved · release',
            'disputed' => 'Disputed', 'refunded' => 'Refunded', 'released' => 'Released',
        ]]] : ['bank_status' => ['label' => 'Transfer status', 'options' => [
            '' => 'All payout records', 'ready' => 'Bank details ready', 'missing' => 'Bank details missing',
        ]]];
        $listing = $this->listingOptions($request, $filterOptions, ['newest' => 'Newest', 'oldest' => 'Oldest'],
            'Search booking, customer, photographer, or complaint', $tab === 'complaints' ? ['status' => 'open'] : []);
        $search = $listing['filters']['search'];
        if ($tab === 'complaints') {
            $query = Complaint::query()->with(['customer', 'photographer.photographerProfile', 'booking']);
            $status = $listing['filters']['status'];
            if (in_array($status, ['resolved_approved', 'resolved_rejected'], true)) {
                $query->where('status', $status);
            } elseif (in_array($status, ['disputed', 'refunded', 'released'], true)) {
                $query->whereHas('booking', fn (Builder $booking) => $booking->where('payment_status', $status));
            } elseif ($status !== '') {
                $query->where('status', $status);
            }
            if ($search !== '') {
                $query->where(fn (Builder $complaint) => $complaint->whereLike('reference', "%{$search}%")
                    ->orWhereLike('reason', "%{$search}%")->orWhereLike('description', "%{$search}%")
                    ->orWhereHas('booking', fn (Builder $booking) => $booking->whereLike('reference', "%{$search}%"))
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->whereLike('name', "%{$search}%"))
                    ->orWhereHas('photographer', fn (Builder $photographer) => $photographer->whereLike('name', "%{$search}%")));
            }
            $query->orderBy('created_at', $listing['filters']['sort'] === 'oldest' ? 'asc' : 'desc')->orderByDesc('id');
            $complaints = $query->paginate(20)->withQueryString();
        } else {
            $complaints = Complaint::query()->whereRaw('1 = 0')->paginate(20)->withQueryString();
        }

        $readyPayouts = Booking::query()->with(['customer', 'photographer.photographerProfile'])
            ->where('status', 'completed')->where('payment_status', 'released')->whereNull('payout_paid_at')
            ->whereDoesntHave('complaints', fn (Builder $complaints) => $complaints->whereIn('status', ['open', 'under_review']));
        if ($tab === 'payouts' && $listing['filters']['bank_status'] === 'ready') {
            $readyPayouts->whereHas('photographer.photographerProfile', fn (Builder $profile) => $profile
                ->whereNotNull('bank_name')->where('bank_name', '<>', '')
                ->whereNotNull('bank_account_number')->where('bank_account_number', '<>', '')
                ->whereNotNull('bank_account_name')->where('bank_account_name', '<>', ''));
        } elseif ($tab === 'payouts' && $listing['filters']['bank_status'] === 'missing') {
            $readyPayouts->where(fn (Builder $booking) => $booking->whereDoesntHave('photographer.photographerProfile')
                ->orWhereHas('photographer.photographerProfile', fn (Builder $profile) => $profile
                    ->where(fn (Builder $missing) => $missing->whereNull('bank_name')->orWhere('bank_name', '')
                        ->orWhereNull('bank_account_number')->orWhere('bank_account_number', '')
                        ->orWhereNull('bank_account_name')->orWhere('bank_account_name', ''))));
        }
        if ($search !== '' && $tab === 'payouts') {
            $readyPayouts->where(fn (Builder $booking) => $booking->whereLike('reference', "%{$search}%")
                ->orWhereLike('package_name', "%{$search}%")
                ->orWhereHas('customer', fn (Builder $customer) => $customer->whereLike('name', "%{$search}%"))
                ->orWhereHas('photographer', fn (Builder $photographer) => $photographer->whereLike('name', "%{$search}%")));
        }
        $readyPayouts->orderBy('completed_at', $listing['filters']['sort'] === 'oldest' ? 'asc' : 'desc')->orderByDesc('id');

        return ['complaints' => $complaints, 'listing' => $listing, 'complaintsTab' => $tab, 'readyPayouts' => $readyPayouts->paginate(20)->withQueryString()];
    }

    /** @return array<string, mixed> */
    private function accountListing(Request $request): array
    {
        $listing = $this->listingOptions($request, [
            'role' => ['label' => 'Role', 'options' => ['' => 'All roles', 'customer' => 'Customer', 'photographer' => 'Photographer', 'admin' => 'Admin']],
            'verification' => ['label' => 'Verification', 'options' => ['' => 'All statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'account_status' => ['label' => 'Account status', 'options' => ['' => 'All account statuses', 'active' => 'Active', 'suspended' => 'Suspended', 'banned' => 'Banned']],
        ], ['newest' => 'Newest', 'name' => 'Name A–Z'], 'Search name, email, or location');
        $query = User::query()->with('photographerProfile')->withCount([
            'customerBookings',
            'photographerBookings',
            'photographerBookings as completed_sessions_count' => fn (Builder $bookings) => $bookings->where('status', 'completed'),
            'photographerReviews',
        ])->withAvg('photographerReviews', 'rating');
        $this->searchListingUsers($query, $listing['filters']['search']);
        if ($listing['filters']['role'] !== '') {
            $query->where('role', $listing['filters']['role']);
        }
        if ($listing['filters']['account_status'] !== '') {
            $query->where('status', $listing['filters']['account_status']);
        }
        if ($listing['filters']['verification'] !== '') {
            $statuses = $listing['filters']['verification'] === 'approved' ? ['approved', 'verified'] : [$listing['filters']['verification']];
            $query->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereIn('verification_status', $statuses));
        }
        $query->orderBy($listing['filters']['sort'] === 'name' ? 'name' : 'created_at', $listing['filters']['sort'] === 'name' ? 'asc' : 'desc')->orderByDesc('id');

        return ['users' => $query->paginate(20)->withQueryString(), 'listing' => $listing];
    }

    private function searchListingUsers(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }
        $query->where(fn (Builder $user) => $user->whereLike('name', "%{$search}%")
            ->orWhereLike('email', "%{$search}%")
            ->orWhereHas('photographerProfile', fn (Builder $profile) => $profile->whereLike('location', "%{$search}%")
                ->orWhereLike('location_name', "%{$search}%")->orWhereLike('display_name', "%{$search}%")));
    }

    /** @return array<string, mixed> */
    private function verificationListing(Request $request): array
    {
        $parameters = $request->query();
        $tab = in_array($parameters['tab'] ?? '', ['pending', 'verified', 'history'], true) ? $parameters['tab'] : 'pending';
        $status = $parameters['status'] ?? null;
        if (! isset($parameters['tab']) && is_string($status) && $status !== '') {
            $tab = match ($status) {
                'pending' => 'pending',
                'approved' => 'verified',
                'rejected', 'revoked' => 'history',
                default => $tab,
            };
        }
        $filterOptions = $tab === 'history'
            ? ['action' => ['label' => 'Action', 'options' => ['' => 'All', 'approved' => 'Approved', 'rejected' => 'Rejected', 'revoked' => 'Revoked']]]
            : [];
        $sortOptions = $tab === 'verified'
            ? ['newest' => 'Newest verified', 'oldest' => 'Oldest verified', 'name' => 'Name A–Z']
            : ($tab === 'pending' ? ['newest' => 'Newest submitted', 'oldest' => 'Oldest submitted', 'name' => 'Name A–Z']
                : ['newest' => 'Newest', 'oldest' => 'Oldest']);
        $listing = $this->listingOptions($request, $filterOptions, $sortOptions,
            $tab === 'history' ? 'Search photographer, admin, or note' : 'Search name, email, or location');
        if ($tab === 'history' && $listing['filters']['action'] === '' && in_array($status, ['rejected', 'revoked'], true)) {
            $listing['filters']['action'] = $status;
        }
        $search = $listing['filters']['search'];
        $sort = $listing['filters']['sort'];
        $data = [
            'verificationTab' => $tab,
            'listing' => $listing,
            'pendingVerificationCount' => PhotographerVerification::query()->where('status', 'pending')->count(),
            'verifiedPhotographerCount' => PhotographerProfile::query()->whereIn('verification_status', ['approved', 'verified'])->count(),
        ];

        if ($tab === 'pending') {
            $query = PhotographerVerification::query()->with('photographer.photographerProfile')->where('status', 'pending');
            if ($search !== '') {
                $query->whereHas('photographer', function (Builder $photographer) use ($search): void {
                    $photographer->where(fn (Builder $user) => $user->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%")
                        ->orWhereHas('photographerProfile', fn (Builder $profile) => $profile
                            ->whereLike('display_name', "%{$search}%")->orWhereLike('location', "%{$search}%")
                            ->orWhereLike('location_name', "%{$search}%")));
                });
            }
            if ($sort === 'name') {
                $query->orderBy(User::query()->select('name')->whereColumn('users.id', 'photographer_verifications.photographer_id'));
            } else {
                $query->orderByRaw('CASE WHEN submitted_at IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('submitted_at', $sort === 'oldest' ? 'asc' : 'desc');
            }
            $data['verifications'] = $query->orderBy('id')->paginate(20)->withQueryString();
        } elseif ($tab === 'verified') {
            $query = PhotographerProfile::query()->select('photographer_profiles.*')->with('user')
                ->whereIn('verification_status', ['approved', 'verified'])
                ->addSelect(['verified_at' => PhotographerVerification::query()->select('reviewed_at')
                    ->whereColumn('photographer_id', 'photographer_profiles.user_id')->where('status', 'approved')
                    ->orderByDesc('reviewed_at')->limit(1)])
                ->withCasts(['verified_at' => 'datetime']);
            if ($search !== '') {
                $query->whereHas('user', fn (Builder $user) => $this->searchListingUsers($user, $search));
            }
            if ($sort === 'name') {
                $query->orderBy(User::query()->select('name')->whereColumn('users.id', 'photographer_profiles.user_id'));
            } elseif ($sort === 'oldest') {
                $query->orderByRaw('verified_at ASC NULLS LAST');
            } else {
                $query->orderByRaw('verified_at DESC NULLS LAST');
            }
            $data['verifiedPhotographers'] = $query->orderByDesc('id')->paginate(20)->withQueryString();
        } else {
            $query = VerificationLog::query();
            if ($listing['filters']['action'] !== '') {
                $query->where('action', $listing['filters']['action']);
            }
            if ($search !== '') {
                $query->where(fn (Builder $log) => $log->whereLike('photographer_name', "%{$search}%")
                    ->orWhereLike('admin_name', "%{$search}%")->orWhereLike('note', "%{$search}%")
                    ->orWhereHas('photographer', fn (Builder $user) => $user->whereLike('email', "%{$search}%"))
                    ->orWhereHas('admin', fn (Builder $user) => $user->whereLike('email', "%{$search}%")));
            }
            $query->orderBy('created_at', $sort === 'oldest' ? 'asc' : 'desc');
            $data['verificationLogs'] = $query->orderByDesc('id')->paginate(20)->withQueryString();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function adminBookingRecords(Request $request): array
    {
        $listing = $this->listingOptions($request, ['payment_status' => ['label' => 'Payment Status', 'options' => [
            '' => 'All payments', 'unpaid' => 'UNPAID', 'held' => 'HELD', 'released' => 'RELEASED', 'refunded' => 'REFUNDED', 'disputed' => 'DISPUTED',
        ]]], [
            'newest' => 'Newest date', 'oldest' => 'Oldest date', 'booking' => 'Booking ID (A–Z)',
            'customer' => 'Customer (A–Z)', 'payment' => 'Payment status',
        ], 'Search booking, customer, or photographer');
        $search = $listing['filters']['search'];
        $paymentStatus = $listing['filters']['payment_status'];
        $sort = $listing['filters']['sort'];

        $query = Booking::query()->with(['customer', 'photographer.photographerProfile', 'payments', 'complaints']);
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->whereLike('reference', "%{$search}%")
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->whereLike('name', "%{$search}%"))
                    ->orWhereHas('photographer', fn (Builder $photographer) => $photographer->whereLike('name', "%{$search}%"));
            });
        }
        if ($paymentStatus === 'unpaid') {
            $query->whereIn('payment_status', ['unpaid', 'pending', 'failed']);
        } elseif ($paymentStatus !== '') {
            $query->where('payment_status', $paymentStatus);
        }

        match ($sort) {
            'oldest' => $query->orderBy('session_starts_at'),
            'booking' => $query->orderBy('reference'),
            'customer' => $query->orderBy(User::query()->select('name')->whereColumn('users.id', 'bookings.customer_id')),
            'payment' => $query->orderByRaw("CASE WHEN payment_status IN ('unpaid', 'pending', 'failed') THEN 'unpaid' ELSE payment_status END"),
            default => $query->orderByDesc('session_starts_at'),
        };

        return [
            'bookings' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'listing' => $listing,
            'bookingTotal' => Booking::query()->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function adminDashboardData(): array
    {
        $bookingOutcomes = $this->bookingOutcomeCounts();

        return [
            'adminStats' => $this->adminStats(),
            'dashboardGrowth' => [
                'users' => $this->percentageChange(User::query(), 'created_at', 'COUNT(*)'),
                'verified' => $this->percentageChange(
                    PhotographerProfile::query()->whereIn('verification_status', ['approved', 'verified']),
                    'updated_at',
                    'COUNT(*)'
                ),
                'escrow' => $this->percentageChange(Payment::query()->where('status', 'held'), 'paid_at', 'SUM(amount)'),
            ],
            'adminAnalytics' => [
                'bookings' => $this->sixMonthSeries(Booking::query(), 'created_at', 'COUNT(*)'),
                'releasedRevenue' => $this->sixMonthSeries(
                    Booking::query()->where('status', 'completed'),
                    'completed_at',
                    'SUM(platform_fee)'
                ),
                'escrowVolume' => $this->sixMonthSeries(
                    Payment::query()->whereIn('status', ['held', 'disputed', 'released', 'refunded']),
                    'paid_at',
                    'SUM(amount)'
                ),
                'bookingOutcomes' => [
                    'labels' => array_keys($bookingOutcomes),
                    'values' => array_values($bookingOutcomes),
                    'total' => array_sum($bookingOutcomes),
                ],
            ],
        ];
    }

    /** @return array<string, int> */
    private function bookingOutcomeCounts(): array
    {
        $releasedBookings = Booking::query()->funded()->where(fn (Builder $query) => $query->where('payment_status', 'released')->orWhere('status', 'completed'));
        $disputedBookings = Booking::query()->funded()->where(fn (Builder $query) => $query->where('payment_status', 'disputed')
            ->orWhere('status', 'disputed')
            ->orWhereHas('complaints', fn (Builder $complaints) => $complaints->where('status', 'open')))
            ->where('payment_status', '<>', 'released')
            ->where('status', '<>', 'completed');
        $refundedBookings = Booking::query()->funded()->where(fn (Builder $query) => $query->where('payment_status', 'refunded')
            ->orWhereIn('status', ['cancelled', 'rejected_expired']))
            ->whereDoesntHave('complaints', fn (Builder $complaints) => $complaints->where('status', 'open'))
            ->where('payment_status', '<>', 'disputed')
            ->where('payment_status', '<>', 'released')
            ->where('status', '<>', 'completed');
        $escrowBookings = Booking::query()->whereDoesntHave('complaints', fn (Builder $complaints) => $complaints->where('status', 'open'))
            ->where('payment_status', 'held')
            ->whereNotIn('status', ['completed', 'cancelled', 'rejected_expired', 'disputed']);

        return [
            'Released / Completed' => $releasedBookings->count(),
            'Payment Held / Active' => $escrowBookings->count(),
            'Refunded / Cancelled' => $refundedBookings->count(),
            'Disputed / Complaint' => $disputedBookings->count(),
        ];
    }

    /** @param Builder<\Illuminate\Database\Eloquent\Model> $query */
    private function percentageChange(Builder $query, string $dateColumn, string $aggregate): ?float
    {
        [$currentStart, $currentEnd, $previousStart, $previousEnd] = $this->monthToDatePeriods();
        $current = $this->periodAggregate((clone $query)->whereBetween($dateColumn, [$currentStart, $currentEnd]), $aggregate);
        $previous = $this->periodAggregate((clone $query)->whereBetween($dateColumn, [$previousStart, $previousEnd]), $aggregate);

        return $previous > 0 ? round((($current - $previous) / $previous) * 100, 1) : null;
    }

    private function periodAggregate(Builder $query, string $aggregate): float
    {
        preg_match('/^(COUNT|SUM|AVG)\((\*|[a-z_]+)\)$/', $aggregate, $parts);

        return match ($parts[1] ?? null) {
            'COUNT' => (float) $query->count(),
            'SUM' => (float) $query->sum($parts[2]),
            'AVG' => (float) $query->avg($parts[2]),
            default => 0.0,
        };
    }

    /** @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon} */
    private function monthToDatePeriods(): array
    {
        $currentEnd = Carbon::now();
        $currentStart = $currentEnd->copy()->startOfMonth();
        $previousStart = $currentStart->copy()->subMonth();
        $previousEnd = $previousStart->copy()
            ->addDays(min($currentEnd->day, $previousStart->daysInMonth) - 1)
            ->endOfDay();

        return [$currentStart, $currentEnd, $previousStart, $previousEnd];
    }

    /** @return array{labels: array<int, string>, values: array<int, float>} */
    private function sixMonthSeries(Builder $query, string $dateColumn, string $aggregate): array
    {
        $months = collect(range(0, 5))->map(function (int $offset): Carbon {
            return Carbon::now()->startOfMonth()->subMonths(5 - $offset);
        });
        $monthExpression = $this->monthKeyExpression($dateColumn);
        $start = $months->first()->copy();
        $rows = $query->whereNotNull($dateColumn)->where($dateColumn, '>=', $start)
            ->selectRaw($monthExpression.' AS month_key, '.$aggregate.' AS metric_value')
            ->groupByRaw($monthExpression)->get();
        $values = $months->mapWithKeys(fn (Carbon $month): array => [$month->format('Y-m') => 0.0])->all();

        foreach ($rows as $row) {
            if (array_key_exists($row->month_key, $values)) {
                $values[$row->month_key] = (float) $row->metric_value;
            }
        }

        return [
            'labels' => $months->map(fn (Carbon $month): string => $month->format('M'))->all(),
            'values' => array_values($values),
        ];
    }

    private function monthKeyExpression(string $dateColumn): string
    {
        return match (DB::connection()->getDriverName()) {
            'pgsql' => "TO_CHAR(DATE_TRUNC('month', {$dateColumn}), 'YYYY-MM')",
            'mysql', 'mariadb' => "DATE_FORMAT({$dateColumn}, '%Y-%m')",
            default => "strftime('%Y-%m', {$dateColumn})",
        };
    }

    /** @return array<string, int|float> */
    private function adminStats(): array
    {
        return [
            'users' => User::query()->count(),
            'verified' => PhotographerProfile::query()->whereIn('verification_status', ['approved', 'verified'])->count(),
            'pending' => PhotographerVerification::query()->where('status', 'pending')->count(),
            'complaints' => Complaint::query()->where('status', 'open')->count(),
            'escrow' => Payment::query()->where('status', 'held')->sum('amount'),
            'bookings' => Booking::query()->count(),
        ];
    }
}
