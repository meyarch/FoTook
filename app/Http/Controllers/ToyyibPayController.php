<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PhotographerPackage;
use App\Models\User;
use App\Notifications\PortalNotification;
use App\Services\LocationDistance;
use App\Services\PortalNotificationDispatcher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ToyyibPayController extends Controller
{
    /**
     * Step 1: Create the pending booking/payment from session checkout,
     * create the toyyibPay bill, and redirect the customer to toyyibPay.
     */
    public function initiate(Request $request): RedirectResponse
    {
        $checkout = $request->session()->get('fotook.checkout');

        if (! is_array($checkout)) {
            return redirect()->route('customer.discover')
                ->withErrors(['booking' => 'Choose a photographer and available session first.']);
        }

        $booking = DB::transaction(function () use ($checkout, $request): Booking {
            $photographer = User::query()->findOrFail((int) $checkout['photographer_id']);
            $profile = $photographer->photographerProfile;
            abort_unless($profile && in_array($profile->verification_status, ['approved', 'verified'], true), 409, 'This photographer is no longer available for new bookings.');
            if ($profile && $profile->latitude !== null && $profile->longitude !== null) {
                $distance = LocationDistance::fromProfile($profile, $checkout['session_latitude'] ?? null, $checkout['session_longitude'] ?? null);
                if ($distance === null || $distance > (float) $profile->coverage_radius_km + 0.1) {
                    abort(409, 'The shoot location is outside the photographer’s current coverage. Choose another location.');
                }
            }
            $package = PhotographerPackage::query()
                ->where('photographer_id', $photographer->id)
                ->where('is_active', true)
                ->findOrFail($checkout['package_id']);

            $startsAt = Carbon::parse($checkout['starts_at']);
            $endsAt = Carbon::parse($checkout['ends_at']);
            abort_unless($startsAt->gt(now()->addHours(2)), 409, 'This session is less than 2 hours away. Choose another time.');
            $subtotal = (float) $package->price;
            $fee = round($subtotal * 0.05, 2);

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
                'customer_notes' => $checkout['notes'] ?? null,
                'subtotal' => $subtotal,
                'platform_fee' => $fee,
                'currency' => $package->currency,
                'status' => 'pending',
                'payment_status' => 'pending', // flips to 'held' once toyyibPay confirms
                'expires_at' => Booking::calculateResponseDeadline($startsAt),
            ]);

            $booking->payments()->create([
                'provider' => 'toyyibpay',
                'provider_reference' => null,
                'amount' => $subtotal + $fee,
                'currency' => $package->currency,
                'status' => 'pending',
                'paid_at' => null,
                'metadata' => ['method' => 'toyyibpay'],
            ]);

            return $booking;
        });

        $billCode = $this->createBill($booking, $request->user());
        $request->session()->forget('fotook.checkout');
        if (! $billCode) {
            return redirect()->route('customer.bookings')->withErrors(['payment' => 'Could not create the payment bill. You can retry from My Bookings.']);
        }

        return redirect()->away(config('services.toyyibpay.base_url')."/{$billCode}");
    }

    private function createBill(Booking $booking, User $user): ?string
    {
        $baseUrl = config('services.toyyibpay.base_url');
        $totalAmount = (float) $booking->subtotal + (float) $booking->platform_fee;
        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(8)->post("{$baseUrl}/index.php/api/createBill", [
            'userSecretKey' => config('services.toyyibpay.secret_key'),
            'categoryCode' => config('services.toyyibpay.category_code'),
            'billName' => "FoTook {$booking->reference}",
            'billDescription' => "Photography booking payment ({$booking->package_name})",
            'billPriceSetting' => 1,
            'billPayorInfo' => 1,
            'billAmount' => (int) round($totalAmount * 100),
            'billReturnUrl' => route('payments.toyyibpay.return'),
            'billCallbackUrl' => route('payments.toyyibpay.callback'),
            'billExternalReferenceNo' => $booking->reference,
            'billTo' => $user->name,
            'billEmail' => $user->email,
            'billPhone' => $user->phone ?: '0123456789',
            'billPaymentChannel' => '0',
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return null;
        }

        $billCode = $response->json('0.BillCode');

        if (! $response->successful() || ! is_string($billCode) || $billCode === '') {
            return null;
        }

        $booking->update([
            'payment_reference' => $billCode,
            'payment_status' => 'pending',
            'expires_at' => Booking::calculateResponseDeadline($booking->session_starts_at),
        ]);
        $payment = $booking->payments()->whereNull('provider_reference')->where('status', 'pending')->latest('id')->first();
        if ($payment) {
            $payment->update(['provider_reference' => $billCode]);
        } else {
            $booking->payments()->create([
                'provider' => 'toyyibpay', 'provider_reference' => $billCode,
                'amount' => $totalAmount, 'currency' => $booking->currency, 'status' => 'pending',
                'metadata' => ['method' => 'toyyibpay'],
            ]);
        }

        return $billCode;
    }

    public function pay(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);
        abort_unless($booking->status === 'pending' && ! $booking->isFunded(), 409);

        $reference = $booking->payment_reference;
        $status = $reference ? $this->verifyBill($reference, $booking) : 'failed';
        if ($status === 'paid') {
            return redirect()->route('customer.bookings.receipt', $booking);
        }
        if ($status === 'review') {
            return redirect()->route('customer.bookings')->withErrors(['payment' => 'Your payment needs Admin review.']);
        }
        if ($status === 'unavailable') {
            return redirect()->route('customer.bookings')->withErrors(['payment' => 'Payment verification is temporarily unavailable. Please try again.']);
        }

        $billCode = DB::transaction(function () use ($booking, $request, $reference, $status): ?string {
            $photographer = User::query()->whereKey($booking->photographer_id)->lockForUpdate()->firstOrFail();
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($booking->status === 'pending' && ! $booking->isFunded(), 409);
            abort_unless(in_array($photographer->photographerProfile?->verification_status, ['approved', 'verified'], true), 409, 'This photographer is no longer available for new bookings.');
            if ($booking->session_starts_at->lte(now()->addHours(2)) || Booking::hasScheduleConflict(
                $booking->photographer_id, $booking->session_starts_at, $booking->sessionEnd(), $booking->id
            )) {
                return null;
            }
            if ($booking->payment_reference && ($booking->payment_reference !== $reference
                || ($status === 'pending' && (! $booking->expires_at || $booking->expires_at->isFuture())))) {
                return $booking->payment_reference;
            }

            return $this->createBill($booking, $request->user());
        });

        if (! $billCode) {
            return redirect()->route('customer.bookings')->withErrors(['payment' => 'The time is unavailable or the payment bill could not be created. Please try again.']);
        }

        return redirect()->away(config('services.toyyibpay.base_url')."/{$billCode}");
    }

    public function cancelUnpaid(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);
        abort_unless($booking->status === 'pending' && ! $booking->isFunded(), 409);
        if ($booking->payment_reference) {
            $status = $this->verifyBill($booking->payment_reference, $booking);
            if ($status === 'paid') {
                return redirect()->route('customer.bookings.receipt', $booking);
            }
            if (in_array($status, ['unavailable', 'review'], true)) {
                return redirect()->route('customer.bookings')->withErrors(['payment' => 'Payment could not be cleared for cancellation. Please try again or contact support.']);
            }
        }

        DB::transaction(function () use ($booking): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($booking->status === 'pending' && ! $booking->isFunded(), 409);
            $booking->update(['status' => 'cancelled']);
        });

        return redirect()->route('customer.bookings')->with('status', 'Unpaid booking cancelled.');
    }

    /**
     * Step 2: Customer browser redirect after paying on toyyibPay.
     */
    public function return(Request $request): RedirectResponse
    {
        $billCode = $request->query('billcode');
        $booking = $this->bookingForBill($billCode);

        if (! $booking) {
            return redirect()->route('customer.bookings')
                ->withErrors(['payment' => 'Payment reference not found.']);
        }

        $status = $this->verifyBill($billCode, $booking);

        if ($status === 'paid') {
            return redirect()->route('customer.bookings.receipt', $booking);
        }
        if ($status === 'review') {
            return redirect()->route('customer.bookings')->withErrors(['payment' => 'Your payment needs Admin review.']);
        }

        if ($status === 'unavailable') {
            return redirect()->route('customer.bookings')->withErrors(['payment' => 'Payment verification is temporarily unavailable. Please try again.']);
        }

        if ($status === 'pending') {
            return redirect()->route('customer.bookings')
                ->with('status', "Payment for {$booking->reference} is pending confirmation.");
        }

        return redirect()->route('customer.bookings')
            ->withErrors(['payment' => "Payment for {$booking->reference} was not completed."]);
    }

    /**
     * Step 3: Server-to-server webhook called by toyyibPay.
     */
    public function callback(Request $request)
    {
        $billCode = $request->input('billcode');
        $booking = $this->bookingForBill($billCode);

        if (! $booking) {
            return response('Booking not found', 404);
        }

        if ($this->verifyBill($billCode, $booking) === 'unavailable') {
            return response('Payment verification unavailable', 503);
        }

        return response('OK', 200);
    }

    private function bookingForBill(?string $billCode): ?Booking
    {
        if (! $billCode) {
            return null;
        }

        return Payment::query()->where('provider', 'toyyibpay')->where('provider_reference', $billCode)->first()?->booking
            ?? Booking::query()->where('payment_reference', $billCode)->first();
    }

    /**
     * Verify transaction status directly with toyyibPay and update
     * booking, payment, and photographer availability slot atomically.
     */
    private function verifyBill(?string $billCode, Booking $booking): string
    {
        if (! $billCode) {
            return 'failed';
        }

        $baseUrl = config('services.toyyibpay.base_url');
        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(8)->post("{$baseUrl}/index.php/api/getBillTransactions", [
                'billCode' => $billCode,
                'userSecretKey' => config('services.toyyibpay.secret_key'),
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return 'unavailable';
        }
        if (! $response->successful()) {
            Log::warning('ToyyibPay transaction lookup returned an unsuccessful response.', [
                'bill_code' => $billCode,
                'status' => $response->status(),
            ]);

            return 'unavailable';
        }
        $transactions = $response->json();

        if (! is_array($transactions) || empty($transactions)) {
            return 'pending';
        }

        $latest = $transactions[0];
        $statusCode = (string) ($latest['billpaymentStatus'] ?? '');

        if ($statusCode === '1') {
            if (! $this->transactionAmountMatches($latest['billpaymentAmount'] ?? null, $booking)) {
                Log::warning('ToyyibPay confirmed a transaction with a missing or mismatched amount.', [
                    'booking_id' => $booking->id,
                    'bill_code' => $billCode,
                    'expected_amount_myr' => (float) $booking->subtotal + (float) $booking->platform_fee,
                    'returned_amount' => $latest['billpaymentAmount'] ?? null,
                ]);

                return $this->markAmountMismatchForReview($booking, $billCode, $latest['billpaymentAmount'] ?? null);
            }

            return DB::transaction(function () use ($booking, $billCode): string {
                User::query()->whereKey($booking->photographer_id)->lockForUpdate()->firstOrFail();
                $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
                $payment = $booking->payments()->where('provider_reference', $billCode)->first();
                if ($payment && in_array($payment->status, Booking::FUNDED_STATUSES, true)) {
                    return $payment->status === 'disputed' ? 'review' : 'paid';
                }
                if ($booking->isFunded() && $booking->payment_reference === $billCode) {
                    return $booking->payment_status === 'disputed' ? 'review' : 'paid';
                }

                $conflict = $booking->isFunded() || $booking->status !== 'pending'
                    || $booking->session_starts_at->lte(now()->addHours(2))
                    || Booking::hasScheduleConflict($booking->photographer_id, $booking->session_starts_at, $booking->sessionEnd(), $booking->id);
                if ($conflict) {
                    if ($payment) {
                        $payment->update(['status' => 'disputed', 'paid_at' => now()]);
                    } else {
                        $booking->payments()->create([
                            'provider' => 'toyyibpay', 'provider_reference' => $billCode,
                            'amount' => (float) $booking->subtotal + (float) $booking->platform_fee,
                            'currency' => $booking->currency, 'status' => 'disputed', 'paid_at' => now(),
                        ]);
                    }
                    if (! $booking->isFunded()) {
                        $booking->update(['status' => 'cancelled', 'payment_status' => 'disputed']);
                    }
                    User::query()->where('role', 'admin')->each(fn (User $admin) => $this->notifyUser(
                        $admin,
                        new PortalNotification('Payment needs review', "{$booking->reference} was paid after its slot became unavailable.", '/admin/complaints', '!')
                    ));

                    return 'review';
                }

                if ($booking->payment_reference !== $billCode) {
                    $booking->update(['payment_reference' => $billCode]);
                }
                $paidAt = now();
                $booking->update([
                    'payment_status' => 'held',
                    'expires_at' => Booking::calculateResponseDeadline($booking->session_starts_at, $paidAt),
                ]);

                $payment ??= $booking->payments()->whereNull('provider_reference')->where('status', 'pending')->first();
                if ($payment) {
                    $payment->update(['provider_reference' => $billCode, 'status' => 'held', 'paid_at' => $paidAt]);
                } else {
                    $booking->payments()->create([
                        'provider' => 'toyyibpay', 'provider_reference' => $billCode,
                        'amount' => (float) $booking->subtotal + (float) $booking->platform_fee,
                        'currency' => $booking->currency, 'status' => 'held', 'paid_at' => $paidAt,
                    ]);
                }

                $this->notifyUser($booking->photographer, new PortalNotification(
                    'New paid booking request', "{$booking->reference} is paid and awaiting your response.", '/photographer/requests', '↗'
                ));
                $this->notifyUser($booking->customer, new PortalNotification(
                    'Payment confirmed', "Payment for {$booking->reference} is held safely.", '/customer/bookings', '✓'
                ));

                return 'paid';
            });
        }

        if ($statusCode === '3') {
            Payment::query()->where('provider_reference', $billCode)->where('status', 'pending')->update(['status' => 'failed']);
            $failed = Booking::query()->whereKey($booking->id)->where('payment_reference', $billCode)
                ->whereIn('payment_status', ['pending', 'unpaid'])->update(['payment_status' => 'failed']);
            if ($failed > 0) {
                $this->notifyUser($booking->customer, new PortalNotification(
                    'Payment failed', "Payment for {$booking->reference} did not complete. You can retry from My Bookings.", '/customer/bookings', '!'
                ));
            }
        }

        return $statusCode === '2' ? 'pending' : 'failed';
    }

    private function transactionAmountMatches(mixed $returnedAmount, Booking $booking): bool
    {
        if (! is_numeric($returnedAmount) || ! is_finite((float) $returnedAmount) || (float) $returnedAmount <= 0) {
            return false;
        }

        $expectedCents = (int) round(((float) $booking->subtotal + (float) $booking->platform_fee) * 100);
        $amount = (float) $returnedAmount;

        return (int) round($amount * 100) === $expectedCents || (int) round($amount) === $expectedCents;
    }

    private function markAmountMismatchForReview(Booking $booking, string $billCode, mixed $returnedAmount): string
    {
        return DB::transaction(function () use ($booking, $billCode, $returnedAmount): string {
            User::query()->whereKey($booking->photographer_id)->lockForUpdate()->firstOrFail();
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $payment = $booking->payments()->where('provider_reference', $billCode)->first();

            if (($payment && in_array($payment->status, Booking::FUNDED_STATUSES, true)) || $booking->payment_status === 'disputed') {
                return 'review';
            }

            $paymentData = [
                'provider_reference' => $billCode,
                'status' => 'disputed',
                'paid_at' => now(),
                'metadata' => [
                    ...($payment?->metadata ?? []),
                    'amount_mismatch' => true,
                    'expected_amount_myr' => (float) $booking->subtotal + (float) $booking->platform_fee,
                    'returned_billpayment_amount' => $returnedAmount,
                ],
            ];

            if ($payment) {
                $payment->update($paymentData);
            } else {
                $payment = $booking->payments()->whereNull('provider_reference')->where('status', 'pending')->first();
                if ($payment) {
                    $payment->update($paymentData);
                } else {
                    $booking->payments()->create([
                        'provider' => 'toyyibpay',
                        ...$paymentData,
                        'amount' => (float) $booking->subtotal + (float) $booking->platform_fee,
                        'currency' => $booking->currency,
                    ]);
                }
            }

            $booking->update(['status' => 'disputed', 'payment_status' => 'disputed']);
            User::query()->where('role', 'admin')->each(fn (User $admin) => $this->notifyUser(
                $admin,
                new PortalNotification('Payment needs review', "{$booking->reference} has a payment amount mismatch.", '/admin/complaints', '!')
            ));
            $this->notifyUser($booking->customer, new PortalNotification(
                'Payment needs review', "Payment for {$booking->reference} needs administrator review.", '/customer/bookings', '!'
            ));

            return 'review';
        });
    }

    private function notifyUser(User $user, PortalNotification $notification): void
    {
        app(PortalNotificationDispatcher::class)->sendAfterResponse($user, $notification);
    }
}
