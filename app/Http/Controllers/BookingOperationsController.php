<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\AvailabilitySlot;
use App\Models\PhotographerProfile;
use App\Models\User;
use App\Notifications\PortalNotification;
use App\Services\PortalNotificationDispatcher;
use App\Services\SupabaseStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class BookingOperationsController extends Controller
{
    public function customerCancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 403);
        abort_unless(in_array($booking->status, ['pending', 'confirmed', 'preparation'], true)
            && $booking->session_starts_at->isFuture() && $booking->payment_status === 'held', 409);

        $rules = [
            'bank_name' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:100'],
            'account_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ];
        if ($booking->status !== 'pending') {
            $rules['reason'] = ['required', 'string', 'max:2000'];
        }
        $data = $request->validate($rules);

        $result = DB::transaction(function () use ($booking, $data, $request): string {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->customer_id === $request->user()->id, 403);
            abort_unless(in_array($locked->status, ['pending', 'confirmed', 'preparation'], true)
                && $locked->session_starts_at->isFuture() && $locked->payment_status === 'held', 409);

            $isPending = $locked->status === 'pending';
            $isAtLeast72Hours = $locked->session_starts_at->greaterThanOrEqualTo(now()->addHours(72));
            $isImmediate = $isPending || $isAtLeast72Hours;
            $amounts = $this->cancellationAmounts($locked, $isPending);
            $locked->update([
                'cancelled_by' => 'customer',
                'cancel_reason' => $data['reason'] ?? null,
                'cancelled_at' => now(),
                'cancellation_status' => $isImmediate ? 'approved' : 'requested',
                'refund_status' => $isImmediate ? 'pending_refund' : 'none',
                ...($isImmediate ? $amounts : []),
                'status' => $isImmediate ? 'cancelled' : $locked->status,
                'refund_bank_name' => $data['bank_name'],
                'refund_account_number' => $data['account_number'],
                'refund_account_name' => $data['account_name'],
                'refund_phone' => $data['phone'] ?? null,
            ]);
            if ($isImmediate && ! $isPending) {
                $this->releaseBookedSlot($locked);
            }

            return $isImmediate ? 'pending_refund' : 'requested';
        });

        $this->notifyUser($booking->photographer, new PortalNotification(
            $result === 'requested' ? 'Cancellation requested' : 'Booking cancelled',
            $result === 'requested'
                ? "{$booking->reference} has a customer cancellation request for Admin review."
                : "{$booking->reference} was cancelled. The refund is queued for manual processing.",
            '/photographer/bookings', '!'
        ));
        $this->notifyAdmins(
            $result === 'requested' ? 'Cancellation needs review' : 'Refund needs processing',
            $result === 'requested'
                ? "{$booking->reference} has a customer cancellation request."
                : "{$booking->reference} was cancelled and its refund is waiting for processing.",
            '/admin/bookings', $result === 'requested' ? '!' : '$'
        );

        return back()->with('status', $result === 'requested'
            ? 'Cancellation request sent for Admin review.'
            : 'Booking cancelled. Admin will process the refund.');
    }

    public function saveRefundDetails(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 403);
        abort_unless($booking->refund_status === 'pending_refund', 409);
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:100'],
            'account_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);
        $booking->update([
            'refund_bank_name' => $data['bank_name'],
            'refund_account_number' => $data['account_number'],
            'refund_account_name' => $data['account_name'],
            'refund_phone' => $data['phone'] ?? null,
        ]);
        $this->notifyAdmins('Refund bank details saved', "Refund transfer details for {$booking->reference} are ready.", '/admin/bookings', '$');

        return back()->with('status', 'Refund bank details saved.');
    }

    public function photographerCancelRequest(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->photographer_id === $request->user()->id, 403);
        abort_unless(in_array($booking->status, ['confirmed', 'preparation'], true) && $booking->session_starts_at->isFuture(), 409);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        DB::transaction(function () use ($booking, $request, $data): void {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->photographer_id === $request->user()->id, 403);
            abort_unless(in_array($locked->status, ['confirmed', 'preparation'], true) && $locked->session_starts_at->isFuture(), 409);
            abort_if($locked->cancellation_status === 'requested', 409);
            $locked->update([
                'cancelled_by' => 'photographer',
                'cancel_reason' => $data['reason'],
                'cancelled_at' => now(),
                'cancellation_status' => 'requested',
            ]);
        });

        $this->notifyUser($booking->customer, new PortalNotification(
            'Photographer requested cancellation', "{$booking->reference} has a photographer cancellation request for Admin review.",
            '/customer/bookings', '!'
        ));
        $this->notifyAdmins('Cancellation needs review', "{$booking->reference} has a photographer cancellation request.", '/admin/bookings', '!');

        return back()->with('status', 'Cancellation request sent for Admin review.');
    }

    public function deliver(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->photographer_id === $request->user()->id, 403);
        abort_unless(in_array($booking->status, ['confirmed', 'preparation', 'session', 'editing'], true)
            && $booking->cancellation_status !== 'requested', 409);
        $data = $request->validate(['delivery_link' => ['required', 'url', 'starts_with:https://', 'max:2048']]);
        $booking->update(['delivery_link' => $data['delivery_link'], 'status' => 'delivered']);

        $this->notifyUser($booking->customer, new PortalNotification(
            'Photos are ready', "Your photographer shared the delivery link for {$booking->reference}.",
            '/customer/bookings', '✓'
        ));

        return back()->with('status', 'Delivery link sent to the customer.');
    }

    public function reviewCancellation(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])]]);
        $customer = null;
        $photographer = null;

        DB::transaction(function () use ($booking, $request, $data, &$customer, &$photographer): void {
            $locked = Booking::query()->with(['customer', 'photographer'])->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->cancellation_status === 'requested', 409);
            $customer = $locked->customer;
            $photographer = $locked->photographer;

            if ($data['decision'] === 'reject') {
                $locked->update(['cancellation_status' => 'rejected']);

                return;
            }

            $photographerRequest = $locked->cancelled_by === 'photographer';
            $locked->update([
                'status' => 'cancelled',
                'cancellation_status' => 'approved',
                'refund_status' => 'pending_refund',
                ...$this->cancellationAmounts($locked, $photographerRequest),
            ]);
            $this->releaseBookedSlot($locked);

            if ($photographerRequest) {
                PhotographerProfile::query()->where('user_id', $locked->photographer_id)->increment('cancellation_strikes');
            }
        });

        $approved = $data['decision'] === 'approve';
        $this->notifyUser($customer, new PortalNotification(
            $approved ? 'Cancellation approved' : 'Cancellation declined',
            $approved
                ? "{$booking->reference} was cancelled. Admin will process the refund."
                : "The cancellation request for {$booking->reference} was declined.",
            '/customer/bookings', $approved ? '$' : '!'
        ));
        if ($booking->cancelled_by === 'photographer') {
            $this->notifyUser($photographer, new PortalNotification(
                $approved ? 'Cancellation approved' : 'Cancellation declined',
                $approved ? "{$booking->reference} was cancelled. Admin will process the customer's refund." : "The cancellation request for {$booking->reference} was declined.",
                '/photographer/bookings', $approved ? '$' : '!'
            ));
        }

        return back()->with('status', $approved ? 'Cancellation approved.' : 'Cancellation request declined.');
    }

    public function markRefunded(Request $request, SupabaseStorageService $storage, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480']]);
        abort_unless($booking->refund_status === 'pending_refund', 409);
        abort_unless(filled($booking->refund_bank_name) && filled($booking->refund_account_number) && filled($booking->refund_account_name), 409, 'Customer refund bank details are required.');
        $file = $data['receipt'];
        $path = 'refunds/'.$booking->id.'/'.Str::uuid().'.'.$file->extension();
        $storedPath = $storage->uploadPrivate($path, file_get_contents($file->getRealPath()), $file->getMimeType(), config('services.supabase.receipts_bucket'));

        try {
            DB::transaction(function () use ($booking, $storedPath): void {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->refund_status === 'pending_refund', 409);
                $locked->update(['refund_status' => 'refunded', 'refunded_at' => now(), 'refund_receipt_path' => $storedPath, 'payment_status' => 'refunded']);
                $locked->payments()->whereIn('status', ['held', 'disputed'])->update(['status' => 'refunded']);
            });
        } catch (\Throwable $exception) {
            $storage->delete($storedPath);

            throw $exception;
        }

        $this->notifyUser($booking->customer, new PortalNotification(
            'Refund processed', "Admin marked the refund for {$booking->reference} as paid and attached its receipt.",
            '/customer/bookings', '$'
        ));

        return back()->with('status', 'Refund marked as paid.');
    }

    public function markPayoutPaid(Request $request, SupabaseStorageService $storage, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480']]);
        $isCancellationCompensation = (float) $booking->photographer_comp_amount > 0 && $booking->refund_status === 'refunded';
        $isRegularPayout = $booking->status === 'completed' && $booking->payment_status === 'released'
            && ! $booking->complaints()->whereIn('status', ['open', 'under_review'])->exists();
        abort_unless(($isCancellationCompensation || $isRegularPayout) && $booking->payout_receipt_path === null && $booking->payout_paid_at === null, 409);
        $profile = PhotographerProfile::query()->where('user_id', $booking->photographer_id)->first();
        abort_unless(filled($profile?->bank_name) && filled($profile?->bank_account_number) && filled($profile?->bank_account_name), 409, 'Photographer payout bank details are required.');
        $file = $data['receipt'];
        $path = 'payouts/'.$booking->id.'/'.Str::uuid().'.'.$file->extension();
        $storedPath = $storage->uploadPrivate($path, file_get_contents($file->getRealPath()), $file->getMimeType(), config('services.supabase.receipts_bucket'));

        try {
            DB::transaction(function () use ($booking, $storedPath, $isCancellationCompensation): void {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->payout_receipt_path === null && $locked->payout_paid_at === null, 409);
                if ($isCancellationCompensation) {
                    abort_unless((float) $locked->photographer_comp_amount > 0 && $locked->refund_status === 'refunded', 409);
                    $amounts = [];
                } else {
                    abort_unless($locked->status === 'completed' && $locked->payment_status === 'released'
                        && ! $locked->complaints()->whereIn('status', ['open', 'under_review'])->exists(), 409);
                    $total = round((float) $locked->subtotal + (float) $locked->platform_fee, 2);
                    $platformFee = round($total * 0.05, 2);
                    $amounts = ['platform_fee_amount' => $platformFee, 'photographer_comp_amount' => round($total - $platformFee, 2)];
                }
                $locked->update(['payout_receipt_path' => $storedPath, 'payout_paid_at' => now(), ...$amounts]);
            });
        } catch (\Throwable $exception) {
            $storage->delete($storedPath);

            throw $exception;
        }

        $this->notifyUser($booking->photographer, new PortalNotification(
            $isCancellationCompensation ? 'Cancellation compensation paid' : 'Booking payout paid',
            $isCancellationCompensation
                ? "Admin marked the compensation for {$booking->reference} as paid and attached its receipt."
                : "Admin marked the payout for {$booking->reference} as paid and attached its receipt.",
            '/photographer/bookings', '$'
        ));

        return back()->with('status', $isCancellationCompensation ? 'Photographer compensation marked as paid.' : 'Photographer payout marked as paid.');
    }

    public function refundReceipt(Request $request, SupabaseStorageService $storage, Booking $booking): Response
    {
        abort_unless($request->user()->role === 'admin' || $request->user()->id === $booking->customer_id, 403);
        abort_unless($booking->refund_receipt_path !== null, 404);

        return $storage->downloadPrivate($booking->refund_receipt_path);
    }

    public function payoutReceipt(Request $request, SupabaseStorageService $storage, Booking $booking): Response
    {
        abort_unless($request->user()->role === 'admin' || $request->user()->id === $booking->photographer_id, 403);
        abort_unless($booking->payout_receipt_path !== null, 404);

        return $storage->downloadPrivate($booking->payout_receipt_path);
    }

    /** @return array{refund_amount: float, cancellation_fee: float, photographer_comp_amount: float, platform_fee_amount: float} */
    private function cancellationAmounts(Booking $booking, bool $fullRefund): array
    {
        $total = round((float) $booking->subtotal + (float) $booking->platform_fee, 2);
        if ($fullRefund) {
            return ['refund_amount' => $total, 'cancellation_fee' => 0, 'photographer_comp_amount' => 0, 'platform_fee_amount' => 0];
        }

        $refund = round($total * 0.8, 2);
        $photographerCompensation = round($total * 0.1, 2);

        return [
            'refund_amount' => $refund,
            'cancellation_fee' => round($total - $refund, 2),
            'photographer_comp_amount' => $photographerCompensation,
            'platform_fee_amount' => round($total - $refund - $photographerCompensation, 2),
        ];
    }

    private function releaseBookedSlot(Booking $booking): void
    {
        AvailabilitySlot::query()->where('photographer_id', $booking->photographer_id)
            ->where('starts_at', $booking->session_starts_at)->where('status', 'booked')
            ->update(['status' => 'available']);
    }

    private function notifyUser(User $user, PortalNotification $notification): void
    {
        app(PortalNotificationDispatcher::class)->sendAfterResponse($user, $notification);
    }

    private function notifyAdmins(string $title, string $message, string $url, string $icon): void
    {
        User::query()->where('role', 'admin')->each(fn (User $admin) => $this->notifyUser(
            $admin,
            new PortalNotification($title, $message, $url, $icon)
        ));
    }
}
