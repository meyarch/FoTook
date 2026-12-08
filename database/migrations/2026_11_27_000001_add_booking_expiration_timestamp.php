<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestampTz('expires_at')->nullable()->index();
        });

        DB::table('bookings')->where('status', 'pending')->where('payment_status', 'held')->whereNull('expires_at')
            ->orderBy('id')->chunkById(100, function (Collection $bookings): void {
                foreach ($bookings as $booking) {
                    $expiresAt = Carbon::parse($booking->created_at)->addHours(72);
                    $sessionCutoff = Carbon::parse($booking->session_starts_at)->subHours(12);
                    if ($sessionCutoff->lt($expiresAt)) {
                        $expiresAt = $sessionCutoff;
                    }
                    DB::table('bookings')->where('id', $booking->id)->whereNull('expires_at')->update(['expires_at' => $expiresAt]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['expires_at']);
            $table->dropColumn('expires_at');
        });
    }
};
