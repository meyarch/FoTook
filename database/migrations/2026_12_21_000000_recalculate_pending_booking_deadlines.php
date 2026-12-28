<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('bookings')->where('status', 'pending')->where('payment_status', 'held')
            ->orderBy('id')->chunkById(100, function (Collection $bookings): void {
                foreach ($bookings as $booking) {
                    $sessionStartsAt = Carbon::parse($booking->session_starts_at);
                    $paidAtValue = DB::table('payments')->where('booking_id', $booking->id)
                        ->where('status', 'held')->whereNotNull('paid_at')->latest('id')->value('paid_at');
                    $paidAt = Carbon::parse($paidAtValue ?: $booking->created_at);
                    $hoursUntilSession = ($sessionStartsAt->getTimestamp() - $paidAt->getTimestamp()) / 3600;
                    $responseHours = $hoursUntilSession >= 168 ? 72 : ($hoursUntilSession >= 48 ? 24 : 6);
                    $deadline = $hoursUntilSession <= 2
                        ? $paidAt
                        : $paidAt->copy()->addHours($responseHours)->min($sessionStartsAt->copy()->subHours(2));

                    DB::table('bookings')->where('id', $booking->id)->update(['expires_at' => $deadline]);
                }
            });
    }

    public function down(): void
    {
    }
};
