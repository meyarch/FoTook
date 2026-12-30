<?php

namespace App\Models;

use App\Notifications\PortalNotification;
use App\Services\PortalNotificationDispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Carbon\CarbonInterface;

class Booking extends Model
{
    public const FUNDED_STATUSES = ['held', 'released', 'refunded', 'disputed'];
    public const BLOCKING_STATUSES = ['confirmed', 'preparation', 'session', 'editing', 'delivered', 'completed'];

    protected $guarded = ['id'];

    public function scopeFunded(Builder $query): Builder
    {
        return $query->whereIn('payment_status', self::FUNDED_STATUSES);
    }

    public function scopeBlockingAvailability(Builder $query): Builder
    {
        return $query->whereIn('status', self::BLOCKING_STATUSES)
            ->whereIn('payment_status', ['held', 'released', 'disputed']);
    }

    public static function calculateResponseDeadline(CarbonInterface $sessionStartsAt, ?CarbonInterface $paidAt = null): Carbon
    {
        $paidAt = Carbon::instance($paidAt ?? now());
        $sessionStartsAt = Carbon::instance($sessionStartsAt);
        $hoursUntilSession = ($sessionStartsAt->getTimestamp() - $paidAt->getTimestamp()) / 3600;

        if ($hoursUntilSession <= 2) {
            return $paidAt;
        }

        $responseHours = match (true) {
            $hoursUntilSession >= 168 => 72,
            $hoursUntilSession >= 48 => 24,
            default => 6,
        };

        return $paidAt->copy()->addHours($responseHours)->min($sessionStartsAt->copy()->subHours(2));
    }

    public static function responseWindowLabel(CarbonInterface $sessionStartsAt, ?CarbonInterface $paidAt = null): string
    {
        $paidAt = Carbon::instance($paidAt ?? now());
        $minutes = max(0, (int) ceil((self::calculateResponseDeadline($sessionStartsAt, $paidAt)->getTimestamp() - $paidAt->getTimestamp()) / 60));
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours === 0) {
            return "{$remainingMinutes} minute".($remainingMinutes === 1 ? '' : 's');
        }

        return $remainingMinutes === 0
            ? "{$hours} hour".($hours === 1 ? '' : 's')
            : "{$hours}h {$remainingMinutes}m";
    }

    public function isFunded(): bool
    {
        return in_array($this->payment_status, self::FUNDED_STATUSES, true);
    }

    public function paymentLabel(): string
    {
        return match ($this->payment_status) {
            'held' => 'Payment Held',
            'released' => 'Payment Released',
            'refunded' => 'Refunded',
            'disputed' => 'Disputed',
            'pending' => 'Awaiting Payment',
            'failed' => 'Payment Failed',
            default => $this->payments->sortByDesc('id')->first()?->status === 'failed' ? 'Payment Failed' : 'Unpaid',
        };
    }

    public function sessionEnd(): CarbonInterface
    {
        return $this->session_ends_at ?? $this->session_starts_at->copy()->addMinutes($this->package?->duration_minutes ?? 60);
    }

    public static function hasScheduleConflict(int $photographerId, CarbonInterface $startsAt, CarbonInterface $endsAt, ?int $excludeId = null): bool
    {
        $bufferStart = $startsAt->copy()->subHour();
        $bufferEnd = $endsAt->copy()->addHour();
        if (AvailabilitySlot::query()->where('photographer_id', $photographerId)
            ->where('status', 'unavailable')->where('starts_at', '<', $bufferEnd)->where('ends_at', '>', $bufferStart)->exists()) {
            return true;
        }

        return self::query()->blockingAvailability()->with('package:id,duration_minutes')->where('photographer_id', $photographerId)
            ->when($excludeId !== null, fn (Builder $query) => $query->where('id', '<>', $excludeId))
            ->whereBetween('session_starts_at', [$bufferStart->copy()->subDay(), $bufferEnd])
            ->get(['id', 'session_starts_at', 'session_ends_at', 'package_id'])
            ->contains(function (Booking $booking) use ($bufferStart, $bufferEnd): bool {
                $end = $booking->session_ends_at ?? $booking->session_starts_at->copy()->addMinutes($booking->package?->duration_minutes ?? 60);

                return $booking->session_starts_at->lt($bufferEnd) && $end->gt($bufferStart);
            });
    }

    public function overlapsSchedule(CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        $bookingEnd = $this->session_ends_at ?? $this->session_starts_at->copy()->addMinutes($this->package?->duration_minutes ?? 60);

        return $this->session_starts_at->lt($endsAt->copy()->addHour())
            && $bookingEnd->gt($startsAt->copy()->subHour());
    }

    protected function casts(): array
    {
        return [
            'session_starts_at' => 'immutable_datetime',
            'session_ends_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'refunded_at' => 'immutable_datetime',
            'payout_paid_at' => 'immutable_datetime',
            'subtotal' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'cancellation_fee' => 'decimal:2',
            'photographer_comp_amount' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function photographer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photographer_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(PhotographerPackage::class, 'package_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public static function expirePendingRequests(): int
    {
        $expiredCount = 0;
        do {
            $batchCount = DB::transaction(function (): int {
                $bookings = self::query()
                    ->where('status', 'pending')
                    ->where('payment_status', 'held')
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<=', now())
                    ->orderBy('expires_at')
                    ->limit(100)
                    ->lockForUpdate()
                    ->get();

                foreach ($bookings as $booking) {
                    $booking->update([
                        'status' => 'rejected_expired', 'payment_status' => 'refunded',
                        'refund_status' => 'pending_refund',
                        'refund_amount' => round((float) $booking->subtotal + (float) $booking->platform_fee, 2),
                    ]);
                    $booking->payments()->where('status', 'held')->update(['status' => 'refunded']);
                    app(PortalNotificationDispatcher::class)->sendAfterResponse($booking->customer, new PortalNotification(
                        'Booking expired and refunded', "{$booking->reference} expired without photographer confirmation. Payment was refunded.",
                        '/customer/bookings', '$'
                    ));
                    app(PortalNotificationDispatcher::class)->sendAfterResponse($booking->photographer, new PortalNotification(
                        'Booking request expired', "{$booking->reference} expired and payment was refunded.",
                        '/photographer/bookings', '!'
                    ));
                    User::query()->where('role', 'admin')->each(fn (User $admin) => app(PortalNotificationDispatcher::class)->sendAfterResponse(
                        $admin, new PortalNotification('Automatic payment refund', "{$booking->reference} expired and was refunded.", '/admin/complaints', '$')
                    ));

                    $anotherBlockingBookingExists = self::query()->blockingAvailability()
                        ->where('photographer_id', $booking->photographer_id)
                        ->where('id', '<>', $booking->id)
                        ->whereDate('session_starts_at', $booking->session_starts_at->toDateString())
                        ->exists();

                    if (! $anotherBlockingBookingExists) {
                        $booking->photographer->availabilitySlots()
                            ->where('starts_at', $booking->session_starts_at)
                            ->where('status', 'booked')
                            ->update(['status' => 'available']);
                    }
                }

                return $bookings->count();
            });
            $expiredCount += $batchCount;
        } while ($batchCount === 100);

        return $expiredCount;
    }
}
