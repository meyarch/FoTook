<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedListingFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_scoped_booking_and_admin_lists_accept_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['name' => 'Alice Customer', 'role' => 'customer', 'status' => 'active']);
        $photographer = User::factory()->create(['name' => 'Ben Photographer', 'role' => 'photographer', 'status' => 'active']);
        $photographer->photographerProfile()->create(['display_name' => 'Ben Studio', 'location' => 'Perak', 'verification_status' => 'pending']);
        $photographer->verifications()->create(['status' => 'pending', 'submitted_at' => now(), 'documents' => []]);

        $booking = Booking::query()->create([
            'reference' => 'FT-HELD', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'package_name' => 'Portrait', 'session_starts_at' => now()->addDays(10), 'location' => 'Perak',
            'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR', 'status' => 'pending', 'payment_status' => 'held',
        ]);
        Booking::query()->create([
            'reference' => 'FT-UNPAID', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'package_name' => 'Portrait', 'session_starts_at' => now()->addDays(11), 'location' => 'Perak',
            'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR', 'status' => 'pending', 'payment_status' => 'pending',
        ]);
        $booking->complaints()->create([
            'reference' => 'CMT-TEST', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'reason' => 'Late delivery', 'description' => 'Example complaint', 'status' => 'resolved_approved',
        ]);
        Booking::query()->create([
            'reference' => 'FT-REFUNDED', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'package_name' => 'Portrait', 'session_starts_at' => now()->addDays(12), 'location' => 'Perak',
            'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR', 'status' => 'cancelled', 'payment_status' => 'refunded',
        ]);

        $this->actingAs($customer)->get(route('customer.bookings', ['status' => 'pending', 'sort' => 'oldest']))
            ->assertOk()->assertSee('FT-UNPAID')->assertDontSee('FT-HELD')->assertSee('Reset filters');
        $this->actingAs($photographer)->get(route('photographer.requests', ['status' => 'released']))
            ->assertOk()->assertSee('Alice Customer')->assertSee('listing-toolbar', false);
        $this->get(route('photographer.requests', ['status' => 'held']))->assertOk()->assertSee('Alice Customer');
        $this->get(route('photographer.requests', ['status' => 'refunded']))
            ->assertOk()->assertDontSee('payment-badge-refunded', false);
        $this->get(route('photographer.bookings', ['status' => 'refunded']))
            ->assertOk()->assertSee('FT-REFUNDED')->assertSee('payment-badge-refunded', false)->assertSee('listing-toolbar', false);
        $this->actingAs($admin)->get(route('admin.verify', ['search' => 'Perak', 'status' => 'pending', 'sort' => 'name']))
            ->assertOk()->assertSee('Ben Studio');
        $this->get(route('admin.accounts', ['search' => 'Perak', 'role' => 'photographer', 'verification' => 'pending']))
            ->assertOk()->assertSee('Ben Photographer')->assertDontSee('Alice Customer');
        $this->get(route('admin.complaints', ['status' => 'resolved', 'sort' => 'oldest']))
            ->assertOk()->assertSee('CMT-TEST');
        $this->get(route('admin.complaints', ['status' => 'open']))
            ->assertOk()->assertSee('No records match your current filters.');
        $this->actingAs($customer)->get(route('customer.bookings.receipt', $booking))
            ->assertOk()->assertSee('payment-badge-held', false);
    }
}
