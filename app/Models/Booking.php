<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'session_starts_at' => 'immutable_datetime',
            'session_ends_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'subtotal' => 'decimal:2',
            'platform_fee' => 'decimal:2',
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
                    $booking->update(['status' => 'rejected_expired', 'payment_status' => 'refunded']);
                    $booking->payments()->where('status', 'held')->update(['status' => 'refunded']);

                    $anotherHeldBookingExists = self::query()
                        ->where('photographer_id', $booking->photographer_id)
                        ->where('id', '<>', $booking->id)
                        ->whereIn('payment_status', ['held', 'disputed'])
                        ->whereDate('session_starts_at', $booking->session_starts_at->toDateString())
                        ->exists();

                    if (! $anotherHeldBookingExists) {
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
