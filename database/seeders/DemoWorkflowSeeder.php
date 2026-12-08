<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class DemoWorkflowSeeder extends Seeder
{
    /**
     * Seed named accounts and records for exercising the main role workflows.
     */
    public function run(): void
    {
        $this->call(ShowcasePhotographerSeeder::class);

        $customer = $this->demoUser('Workflow Demo Customer', 'workflow.customer@fotook.test', 'customer');
        $admin = User::query()->where('email', 'admin@fotook.test')->firstOrFail();

        $aisha = $this->demoPhotographer('demo.photographer.aisha@fotook.test');
        $daniel = $this->demoPhotographer('demo.photographer.daniel@fotook.test');
        $mei = $this->demoPhotographer('demo.photographer.mei@fotook.test');

        $this->seedVerificationAccounts($admin);
        $this->seedModerationAccounts();
        $this->seedDemoEvidence();

        $bookings = [
            $this->createBooking($customer, $aisha, 'Portrait Story', 'FT-WF-PENDING', 'pending', 'held', 18),
            $this->createBooking($customer, $daniel, 'Celebration Day', 'FT-WF-CONFIRMED', 'confirmed', 'held', 19),
            $this->createBooking($customer, $aisha, 'Portrait Story', 'FT-WF-PREPARATION', 'preparation', 'held', 20),
            $this->createBooking($customer, $mei, 'Editorial Collection', 'FT-WF-SESSION', 'session', 'held', 21),
            $this->createBooking($customer, $daniel, 'Celebration Day', 'FT-WF-EDITING', 'editing', 'held', 22),
            $this->createBooking($customer, $aisha, 'Portrait Story', 'FT-WF-DELIVERED', 'delivered', 'held', -3),
            $this->createBooking($customer, $daniel, 'Celebration Day', 'FT-WF-COMPLAINT-REFUND', 'disputed', 'disputed', -5),
            $this->createBooking($customer, $mei, 'Editorial Collection', 'FT-WF-COMPLAINT-RELEASE', 'disputed', 'disputed', -6),
            $this->createBooking($customer, $daniel, 'Celebration Day', 'FT-WF-REVIEW', 'completed', 'released', -8),
            $this->createBooking($customer, $aisha, 'Portrait Story', 'FT-WF-REFUNDED', 'cancelled', 'refunded', 24),
        ];

        $this->createComplaint($bookings[6], $customer, $admin, 'CMT-WF-REFUND', 'Poor photo quality', 'Demo case for approving a complaint and refunding the customer.', 'demo-workflows/evidence/complaint-refund.txt');
        $this->createComplaint($bookings[7], $customer, $admin, 'CMT-WF-RELEASE', 'Late delivery', 'Demo case for rejecting a complaint and releasing payment to the photographer.', 'demo-workflows/evidence/complaint-release.txt');

        Review::query()->updateOrCreate(
            ['booking_id' => $bookings[8]->id],
            [
                'customer_id' => $customer->id,
                'photographer_id' => $daniel->id,
                'rating' => 5,
                'comment' => 'Demo review: thoughtful direction and a smooth session from start to finish.',
            ],
        );
    }

    private function demoUser(string $name, string $email, string $role): User
    {
        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );
    }

    private function demoPhotographer(string $email): User
    {
        $photographer = User::query()->where('email', $email)->firstOrFail();
        $photographer->forceFill(['password' => 'password', 'status' => 'active'])->save();

        return $photographer;
    }

    private function seedVerificationAccounts(User $admin): void
    {
        $accounts = [
            ['name' => 'Workflow Demo Pending Photographer', 'email' => 'workflow.pending@fotook.test', 'status' => 'pending'],
            ['name' => 'Workflow Demo Rejected Photographer', 'email' => 'workflow.rejected@fotook.test', 'status' => 'rejected'],
            ['name' => 'Workflow Demo Unverified Photographer', 'email' => 'workflow.unverified@fotook.test', 'status' => 'unverified'],
        ];

        foreach ($accounts as $account) {
            $photographer = $this->demoUser($account['name'], $account['email'], 'photographer');
            $photographer->photographerProfile()->updateOrCreate([], [
                'display_name' => $account['name'],
                'location' => 'Kuala Lumpur, Malaysia',
                'bio' => 'Demo profile for checking photographer verification, editing, and resubmission.',
                'years_experience' => 2,
                'specialties' => ['Portraits'],
                'verification_status' => $account['status'],
            ]);

            if ($account['status'] === 'unverified') {
                continue;
            }

            $verificationStatus = $account['status'];
            $filePath = 'demo-workflows/evidence/'.$verificationStatus.'-verification.txt';
            $photographer->verifications()->updateOrCreate(
                ['status' => $verificationStatus],
                [
                    'documents' => [$filePath],
                    'submitted_at' => now()->subDays(3),
                    'reviewed_by' => $verificationStatus === 'rejected' ? $admin->id : null,
                    'reviewed_at' => $verificationStatus === 'rejected' ? now()->subDay() : null,
                    'review_notes' => $verificationStatus === 'rejected' ? 'Demo rejection. Please upload a clearer credential before resubmitting.' : null,
                ],
            );
        }
    }

    private function seedModerationAccounts(): void
    {
        $suspended = $this->demoUser('Workflow Demo Suspended Account', 'workflow.suspended@fotook.test', 'customer');
        $suspended->forceFill([
            'status' => 'suspended',
            'suspended_until' => now()->addDays(7),
            'status_reason' => 'Demo account for the activate workflow.',
        ])->save();

        $banned = $this->demoUser('Workflow Demo Banned Account', 'workflow.banned@fotook.test', 'customer');
        $banned->forceFill([
            'status' => 'banned',
            'suspended_until' => null,
            'status_reason' => 'Demo account for account-management actions.',
        ])->save();

        $this->demoUser('Workflow Demo Deletable Account', 'workflow.deletable@fotook.test', 'customer');
    }

    private function seedDemoEvidence(): void
    {
        Storage::put('demo-workflows/evidence/pending-verification.txt', 'Sample verification document for the FoTook workflow demo. No real personal data.');
        Storage::put('demo-workflows/evidence/rejected-verification.txt', 'Sample rejected verification document for testing photographer resubmission.');
        Storage::put('demo-workflows/evidence/complaint-refund.txt', 'Sample complaint evidence for the refund resolution branch. No real customer data.');
        Storage::put('demo-workflows/evidence/complaint-release.txt', 'Sample complaint evidence for the payment release resolution branch. No real customer data.');
    }

    private function createBooking(User $customer, User $photographer, string $packageName, string $reference, string $status, string $paymentStatus, int $dayOffset): Booking
    {
        $package = $photographer->packages()->where('name', $packageName)->firstOrFail();
        $startsAt = Carbon::now()->addDays($dayOffset)->setTime(10, 0);
        $subtotal = (float) $package->price;
        $fee = round($subtotal * 0.05, 2);
        $isAccepted = ! in_array($status, ['pending', 'cancelled'], true);
        $isCompleted = $status === 'completed';

        $booking = $customer->customerBookings()->updateOrCreate(
            ['reference' => $reference],
            [
                'photographer_id' => $photographer->id,
                'package_id' => $package->id,
                'package_name' => $package->name,
                'session_starts_at' => $startsAt,
                'session_ends_at' => $startsAt->copy()->addMinutes($package->duration_minutes),
                'location' => $photographer->photographerProfile->location,
                'customer_notes' => 'Workflow demo booking: '.$reference.'. Safe to change or resolve during testing.',
                'subtotal' => $subtotal,
                'platform_fee' => $fee,
                'currency' => 'MYR',
                'status' => $status,
                'payment_status' => $paymentStatus,
                'accepted_at' => $isAccepted ? now()->subDays(2) : null,
                'completed_at' => $isCompleted ? now()->subDay() : null,
            ],
        );

        $booking->payments()->updateOrCreate(
            ['provider_reference' => 'PAY-'.$reference],
            [
                'provider' => 'demo',
                'amount' => $subtotal + $fee,
                'currency' => 'MYR',
                'status' => $paymentStatus,
                'paid_at' => now()->subDays(max(0, abs($dayOffset) - 1)),
                'released_at' => $paymentStatus === 'released' ? now()->subDay() : null,
                'metadata' => ['method' => 'demo', 'simulated' => true],
            ],
        );

        $photographer->availabilitySlots()->updateOrCreate(
            ['starts_at' => $startsAt],
            [
                'ends_at' => $startsAt->copy()->addMinutes($package->duration_minutes),
                'status' => $status === 'cancelled' ? 'available' : 'booked',
            ],
        );

        return $booking;
    }

    private function createComplaint(Booking $booking, User $customer, User $admin, string $reference, string $reason, string $description, string $evidencePath): void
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
