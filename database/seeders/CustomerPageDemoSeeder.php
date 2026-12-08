<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CustomerPageDemoSeeder extends Seeder
{
    /**
     * Populate the default demo customer's bookings and complaints pages.
     */
    public function run(): void
    {
        $customer = User::query()->where('email', 'customer@fotook.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@fotook.test')->firstOrFail();
        $aisha = User::query()->where('email', 'demo.photographer.aisha@fotook.test')->firstOrFail();
        $daniel = User::query()->where('email', 'demo.photographer.daniel@fotook.test')->firstOrFail();
        $mei = User::query()->where('email', 'demo.photographer.mei@fotook.test')->firstOrFail();

        Storage::put('demo-workflows/evidence/customer-complaint-refund.txt', 'Sample customer complaint evidence for the refund branch.');
        Storage::put('demo-workflows/evidence/customer-complaint-release.txt', 'Sample customer complaint evidence for the release branch.');

        $pending = $this->createBooking($customer, $aisha, 'Portrait Story', 'FT-CUST-PENDING', 'pending', 'held', 27);
        $delivered = $this->createBooking($customer, $aisha, 'Portrait Story', 'FT-CUST-DELIVERED', 'delivered', 'held', -3);
        $refundCase = $this->createBooking($customer, $daniel, 'Celebration Day', 'FT-CUST-REFUND-COMPLAINT', 'disputed', 'disputed', -5);
        $releaseCase = $this->createBooking($customer, $mei, 'Editorial Collection', 'FT-CUST-RELEASE-COMPLAINT', 'disputed', 'disputed', -6);
        $completed = $this->createBooking($customer, $mei, 'Editorial Collection', 'FT-CUST-COMPLETE', 'completed', 'released', -9);

        $this->createComplaint($customer, $admin, $refundCase, 'CMT-CUST-REFUND', 'Poor photo quality', 'Demo complaint for the refund decision.', 'demo-workflows/evidence/customer-complaint-refund.txt');
        $this->createComplaint($customer, $admin, $releaseCase, 'CMT-CUST-RELEASE', 'Late delivery', 'Demo complaint for the payment release decision.', 'demo-workflows/evidence/customer-complaint-release.txt');

        Review::query()->updateOrCreate(
            ['booking_id' => $completed->id],
            [
                'customer_id' => $customer->id,
                'photographer_id' => $mei->id,
                'rating' => 5,
                'comment' => 'Demo review: clear communication and beautiful finished work.',
            ],
        );
    }

    private function createBooking(User $customer, User $photographer, string $packageName, string $reference, string $status, string $paymentStatus, int $dayOffset): Booking
    {
        $package = $photographer->packages()->where('name', $packageName)->firstOrFail();
        $startsAt = Carbon::now()->addDays($dayOffset)->setTime(14, 0);
        $subtotal = (float) $package->price;
        $fee = round($subtotal * 0.05, 2);

        $booking = $customer->customerBookings()->updateOrCreate(
            ['reference' => $reference],
            [
                'photographer_id' => $photographer->id,
                'package_id' => $package->id,
                'package_name' => $package->name,
                'session_starts_at' => $startsAt,
                'session_ends_at' => $startsAt->copy()->addMinutes($package->duration_minutes),
                'location' => $photographer->photographerProfile->location,
                'customer_notes' => 'Default customer demo booking: '.$reference.'. Safe to resolve while testing.',
                'subtotal' => $subtotal,
                'platform_fee' => $fee,
                'currency' => 'MYR',
                'status' => $status,
                'payment_status' => $paymentStatus,
                'accepted_at' => $status === 'pending' ? null : now()->subDays(2),
                'completed_at' => $status === 'completed' ? now()->subDay() : null,
            ],
        );

        $booking->payments()->updateOrCreate(
            ['provider_reference' => 'PAY-'.$reference],
            [
                'provider' => 'demo',
                'amount' => $subtotal + $fee,
                'currency' => 'MYR',
                'status' => $paymentStatus,
                'paid_at' => now()->subDay(),
                'released_at' => $paymentStatus === 'released' ? now()->subDay() : null,
                'metadata' => ['method' => 'demo', 'simulated' => true],
            ],
        );

        $photographer->availabilitySlots()->updateOrCreate(
            ['starts_at' => $startsAt],
            ['ends_at' => $startsAt->copy()->addMinutes($package->duration_minutes), 'status' => 'booked'],
        );

        return $booking;
    }

    private function createComplaint(User $customer, User $admin, Booking $booking, string $reference, string $reason, string $description, string $evidencePath): void
    {
        Complaint::query()->updateOrCreate(
            ['reference' => $reference],
            [
                'booking_id' => $booking->id,
                'customer_id' => $customer->id,
                'photographer_id' => $booking->photographer_id,
                'assigned_admin_id' => $admin->id,
                'reason' => $reason,
                'description' => $description,
                'evidence' => [$evidencePath],
                'priority' => 'normal',
                'status' => 'open',
                'resolution' => null,
                'resolved_at' => null,
            ],
        );
    }
}
