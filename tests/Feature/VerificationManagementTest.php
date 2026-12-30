<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_review_and_revoke_without_removing_existing_bookings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $photographer = User::factory()->create(['name' => 'Ben Photographer', 'role' => 'photographer', 'status' => 'active']);
        $profile = $photographer->photographerProfile()->create([
            'display_name' => 'Ben Studio', 'location' => 'Perak', 'verification_status' => 'pending',
        ]);
        $verification = $photographer->verifications()->create([
            'status' => 'pending', 'submitted_at' => now(), 'documents' => [],
        ]);
        $booking = Booking::query()->create([
            'reference' => 'FT-EXISTING', 'customer_id' => $customer->id, 'photographer_id' => $photographer->id,
            'package_name' => 'Portrait', 'session_starts_at' => now()->addDays(10), 'location' => 'Perak',
            'subtotal' => 100, 'platform_fee' => 5, 'currency' => 'MYR', 'status' => 'confirmed', 'payment_status' => 'held',
        ]);

        $this->actingAs($admin)->get(route('admin.verify'))->assertOk()->assertSee('Ben Studio');
        $this->post(route('admin.verifications.review', $verification), ['decision' => 'approve', 'review_notes' => 'Credentials checked'])
            ->assertRedirect();
        $this->assertDatabaseHas('verification_logs', ['photographer_id' => $photographer->id, 'admin_id' => $admin->id, 'action' => 'approved']);
        $this->get(route('admin.verify', ['tab' => 'verified']))->assertOk()->assertSee($photographer->email)->assertSee('Revoke verification');

        $this->post(route('admin.verifications.revoke', $profile), ['review_notes' => 'Credentials expired'])
            ->assertRedirect(route('admin.verify', ['tab' => 'verified']))->assertSessionHas('status');
        $this->assertDatabaseHas('photographer_profiles', ['id' => $profile->id, 'verification_status' => 'revoked']);
        $this->assertDatabaseHas('verification_logs', ['photographer_id' => $photographer->id, 'action' => 'revoked', 'note' => 'Credentials expired']);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'payment_status' => 'held']);
        $this->post(route('admin.verifications.revoke', $profile))->assertStatus(409);
        $this->get(route('admin.verify', ['tab' => 'history', 'action' => 'revoked', 'search' => 'Credentials expired']))
            ->assertOk()->assertSee('Credentials expired')->assertDontSee('Credentials checked');
        $this->actingAs($customer)->get(route('customer.bookings.receipt', $booking))->assertOk();
        $this->post(route('admin.verifications.revoke', $profile))->assertForbidden();
    }

    public function test_rejection_is_recorded_in_decision_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $photographer->photographerProfile()->create(['verification_status' => 'pending']);
        $verification = $photographer->verifications()->create(['status' => 'pending', 'submitted_at' => now(), 'documents' => []]);

        $this->actingAs($admin)->post(route('admin.verifications.review', $verification), ['decision' => 'reject', 'review_notes' => 'Incomplete'])
            ->assertRedirect();
        $this->assertDatabaseHas('verification_logs', ['photographer_id' => $photographer->id, 'action' => 'rejected', 'note' => 'Incomplete']);
        $this->get(route('admin.verify', ['tab' => 'history', 'action' => 'rejected']))
            ->assertOk()->assertSee('Incomplete');
    }

    public function test_pending_review_supports_search_and_sort(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $first = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $second = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $first->photographerProfile()->create(['verification_status' => 'pending']);
        $second->photographerProfile()->create(['verification_status' => 'pending']);
        $newer = $first->verifications()->create(['status' => 'pending', 'submitted_at' => now()]);
        $older = $second->verifications()->create(['status' => 'pending', 'submitted_at' => now()->subDays(2)]);

        $response = $this->actingAs($admin)->get(route('admin.verify', [
            'tab' => 'pending', 'sort' => 'oldest',
        ]))->assertOk()->assertSee('listing-toolbar', false);

        $this->assertSame([$older->id, $newer->id], $response->viewData('verifications')->pluck('id')->all());
        $this->get(route('admin.verify', ['tab' => 'pending', 'search' => 'no match']))
            ->assertOk()->assertViewHas('verifications', fn ($items) => $items->isEmpty());
        $this->get(route('admin.verify', ['tab' => 'verified']))
            ->assertOk()->assertSee('Newest verified')->assertSee('Oldest verified')->assertSee('Name A–Z')
            ->assertDontSee('name="status"', false)->assertDontSee('name="action"', false);
        $this->get(route('admin.verify', ['tab' => 'history']))
            ->assertOk()->assertSee('name="action"', false)->assertSee('Oldest')
            ->assertDontSee('Oldest verified');
    }
}
