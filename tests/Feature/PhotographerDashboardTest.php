<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PhotographerDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_loads_and_active_count_matches_active_monthly_growth(): void
    {
        Carbon::setTestNow('2026-12-28 12:00:00');
        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        foreach ([
            ['confirmed', 'held', now()->subDays(2)],
            ['editing', 'held', now()->subDays(1)],
            ['delivered', 'held', now()->subMonthNoOverflow()->day(10)],
            ['confirmed', 'pending', now()->subDay()],
        ] as $index => [$status, $paymentStatus, $createdAt]) {
            Booking::query()->create([
                'reference' => 'FT-DASH-'.$index,
                'customer_id' => $customer->id,
                'photographer_id' => $photographer->id,
                'package_name' => 'Portrait',
                'session_starts_at' => now()->addDays(10),
                'location' => 'Perak',
                'subtotal' => 100,
                'platform_fee' => 5,
                'currency' => 'MYR',
                'status' => $status,
                'payment_status' => $paymentStatus,
                'created_at' => $createdAt,
            ]);
        }

        $response = $this->actingAs($photographer)->get(route('photographer.dashboard'))->assertOk();

        $this->assertSame(3, $response->viewData('activeCount'));
        $this->assertSame(100.0, $response->viewData('dashboardGrowth')['active']);
    }
}
