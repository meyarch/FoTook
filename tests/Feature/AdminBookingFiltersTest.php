<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_sort_and_paginate_booking_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['name' => 'Alice Example', 'role' => 'customer', 'status' => 'active']);
        $photographer = User::factory()->create(['name' => 'Studio Example', 'role' => 'photographer', 'status' => 'active']);
        $start = now()->addDays(10);

        for ($index = 0; $index < 22; $index++) {
            Booking::query()->create([
                'reference' => sprintf('FT-%02d', $index),
                'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
                'package_name' => 'Portrait', 'session_starts_at' => $start->copy()->addDays($index),
                'location' => 'Kuala Lumpur', 'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR',
                'status' => 'pending', 'payment_status' => $index === 0 ? 'held' : ($index === 1 ? 'failed' : 'pending'),
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.bookings', [
            'search' => 'alice', 'payment_status' => 'unpaid', 'sort' => 'booking',
        ]))->assertOk()->assertSee('View details')->assertSee('Reset filters');
        $bookings = $response->viewData('bookings');
        $this->assertSame(21, $bookings->total());
        $this->assertSame('FT-01', $bookings->first()->reference);
        $this->assertStringContainsString('payment_status=unpaid', $bookings->nextPageUrl());
        $this->assertStringContainsString('sort=booking', $bookings->nextPageUrl());

        $response = $this->get(route('admin.bookings', ['payment_status' => 'held', 'sort' => 'customer']))
            ->assertOk();
        $this->assertSame('FT-00', $response->viewData('bookings')->first()->reference);

        $this->get(route('admin.bookings', ['search' => 'missing']))
            ->assertOk()->assertSee('No records match your current filters.');
        $response = $this->get(route('admin.bookings', ['sort' => 'unknown', 'payment_status' => 'unknown']))
            ->assertOk();
        $this->assertSame('FT-21', $response->viewData('bookings')->first()->reference);
    }
}
