<?php

namespace App\Http\Controllers;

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
use App\Services\ColorMoodAnalyzerService;
use App\Services\ImageOptimizerService;
use App\Services\SubjectClassifierService;
use App\Services\SupabaseStorageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
            'customer-payment' => [...$pageData, 'checkout' => $request->session()->get('fotook.checkout')],
            'customer-bookings' => [...$pageData, 'bookings' => $user->customerBookings()->with(['photographer.photographerProfile', 'package', 'payments', 'review'])->latest()->get(), 'reviewBookingId' => $request->session()->get('review_booking')],
            'customer-complaints' => [...$pageData, 'complaints' => Complaint::query()->with('booking')->where('customer_id', $user->id)->latest()->get()],
            'customer-complaint-new' => [...$pageData, 'booking' => $this->eligibleComplaintBooking($request), 'eligibleBookings' => $user->customerBookings()->with(['photographer', 'package'])->where('status', 'delivered')->where('payment_status', 'held')->latest()->get()],
            'photographer-requests' => [...$pageData, 'bookings' => $user->photographerBookings()->with(['customer', 'package'])->where('status', 'pending')->latest()->get()],
            'photographer-dashboard' => [...$pageData, 'pendingCount' => $user->photographerBookings()->where('status', 'pending')->count(), 'activeCount' => $user->photographerBookings()->whereIn('status', ['confirmed', 'preparation', 'session', 'editing', 'delivered'])->count(), 'earnings' => Payment::query()->whereHas('booking', fn (Builder $booking) => $booking->where('photographer_id', $user->id))->where('status', 'released')->sum('amount'), 'averageRating' => number_format((float) Review::query()->where('photographer_id', $user->id)->avg('rating'), 1), 'recentRequests' => $user->photographerBookings()->with(['customer', 'package'])->where('status', 'pending')->latest()->take(3)->get()],
            'photographer-bookings' => [...$pageData, 'bookings' => $user->photographerBookings()->with(['customer', 'package', 'payments'])->whereIn('status', ['confirmed', 'preparation', 'session', 'editing', 'delivered', 'disputed'])->latest()->get()],
            'photographer-profile' => [...$pageData, 'profile' => $user->photographerProfile()->firstOrCreate(['user_id' => $user->id]), 'verification' => $user->verifications()->latest()->first()],
            'photographer-packages' => [...$pageData, 'packages' => $user->packages()->latest()->get()],
            'photographer-portfolio' => [...$pageData, 'portfolioItems' => $user->portfolioItems()->orderBy('sort_order')->latest()->get()],
            'photographer-availability' => [...$pageData, ...$this->availabilityPageData($user, $request)],
            'photographer-reviews' => [...$pageData, 'reviews' => Review::query()->with(['customer', 'booking'])->where('photographer_id', $user->id)->latest()->get()],
            'admin-dashboard' => [...$pageData, 'adminStats' => $this->adminStats(), 'recentExpiredBookings' => Booking::query()->with(['customer', 'photographer'])->where('status', 'rejected_expired')->latest('updated_at')->take(5)->get()],
            'admin-accounts' => [...$pageData, 'users' => User::query()->withCount('customerBookings', 'photographerBookings')->latest()->get()],
            'admin-verify' => [...$pageData, 'verifications' => PhotographerVerification::query()->with(['photographer.photographerProfile', 'reviewer'])->where('status', 'pending')->latest('submitted_at')->get()],
            'admin-bookings' => [...$pageData, 'bookings' => Booking::query()->with(['customer', 'photographer', 'payments'])->latest()->get()],
            'admin-complaints' => [...$pageData, 'complaints' => Complaint::query()->with(['customer', 'photographer', 'booking'])->where('status', 'open')->latest()->get()],
            default => $pageData,
        };
    }

    public function requestBooking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'photographer_id' => ['required', 'integer', 'exists:users,id'],
            'package_id' => ['required', 'integer', 'exists:photographer_packages,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'location' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $photographer = $this->verifiedPhotographer((int) $data['photographer_id']);
        $package = PhotographerPackage::query()->where('photographer_id', $photographer->id)->where('is_active', true)->findOrFail($data['package_id']);
        $startsAt = Carbon::parse($data['starts_at']);
        if ($startsAt->lt(now()->addDays(3))) {
            return back()->withInput()->withErrors(['starts_at' => 'Choose a session at least 3 days from now so the photographer has time to respond.']);
        }
        $endsAt = $startsAt->copy()->addMinutes($package->duration_minutes);
        if (! $this->isBookableTime($photographer, $startsAt, $endsAt)) {
            return back()->withInput()->withErrors(['starts_at' => 'That time is outside the photographer’s schedule or already unavailable.']);
        }

        $request->session()->put('fotook.checkout', [
            'photographer_id' => $photographer->id,
            'package_id' => $package->id,
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
            'location' => $data['location'],
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('customer.payment');
    }

    public function matchPhotographers(Request $request, ColorMoodAnalyzerService $colors, SubjectClassifierService $subjects, ImageOptimizerService $optimizer): JsonResponse
    {
        $data = $request->validate([
            'reference_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:25600'],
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
            report($exception);

            return response()->json(['message' => 'Could not analyze this reference photo. Use a valid JPEG, PNG, or WebP under 25 MB and try again.'], Response::HTTP_UNPROCESSABLE_ENTITY);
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

        $photographers = User::query()->with(['photographerProfile', 'portfolioItems'])
            ->where('role', 'photographer')->where('status', 'active')
            ->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereIn('verification_status', ['approved', 'verified']))
            ->get()->map(function (User $photographer) use ($analysis): ?array {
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
            $package = PhotographerPackage::query()->where('photographer_id', $photographer->id)->where('is_active', true)->findOrFail($checkout['package_id']);
            User::query()->whereKey($photographer->id)->lockForUpdate()->firstOrFail();
            $startsAt = Carbon::parse($checkout['starts_at']);
            $endsAt = Carbon::parse($checkout['ends_at']);
            if ($startsAt->lt(now()->addDays(3))) {
                abort(409, 'This session is now too close to allow the photographer a full response window. Choose another date.');
            }
            if (! $this->isBookableTime($photographer, $startsAt, $endsAt)) {
                abort(409, 'This session time has just become unavailable. Choose another time.');
            }
            if ($startsAt->diffInMinutes($endsAt) < $package->duration_minutes) {
                abort(409, 'The selected time slot is too short for this package.');
            }

            $subtotal = (float) $package->price;
            $fee = round($subtotal * 0.05, 2);
            $paidAt = now();
            $expiresAt = $paidAt->copy()->addHours(72);
            $sessionResponseCutoff = $startsAt->copy()->subHours(12);
            if ($sessionResponseCutoff->lt($expiresAt)) {
                $expiresAt = $sessionResponseCutoff;
            }
            $booking = Booking::query()->create([
                'reference' => 'FT-'.strtoupper(bin2hex(random_bytes(5))),
                'customer_id' => $request->user()->id,
                'photographer_id' => $photographer->id,
                'package_id' => $package->id,
                'package_name' => $package->name,
                'session_starts_at' => $startsAt,
                'session_ends_at' => $endsAt,
                'location' => $checkout['location'],
                'customer_notes' => $checkout['notes'],
                'subtotal' => $subtotal,
                'platform_fee' => $fee,
                'currency' => $package->currency,
                'status' => 'pending',
                'payment_status' => 'held',
                'expires_at' => $expiresAt,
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
            $availability = $photographer->availabilitySlots()->where('starts_at', $startsAt)->first();
            if ($availability !== null) {
                $availability->update(['ends_at' => $endsAt, 'status' => 'booked']);
            } else {
                $photographer->availabilitySlots()->create(['starts_at' => $startsAt, 'ends_at' => $endsAt, 'status' => 'booked']);
            }

            return $booking;
        });

        $request->session()->forget('fotook.checkout');

        return redirect()->route('customer.bookings')->with('status', "Payment simulated and {$booking->reference} is held in escrow.");
    }

    public function respondToBooking(Request $request, Booking $booking): RedirectResponse
    {
        Booking::expirePendingRequests();
        abort_unless($booking->photographer_id === $request->user()->id && $booking->status === 'pending' && $booking->payment_status === 'held', 404);
        $data = $request->validate(['decision' => ['required', Rule::in(['accept', 'reject'])]]);

        $responded = DB::transaction(function () use ($booking, $data): bool {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'pending' || $booking->payment_status !== 'held' || ($booking->expires_at !== null && $booking->expires_at->lte(now()))) {
                return false;
            }
            if ($data['decision'] === 'accept') {
                $booking->update(['status' => 'confirmed', 'accepted_at' => now()]);

                return true;
            }

            $booking->update(['status' => 'cancelled', 'payment_status' => 'refunded']);
            $booking->payments()->where('status', 'held')->update(['status' => 'refunded']);
            AvailabilitySlot::query()->where('photographer_id', $booking->photographer_id)->where('starts_at', $booking->session_starts_at)->update(['status' => 'available']);

            return true;
        });

        if (! $responded) {
            return back()->withErrors(['booking' => 'This request has expired and its escrow has been refunded.']);
        }

        return back()->with('status', 'Booking response saved.');
    }

    public function bookingState(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);
        $booking->refresh();

        return response()->json(['status' => $booking->status, 'payment_status' => $booking->payment_status]);
    }

    public function progress(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->photographer_id === $request->user()->id, 404);
        $data = $request->validate(['direction' => ['required', Rule::in(['next', 'previous'])]]);
        $stages = ['confirmed', 'preparation', 'session', 'editing', 'delivered'];
        $index = array_search($booking->status, $stages, true);

        if ($index === false || $booking->payment_status !== 'held') {
            return back()->withErrors(['booking' => 'This booking cannot be progressed.']);
        }

        $next = $index + ($data['direction'] === 'next' ? 1 : -1);
        if (! isset($stages[$next])) {
            return back()->withErrors(['booking' => 'The booking is already at the end of its timeline.']);
        }

        $booking->update(['status' => $stages[$next]]);

        return back()->with('status', 'Booking timeline updated.');
    }

    public function release(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id && $booking->status === 'delivered' && $booking->payment_status === 'held', 404);

        DB::transaction(function () use ($booking): void {
            $booking->update(['status' => 'completed', 'payment_status' => 'released', 'completed_at' => now()]);
            $booking->payments()->where('status', 'held')->update(['status' => 'released', 'released_at' => now()]);
        });

        return redirect(route('customer.bookings').'#review-'.$booking->id)->with('review_booking', $booking->id)->with('status', 'Payment released. You can now leave a review.');
    }

    public function fileComplaint(Request $request, SupabaseStorageService $storage, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id && $booking->status === 'delivered' && $booking->payment_status === 'held', 404);
        $data = $request->validate([
            'reason' => ['required', 'string', Rule::in(['Photographer no-show', 'Poor photo quality', 'Late delivery', 'Unprofessional behavior', 'Other'])],
            'description' => ['required', 'string', 'max:5000'],
            'evidence.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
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
            DB::transaction(function () use ($booking, $data, $paths, $request): void {
                Complaint::query()->create([
                    'reference' => 'CMT-'.strtoupper(bin2hex(random_bytes(4))),
                    'booking_id' => $booking->id,
                    'customer_id' => $request->user()->id,
                    'photographer_id' => $booking->photographer_id,
                    'reason' => $data['reason'],
                    'description' => $data['description'],
                    'evidence' => $paths,
                    'status' => 'open',
                ]);
                $booking->update(['status' => 'disputed', 'payment_status' => 'disputed']);
                $booking->payments()->where('status', 'held')->update(['status' => 'disputed']);
            });
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                $storage->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('customer.complaints')->with('status', 'Complaint filed. Escrow is frozen while an administrator reviews it.');
    }

    public function resolveComplaint(Request $request, Complaint $complaint): RedirectResponse
    {
        abort_unless($complaint->status === 'open', 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($complaint, $data, $request): void {
            $approved = $data['decision'] === 'approve';
            $complaint->update([
                'status' => $approved ? 'resolved_approved' : 'resolved_rejected',
                'resolution' => $data['resolution'],
                'resolved_at' => now(),
                'assigned_admin_id' => $request->user()->id,
            ]);
            $complaint->booking()->update([
                'status' => $approved ? 'refunded' : 'completed',
                'payment_status' => $approved ? 'refunded' : 'released',
                'completed_at' => $approved ? null : now(),
            ]);
            $complaint->booking->payments()->where('status', 'disputed')->update([
                'status' => $approved ? 'refunded' : 'released',
                'released_at' => $approved ? null : now(),
            ]);
        });

        return back()->with('status', 'Complaint resolved and escrow updated.');
    }

    public function review(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id && $booking->status === 'completed' && $booking->payment_status === 'released', 404);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:3000']]);
        Review::query()->firstOrCreate(['booking_id' => $booking->id], [
            'customer_id' => $request->user()->id,
            'photographer_id' => $booking->photographer_id,
            ...$data,
        ]);

        return back()->with('status', 'Thank you for sharing your review.');
    }

    public function updatePhotographerProfile(Request $request, SupabaseStorageService $storage, ImageOptimizerService $optimizer): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'location' => ['required', 'string', 'max:255'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:100'],
            'specialties' => ['required', 'string', 'max:500'],
            'bio' => ['required', 'string', 'max:5000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $user = $request->user();
        $profile = $user->photographerProfile()->firstOrCreate(['user_id' => $user->id]);
        $profileImages = [];
        foreach (['avatar' => ['avatar_url', 512], 'banner' => ['banner_url', 1920]] as $input => [$column, $maxDimension]) {
            if ($request->hasFile($input)) {
                $profileImages[$column] = $storage->upload(
                    'profiles/'.$user->id.'/'.$input.'.webp',
                    $optimizer->optimize($request->file($input)->getRealPath(), $maxDimension),
                    'image/webp',
                );
            }
        }
        $userData = ['name' => $data['display_name'], 'phone' => $data['phone'] ?? null];
        if (isset($profileImages['avatar_url'])) {
            $userData['avatar_url'] = $profileImages['avatar_url'];
        }
        $user->update($userData);
        $profile->update([
            'display_name' => $data['display_name'], 'location' => $data['location'],
            'years_experience' => $data['years_experience'] ?? null,
            'specialties' => array_values(array_filter(array_map('trim', explode(',', $data['specialties'])))),
            'bio' => $data['bio'],
            ...$profileImages,
        ]);

        return back()->with('status', 'Profile saved.');
    }

    public function requestVerification(Request $request, SupabaseStorageService $storage): RedirectResponse
    {
        $data = $request->validate(['documents' => ['required', 'array', 'min:1'], 'documents.*' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240']]);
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

        return back()->with('status', 'Verification submitted for review.');
    }

    public function verify(Request $request, PhotographerVerification $verification): RedirectResponse
    {
        abort_unless($verification->status === 'pending', 404);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'review_notes' => ['nullable', 'string', 'max:2000']]);
        $status = $data['decision'] === 'approve' ? 'approved' : 'rejected';
        DB::transaction(function () use ($request, $verification, $status, $data): void {
            $verification->update(['status' => $status, 'reviewed_by' => $request->user()->id, 'review_notes' => $data['review_notes'] ?? null, 'reviewed_at' => now()]);
            $verification->photographer->photographerProfile()->update(['verification_status' => $status]);
        });

        return back()->with('status', "Photographer verification {$status}.");
    }

    public function createPackage(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'], 'price' => ['required', 'numeric', 'min:1', 'max:1000000'], 'duration_minutes' => ['required', 'integer', 'min:15', 'max:1440'], 'photo_count' => ['nullable', 'integer', 'min:0', 'max:10000']]);
        $request->user()->packages()->create([...$data, 'currency' => 'MYR', 'is_active' => true]);

        return back()->with('status', 'Package added.');
    }

    public function updatePackage(Request $request, PhotographerPackage $package): RedirectResponse
    {
        abort_unless($package->photographer_id === $request->user()->id, 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'], 'price' => ['required', 'numeric', 'min:1', 'max:1000000'], 'duration_minutes' => ['required', 'integer', 'min:15', 'max:1440'], 'photo_count' => ['nullable', 'integer', 'min:0', 'max:10000'], 'is_active' => ['sometimes', 'boolean']]);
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
                if ($user->availabilitySlots()->where('status', 'booked')->whereDate('starts_at', $date)->exists()
                    || Booking::query()->where('photographer_id', $user->id)->whereIn('payment_status', ['held', 'disputed'])->whereDate('session_starts_at', $date)->exists()) {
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
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:32'], 'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        if ($request->hasFile('avatar')) {
            $data['avatar_url'] = $storage->upload(
                'profiles/'.$request->user()->id.'/avatar.webp',
                $optimizer->optimize($request->file('avatar')->getRealPath(), 512),
                'image/webp',
            );
        }
        $request->user()->update($data);

        return back()->with('status', 'Profile saved.');
    }

    public function createPortfolioItem(
        Request $request,
        ColorMoodAnalyzerService $colors,
        SubjectClassifierService $subjects,
        ImageOptimizerService $optimizer,
        SupabaseStorageService $storage,
    ): RedirectResponse
    {
        $data = $request->validate(['title' => ['nullable', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'], 'images' => ['required', 'array', 'min:1', 'max:20'], 'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:25600']]);
        foreach ($request->file('images') as $image) {
            $path = $image->getRealPath();
            $analysis = [...$colors->analyze($path), ...$subjects->analyze($path)];
            $imageUrl = $storage->upload('portfolio/'.Str::uuid().'.webp', $optimizer->optimize($path), 'image/webp');
            try {
                DB::transaction(function () use ($request, $data, $image, $imageUrl, $analysis): void {
                    $item = $request->user()->portfolioItems()->create([
                        'title' => ($data['title'] ?? null) ?: pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME),
                        'description' => $data['description'] ?? null,
                        'image_url' => $imageUrl,
                    ]);
                    $item->storeAnalysis($analysis);
                });
            } catch (\Throwable $exception) {
                $storage->delete($imageUrl);
                throw $exception;
            }
        }

        return back()->with('status', count($data['images']).' portfolio photo(s) added and analyzed.');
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
        $query = User::query()->with(['photographerProfile', 'packages' => fn ($builder) => $builder->where('is_active', true), 'portfolioItems' => fn ($builder) => $builder->orderBy('sort_order'), 'verifications']);
        $query->where('role', 'photographer')->where('status', 'active')->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereIn('verification_status', ['approved', 'verified']));
        if ($request->filled('q')) {
            $term = '%'.strtolower($request->string('q')->toString()).'%';
            $query->where(fn (Builder $builder) => $builder->whereRaw('LOWER(name) LIKE ?', [$term])->orWhereHas('photographerProfile', fn (Builder $profile) => $profile->whereRaw('LOWER(location) LIKE ?', [$term])->orWhereRaw('LOWER(CAST(specialties AS TEXT)) LIKE ?', [$term])));
        }
        if ($request->filled('location')) {
            $state = $request->string('location')->toString();
            $locationTerms = [
                'Johor' => ['johor', 'johor bahru', 'batu pahat', 'muar', 'kluang'],
                'Kedah' => ['kedah', 'alor setar', 'sungai petani', 'langkawi', 'kulim'],
                'Kelantan' => ['kelantan', 'kota bharu'],
                'Melaka' => ['melaka', 'malacca'],
                'Negeri Sembilan' => ['negeri sembilan', 'seremban', 'port dickson'],
                'Pahang' => ['pahang', 'kuantan', 'cameron highlands', 'bentong'],
                'Penang' => ['penang', 'pulau pinang', 'george town', 'georgetown', 'butterworth'],
                'Perak' => ['perak', 'ipoh', 'taiping', 'teluk intan'],
                'Perlis' => ['perlis', 'kangar'],
                'Sabah' => ['sabah', 'kota kinabalu', 'sandakan', 'tawau'],
                'Sarawak' => ['sarawak', 'kuching', 'miri', 'sibu'],
                'Selangor' => ['selangor', 'shah alam', 'petaling jaya', 'subang jaya', 'klang', 'kajang', 'cyberjaya'],
                'Terengganu' => ['terengganu', 'kuala terengganu', 'dungun'],
                'Kuala Lumpur' => ['kuala lumpur', 'wilayah persekutuan kuala lumpur'],
                'Putrajaya' => ['putrajaya'],
                'Labuan' => ['labuan'],
            ];
            $terms = $locationTerms[$state] ?? [strtolower($state)];

            $query->whereHas('photographerProfile', function (Builder $profile) use ($terms): void {
                $profile->where(function (Builder $locations) use ($terms): void {
                    foreach ($terms as $term) {
                        $locations->orWhereRaw('LOWER(location) LIKE ?', ['%'.strtolower($term).'%']);
                    }
                });
            });
        }
        if ($request->filled('style')) {
            $query->whereHas('photographerProfile', fn (Builder $profile) => $profile->whereRaw('LOWER(CAST(specialties AS TEXT)) LIKE ?', ['%'.strtolower($request->string('style')->toString()).'%']));
        }
        if ($request->filled('max_price') || $request->filled('min_price')) {
            $query->whereHas('packages', function (Builder $package) use ($request): void {
                $package->where('is_active', true);
                if ($request->filled('min_price')) {
                    $package->where('price', '>=', $request->integer('min_price'));
                }
                if ($request->filled('max_price')) {
                    $package->where('price', '<=', $request->integer('max_price'));
                }
            });
        }
        if ($request->filled('available_on')) {
            $query->whereHas('availabilitySlots', fn (Builder $slot) => $slot->where('status', 'available')->whereDate('starts_at', $request->input('available_on')));
        }
        if ($request->filled('min_rating')) {
            $query->whereRaw('(SELECT AVG(rating) FROM reviews WHERE reviews.photographer_id = users.id) >= ?', [$request->float('min_rating')]);
        }

        return $query->get()->map(fn (User $photographer): array => [
            'id' => $photographer->id,
            'name' => $photographer->photographerProfile->display_name ?: $photographer->name,
            'place' => $photographer->photographerProfile->location ?: 'Location not set',
            'style' => implode(', ', $photographer->photographerProfile->specialties ?? []),
            'rating' => number_format((float) Review::query()->where('photographer_id', $photographer->id)->avg('rating'), 1),
            'reviews' => (string) Review::query()->where('photographer_id', $photographer->id)->count(),
            'price' => $photographer->packages->min('price') ? 'MYR '.number_format((float) $photographer->packages->min('price'), 2) : 'MYR 0.00',
            'photo' => $photographer->portfolioItems->first()?->image_url ?: 'photo-1534528741775-53994a69daeb',
            'portfolioItems' => $photographer->portfolioItems,
        ])->all();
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
        $bookedIntervals = $photographer->availabilitySlots()->where('status', 'booked')->where('ends_at', '>', now())->get(['starts_at', 'ends_at'])->map(fn (AvailabilitySlot $slot): array => ['start' => $slot->starts_at->toIso8601String(), 'end' => $slot->ends_at->toIso8601String(), 'status' => 'booked']);
        $bookedIntervals = $bookedIntervals->concat(Booking::query()->where('photographer_id', $photographer->id)->whereIn('payment_status', ['held', 'disputed'])->where('session_starts_at', '>', now())->get(['session_starts_at', 'session_ends_at'])->map(fn (Booking $booking): array => ['start' => $booking->session_starts_at->toIso8601String(), 'end' => ($booking->session_ends_at ?? $booking->session_starts_at->addHour())->toIso8601String(), 'status' => 'booked']));
        $unavailableIntervals = $photographer->availabilitySlots()->where('status', 'unavailable')->where('ends_at', '>', now())->get(['starts_at', 'ends_at'])->map(fn (AvailabilitySlot $slot): array => ['start' => $slot->starts_at->toIso8601String(), 'end' => $slot->ends_at->toIso8601String(), 'status' => 'unavailable']);

        return [
            'photographer' => $photographer,
            'packages' => $photographer->packages,
            'portfolioItems' => $photographer->portfolioItems,
            'reviews' => Review::query()->with('customer')->where('photographer_id', $photographer->id)->latest()->get(),
            'bookingSchedule' => $bookingSchedule,
            'availabilityMode' => $availabilityMode,
            'availabilitySummary' => $this->availabilitySummary($availabilityMode, $bookingSchedule),
            'minimumBookingAt' => now()->addHours(72)->toIso8601String(),
            'blockedIntervals' => $bookedIntervals->concat($unavailableIntervals)->values(),
            'averageRating' => number_format((float) Review::query()->where('photographer_id', $photographer->id)->avg('rating'), 1),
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
        $bookedDates = Booking::query()->where('photographer_id', $user->id)->whereIn('payment_status', ['held', 'disputed'])->whereBetween('session_starts_at', [$month->copy()->startOfWeek(), $month->copy()->endOfMonth()->endOfWeek()])->pluck('session_starts_at')->map(fn ($date): string => Carbon::parse($date)->toDateString());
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
                    'booked' => $daySlots->contains('status', 'booked') || $bookedDates->contains($date),
                    'unavailable' => $daySlots->contains('status', 'unavailable'),
                    'disabled' => $cursor->lt(today()) || $daySlots->contains('status', 'booked') || $bookedDates->contains($date),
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
        if ($profile === null || $startsAt->lte(now()) || $endsAt->lte($startsAt) || $startsAt->minute % 30 !== 0 || $startsAt->second !== 0 || ! $startsAt->isSameDay($endsAt->copy()->subSecond())) {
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

        $slotConflict = $photographer->availabilitySlots()->where('status', 'booked')
            ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists();
        $bookingConflict = Booking::query()->where('photographer_id', $photographer->id)
            ->whereIn('payment_status', ['held', 'disputed'])
            ->where('session_starts_at', '<', $endsAt)
            ->where(function (Builder $booking) use ($startsAt): void {
                $booking->where('session_ends_at', '>', $startsAt)
                    ->orWhere(function (Builder $legacyBooking) use ($startsAt): void {
                        $legacyBooking->whereNull('session_ends_at')->where('session_starts_at', '>', $startsAt->copy()->subHour());
                    });
            })
            ->exists();

        return ! $slotConflict && ! $bookingConflict;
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

    /** @return array<string, int|float> */
    private function adminStats(): array
    {
        return [
            'users' => User::query()->count(),
            'verified' => PhotographerProfile::query()->whereIn('verification_status', ['approved', 'verified'])->count(),
            'pending' => PhotographerVerification::query()->where('status', 'pending')->count(),
            'complaints' => Complaint::query()->where('status', 'open')->count(),
            'escrow' => Payment::query()->whereIn('status', ['held', 'disputed'])->sum('amount'),
            'bookings' => Booking::query()->count(),
        ];
    }
}
