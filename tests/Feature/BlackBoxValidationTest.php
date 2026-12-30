<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BlackBoxValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_fields_and_password_of_at_least_eight_characters(): void
    {
        $this->post(route('register.submit'), [])->assertSessionHasErrors([
            'name', 'email', 'phone', 'password', 'role',
        ]);

        $this->post(route('register.submit'), [
            'name' => 'Test Customer', 'email' => 'test-customer@example.test', 'phone' => '0123456789',
            'password' => 'short', 'role' => 'customer',
        ])->assertSessionHasErrors('password');
    }

    public function test_login_rate_limit_returns_429_after_five_attempts(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.submit'), [
                'email' => 'missing@example.test', 'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.submit'), [
            'email' => 'missing@example.test', 'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_registration_rate_limit_returns_429_after_five_attempts(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('register.submit'), [
                'name' => 'Test Customer', 'email' => "invalid{$attempt}@example.test", 'phone' => '0123456789',
                'password' => 'password123', 'role' => 'admin',
            ])->assertSessionHasErrors('role');
        }

        $this->post(route('register.submit'), [
            'name' => 'Test Customer', 'email' => 'invalid6@example.test', 'phone' => '0123456789',
            'password' => 'password123', 'role' => 'admin',
        ])->assertTooManyRequests();
    }

    public function test_ai_match_requires_an_allowed_image_upload(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($customer)->postJson(route('customer.discover.match'), [])
            ->assertUnprocessable()->assertJsonValidationErrors('reference_image');

        $this->postJson(route('customer.discover.match'), [
            'reference_image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('reference_image');
    }

    public function test_booking_rejects_sessions_two_hours_away_or_sooner(): void
    {
        [$customer, $photographer, $package] = $this->bookingFixture();
        $this->actingAs($customer)->post(route('customer.book.submit'), [
            'photographer_id' => $photographer->id,
            'package_id' => $package->id,
            'starts_at' => now()->addHours(2)->toIso8601String(),
            'location' => 'Kuala Lumpur',
        ])->assertSessionHasErrors('starts_at');
    }

    public function test_booking_response_deadline_windows_are_capped_before_the_session(): void
    {
        $paidAt = Carbon::parse('2027-01-01 12:00:00');

        $this->assertSame('2027-01-04 12:00:00', Booking::calculateResponseDeadline($paidAt->copy()->addDays(7), $paidAt)->toDateTimeString());
        $this->assertSame('2027-01-02 12:00:00', Booking::calculateResponseDeadline($paidAt->copy()->addDays(2), $paidAt)->toDateTimeString());
        $this->assertSame('2027-01-01 18:00:00', Booking::calculateResponseDeadline($paidAt->copy()->addHours(10), $paidAt)->toDateTimeString());
        $this->assertSame('2027-01-01 13:00:00', Booking::calculateResponseDeadline($paidAt->copy()->addHours(3), $paidAt)->toDateTimeString());
    }

    public function test_pending_customer_cancellation_queues_a_full_refund(): void
    {
        [$customer, $photographer, $booking] = $this->cancellationFixture('pending', 80);

        $this->actingAs($customer)->post(route('customer.bookings.cancel', $booking), $this->refundDetails())
            ->assertSessionHas('status');

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('approved', $booking->cancellation_status);
        $this->assertSame('pending_refund', $booking->refund_status);
        $this->assertSame(105.0, (float) $booking->refund_amount);
        $this->assertSame(0.0, (float) $booking->photographer_comp_amount);
        $this->assertSame(0.0, (float) $booking->platform_fee_amount);
    }

    public function test_customer_cancellation_at_least_seventy_two_hours_uses_eighty_ten_ten_split(): void
    {
        [$customer, $photographer, $booking] = $this->cancellationFixture('confirmed', 80);

        $this->actingAs($customer)->post(route('customer.bookings.cancel', $booking), [
            ...$this->refundDetails(), 'reason' => 'Plans changed',
        ])->assertSessionHas('status');

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('approved', $booking->cancellation_status);
        $this->assertSame('pending_refund', $booking->refund_status);
        $this->assertSame(84.0, (float) $booking->refund_amount);
        $this->assertSame(21.0, (float) $booking->cancellation_fee);
        $this->assertSame(10.5, (float) $booking->photographer_comp_amount);
        $this->assertSame(10.5, (float) $booking->platform_fee_amount);
    }

    public function test_customer_cancellation_under_seventy_two_hours_waits_for_admin_review(): void
    {
        [$customer, $photographer, $booking] = $this->cancellationFixture('confirmed', 71);

        $this->actingAs($customer)->post(route('customer.bookings.cancel', $booking), [
            ...$this->refundDetails(), 'reason' => 'Plans changed',
        ])->assertSessionHas('status');

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('requested', $booking->cancellation_status);
        $this->assertSame('none', $booking->refund_status);
        $this->assertSame(0.0, (float) $booking->refund_amount);
    }

    public function test_stale_complaint_action_and_payout_block_return_expected_guards(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        [$customer, $photographer, $staleBooking] = $this->cancellationFixture('completed', 80, 'released');
        $staleComplaint = $staleBooking->complaints()->create([
            'reference' => 'CMT-STALE', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'reason' => 'Late delivery', 'description' => 'Already resolved.', 'status' => 'resolved_approved',
        ]);
        $this->actingAs($admin)->post(route('admin.complaints.resolve', $staleComplaint), [
            'decision' => 'approve', 'resolution' => 'Duplicate action.',
            'receipt' => UploadedFile::fake()->create('refund.pdf', 10, 'application/pdf'),
        ])->assertNotFound();

        [$customer, $photographer, $blockedBooking] = $this->cancellationFixture('completed', 80, 'released');
        $blockedBooking->complaints()->create([
            'reference' => 'CMT-OPEN', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'reason' => 'Late delivery', 'description' => 'Open dispute.', 'status' => 'open',
        ]);
        $this->post(route('admin.bookings.payout', $blockedBooking), [
            'receipt' => UploadedFile::fake()->create('payout.pdf', 10, 'application/pdf'),
        ])->assertStatus(409);
    }

    /** @return array{User, User, \App\Models\PhotographerPackage} */
    private function bookingFixture(): array
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $photographer->photographerProfile()->create([
            'display_name' => $photographer->name, 'verification_status' => 'approved',
        ]);
        $package = $photographer->packages()->create([
            'name' => 'Portrait Session', 'price' => 100, 'currency' => 'MYR',
            'duration_minutes' => 60, 'is_active' => true,
        ]);

        return [$customer, $photographer, $package];
    }

    /** @return array{User, User, Booking} */
    private function cancellationFixture(string $status, int $hoursUntilSession, string $paymentStatus = 'held'): array
    {
        [$customer, $photographer] = array_slice($this->bookingFixture(), 0, 2);
        $booking = Booking::query()->create([
            'reference' => 'FT-BB-'.strtoupper(bin2hex(random_bytes(4))),
            'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'package_name' => 'Portrait Session', 'session_starts_at' => now()->addHours($hoursUntilSession),
            'location' => 'Kuala Lumpur', 'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR',
            'status' => $status, 'payment_status' => $paymentStatus,
        ]);

        return [$customer, $photographer, $booking];
    }

    /** @return array{bank_name: string, account_number: string, account_name: string} */
    private function refundDetails(): array
    {
        return ['bank_name' => 'Test Bank', 'account_number' => '123456789', 'account_name' => 'Test Customer'];
    }
}
