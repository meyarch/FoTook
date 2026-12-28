<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UnpaidBookingTest extends TestCase
{
    use RefreshDatabase;

    private function bookingFixture(): array
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $photographer->photographerProfile()->create(['display_name' => $photographer->name, 'verification_status' => 'approved']);
        $start = now()->addDays(10)->startOfHour();
        $booking = Booking::query()->create([
            'reference' => 'FT-TEST-UNPAID', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'package_name' => 'Portrait', 'session_starts_at' => $start, 'session_ends_at' => $start->copy()->addHour(),
            'location' => 'Kuala Lumpur', 'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR',
            'status' => 'pending', 'payment_status' => 'pending', 'payment_reference' => 'testbill',
            'expires_at' => now()->addDays(3),
        ]);
        $booking->payments()->create([
            'provider' => 'toyyibpay', 'provider_reference' => 'testbill', 'amount' => 105,
            'currency' => 'MYR', 'status' => 'pending',
        ]);

        return [$customer, $photographer, $booking];
    }

    public function test_unpaid_bookings_are_visible_only_to_customer_and_admin(): void
    {
        [$customer, $photographer, $booking] = $this->bookingFixture();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($customer)->get(route('customer.bookings'))
            ->assertOk()->assertSee('Payment Pending')->assertSee('Complete Payment')->assertSee('Cancel Booking')
            ->assertDontSee('automatic full escrow refund in');
        $this->actingAs($photographer)->get(route('photographer.requests'))->assertOk()->assertDontSee($customer->name);
        $this->get(route('photographer.bookings'))->assertOk()->assertDontSee($booking->reference);
        $this->actingAs($admin)->get(route('admin.bookings'))->assertOk()->assertSee($booking->reference)->assertSee('Awaiting Payment');
        $this->assertFalse(Booking::hasScheduleConflict($photographer->id, $booking->session_starts_at, $booking->sessionEnd()));
    }

    public function test_retry_reuses_pending_bill_and_replaces_failed_bill(): void
    {
        [$customer, $photographer, $booking] = $this->bookingFixture();
        Http::fake([
            '*/getBillTransactions' => Http::sequence()
                ->push([['billpaymentStatus' => '2']])
                ->push([['billpaymentStatus' => '3']]),
            '*/createBill' => Http::response([['BillCode' => 'newbill']]),
        ]);

        $this->actingAs($customer)->post(route('payments.toyyibpay.pay', $booking))
            ->assertRedirect(config('services.toyyibpay.base_url').'/testbill');
        $this->post(route('payments.toyyibpay.pay', $booking))
            ->assertRedirect(config('services.toyyibpay.base_url').'/newbill');
        $this->assertSame('newbill', $booking->fresh()->payment_reference);
        $this->assertSame('pending', $booking->fresh()->payment_status);
        $this->assertDatabaseHas('payments', ['provider_reference' => 'testbill', 'status' => 'failed']);
        $this->assertDatabaseHas('payments', ['provider_reference' => 'newbill', 'status' => 'pending']);
        $this->actingAs($photographer)->get(route('photographer.requests'))->assertOk()->assertDontSee($customer->name);
    }

    public function test_confirmed_payment_unlocks_request_and_blocks_only_its_time(): void
    {
        [$customer, $photographer, $booking] = $this->bookingFixture();
        Http::fake(['*/getBillTransactions' => Http::response([['billpaymentStatus' => '1', 'billpaymentAmount' => '105.00']])]);

        $this->post(route('payments.toyyibpay.callback'), ['billcode' => 'testbill'])->assertOk();
        $this->post(route('payments.toyyibpay.callback'), ['billcode' => 'testbill'])->assertOk();
        $this->assertSame('held', $booking->fresh()->payment_status);
        $this->assertDatabaseHas('payments', ['provider_reference' => 'testbill', 'status' => 'held']);
        $this->assertFalse(Booking::hasScheduleConflict($photographer->id, $booking->session_starts_at, $booking->sessionEnd()));
        $this->assertFalse(Booking::hasScheduleConflict($photographer->id, $booking->sessionEnd()->addHour(), $booking->sessionEnd()->addHours(2)));
        $this->actingAs($photographer)->get(route('photographer.requests'))->assertOk()->assertSee($customer->name);
        $this->actingAs($customer)->get(route('customer.bookings.receipt', $booking))->assertOk();
    }

    public function test_cancelled_unpaid_booking_does_not_block_and_late_payment_needs_review(): void
    {
        [$customer, $photographer, $booking] = $this->bookingFixture();
        Http::fake(['*/getBillTransactions' => Http::sequence()
            ->push([['billpaymentStatus' => '2']])
            ->push([['billpaymentStatus' => '1', 'billpaymentAmount' => '10500']])]);

        $this->actingAs($customer)->post(route('customer.bookings.cancel-unpaid', $booking))->assertRedirect(route('customer.bookings'));
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertFalse(Booking::hasScheduleConflict($photographer->id, $booking->session_starts_at, $booking->sessionEnd()));
        $this->post(route('payments.toyyibpay.callback'), ['billcode' => 'testbill'])->assertOk();
        $this->assertSame('disputed', $booking->fresh()->payment_status);
        $this->actingAs($photographer)->get(route('photographer.requests'))->assertOk()->assertDontSee($customer->name);
    }

    public function test_failed_payment_is_labelled_and_gateway_outage_does_not_cancel(): void
    {
        [$customer, $photographer, $booking] = $this->bookingFixture();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        Http::fake(['*/getBillTransactions' => Http::sequence()
            ->push([['billpaymentStatus' => '3']])
            ->push([], 503)]);

        $this->post(route('payments.toyyibpay.callback'), ['billcode' => 'testbill'])->assertOk();
        $this->actingAs($customer)->get(route('customer.bookings'))->assertOk()->assertSee('Payment Failed');
        $this->actingAs($admin)->get(route('admin.bookings'))->assertOk()->assertSee('Payment Failed');
        $this->actingAs($customer)->post(route('customer.bookings.cancel-unpaid', $booking))
            ->assertSessionHasErrors('payment');
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_confirmed_payment_with_missing_or_mismatched_amount_is_held_for_review(): void
    {
        [$customer, $photographer, $booking] = $this->bookingFixture();
        Http::fake(['*/getBillTransactions' => Http::response([['billpaymentStatus' => '1', 'billpaymentAmount' => '104.99']])]);

        $this->post(route('payments.toyyibpay.callback'), ['billcode' => 'testbill'])->assertOk();
        $this->assertSame('disputed', $booking->fresh()->payment_status);
        $this->assertSame('disputed', $booking->fresh()->status);
        $this->assertDatabaseHas('payments', [
            'provider_reference' => 'testbill',
            'status' => 'disputed',
        ]);
        $this->assertTrue(Booking::hasScheduleConflict($photographer->id, $booking->session_starts_at, $booking->sessionEnd()) === false);
    }
}
