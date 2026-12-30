<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhotographerBookingRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_is_urgent_first_and_responses_move_bookings_correctly(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $createBooking = function (string $reference, int $deadlineHours, string $paymentStatus = 'held') use ($customer, $photographer): Booking {
            return Booking::query()->create([
                'reference' => $reference, 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
                'package_name' => 'Portrait', 'session_starts_at' => now()->addDays(10)->addHours($deadlineHours),
                'location' => 'Perak', 'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR',
                'status' => 'pending', 'payment_status' => $paymentStatus, 'expires_at' => now()->addHours($deadlineHours),
            ]);
        };
        $later = $createBooking('FT-LATER', 48);
        $urgent = $createBooking('FT-URGENT', 2);
        $unpaid = $createBooking('FT-UNPAID', 1, 'pending');
        $later->payments()->create(['status' => 'held', 'amount' => 105, 'currency' => 'MYR']);

        $response = $this->actingAs($photographer)->get(route('photographer.requests'))
            ->assertOk()->assertSee('listing-toolbar', false);
        $this->assertSame([$urgent->id, $later->id], $response->viewData('bookings')->pluck('id')->all());

        $this->post(route('photographer.bookings.respond', $urgent), ['decision' => 'accept'])->assertSessionHas('status');
        $this->post(route('photographer.bookings.respond', $later), ['decision' => 'reject'])->assertSessionHas('status');
        $this->assertSame('confirmed', $urgent->fresh()->status);
        $this->assertSame('rejected', $later->fresh()->status);
        $this->assertSame('held', $later->fresh()->payment_status);
        $this->assertSame('pending_refund', $later->fresh()->refund_status);
        $this->assertSame('held', $later->payments()->first()->status);
        $this->get(route('photographer.requests'))->assertOk()->assertSee('No pending booking requests.');
        $response = $this->get(route('photographer.bookings'))->assertOk()->assertSee('listing-toolbar', false);
        $this->assertSame([$urgent->id], $response->viewData('bookings')->pluck('id')->all());
        $this->assertSame('pending', $unpaid->fresh()->status);
    }
}
