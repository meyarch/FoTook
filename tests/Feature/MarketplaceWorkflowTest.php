<?php

namespace Tests\Feature;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\PhotographerPackage;
use App\Models\User;
use App\Services\SubjectClassifierService;
use App\Services\SupabaseStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_rejects_admin_and_login_redirects_supported_roles(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Public Admin', 'email' => 'not-admin@example.test', 'password' => 'password123',
            'password_confirmation' => 'password123', 'role' => 'admin',
        ])->assertSessionHasErrors('role');

        foreach (['customer' => '/customer/discover', 'photographer' => '/photographer/dashboard', 'admin' => '/admin/dashboard'] as $role => $destination) {
            $user = User::factory()->create(['role' => $role, 'status' => 'active', 'password' => 'password123']);
            $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password123'])->assertRedirect($destination);
            $this->post(route('logout'))->assertRedirect(route('home'));
        }
    }

    public function test_admin_navigation_includes_manage_users_and_other_roles_are_denied(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Verify Photographers')->assertSee('Manage Users');
        $this->get(route('admin.accounts'))->assertOk()->assertSee('Manage Users')->assertSee('Create Admin');

        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $this->actingAs($customer)->get(route('admin.accounts'))->assertForbidden();

        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $this->actingAs($photographer)->get(route('admin.accounts'))->assertForbidden();

        $legacySuperadmin = User::factory()->create(['role' => 'superadmin', 'status' => 'active', 'password' => 'password123']);
        $this->post(route('login.submit'), ['email' => $legacySuperadmin->email, 'password' => 'password123'])->assertSessionHasErrors('email');
    }

    public function test_paid_booking_acceptance_progress_release_and_review_transitions(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture();

        $this->actingAs($customer)->post(route('customer.book.submit'), [
            'photographer_id' => $photographer->id, 'package_id' => $package->id,
            'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur',
        ])->assertRedirect(route('customer.payment'));
        $booking = $this->completeCheckout(367.5);
        $booking->load('payments');
        $this->assertSame('pending', $booking->status);
        $this->assertSame('held', $booking->payment_status);
        $this->assertSame('held', $booking->payments->first()->status);
        $this->assertSame(367.5, (float) $booking->subtotal + (float) $booking->platform_fee);
        $this->assertSame('available', $slot->fresh()->status);
        $this->post(route('customer.bookings.review', $booking), ['rating' => 5])->assertNotFound();

        $this->actingAs($photographer)->post(route('photographer.bookings.respond', $booking), ['decision' => 'accept'])->assertSessionHas('status');
        $this->assertSame('booked', $slot->fresh()->status);
        foreach (['next', 'next', 'next', 'next'] as $direction) {
            $this->post(route('photographer.bookings.progress', $booking), ['direction' => $direction])->assertSessionHas('status');
        }
        $this->assertSame('delivered', $booking->fresh()->status);
        $this->actingAs($customer)->get(route('customer.bookings.state', $booking))->assertOk()->assertJson(['status' => 'delivered', 'payment_status' => 'held']);
        $anotherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $this->actingAs($anotherCustomer)->get(route('customer.bookings.state', $booking))->assertNotFound();
        $this->actingAs($customer);
        $this->post(route('customer.bookings.release', $booking))->assertRedirect(route('customer.bookings').'#review-'.$booking->id);
        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertSame('released', $booking->fresh()->payment_status);
        $this->assertSame('released', $booking->payments()->first()->status);
        $this->post(route('customer.bookings.review', $booking), ['rating' => 5, 'comment' => 'Lovely photos'])->assertSessionHas('status');
        $this->assertDatabaseHas('reviews', ['booking_id' => $booking->id, 'rating' => 5]);
    }

    public function test_rejecting_booking_queues_a_full_refund_and_reopens_the_time(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture();
        $this->actingAs($customer)->post(route('customer.book.submit'), ['photographer_id' => $photographer->id, 'package_id' => $package->id, 'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur']);
        $booking = $this->completeCheckout(367.5);

        $this->actingAs($photographer)->post(route('photographer.bookings.respond', $booking), ['decision' => 'reject'])->assertSessionHas('status');
        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertSame('held', $booking->fresh()->payment_status);
        $this->assertSame('pending_refund', $booking->fresh()->refund_status);
        $this->assertSame('held', $booking->payments()->first()->status);
        $this->assertSame('available', $slot->fresh()->status);
    }

    public function test_complaint_freezes_escrow_and_admin_resolution_refunds_customer(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture();
        $this->actingAs($customer)->post(route('customer.book.submit'), ['photographer_id' => $photographer->id, 'package_id' => $package->id, 'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur']);
        $booking = $this->completeCheckout(367.5);
        $this->actingAs($photographer)->post(route('photographer.bookings.respond', $booking), ['decision' => 'accept']);
        foreach (['next', 'next', 'next', 'next'] as $direction) {
            $this->post(route('photographer.bookings.progress', $booking), ['direction' => $direction]);
        }

        $this->actingAs($customer)->post(route('customer.bookings.complaint', $booking), [
            'reason' => 'Poor photo quality', 'description' => 'The delivered photos are damaged.',
            'refund_bank_name' => 'Test Bank', 'refund_account_number' => '123456789', 'refund_account_name' => 'Test Customer',
            'evidence' => [UploadedFile::fake()->image('evidence.png')],
        ])->assertRedirect(route('customer.complaints'));
        $complaint = $booking->complaints()->firstOrFail();
        $this->assertSame('disputed', $booking->fresh()->payment_status);
        $this->assertSame('disputed', $booking->payments()->first()->status);

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint), [
            'decision' => 'approve', 'resolution' => 'Evidence supports the customer.',
        ])->assertSessionHas('status');
        $this->assertSame('resolved_approved', $complaint->fresh()->status);
        $this->assertSame('pending_refund', $booking->fresh()->refund_status);
        $this->assertSame('held', $booking->payments()->first()->status);
        $this->get(route('admin.payments.index', ['tab' => 'refunds']))->assertOk()->assertSee('Complaint Refund')->assertSee('Refunds to Customer');
    }

    public function test_refund_and_payout_receipts_are_limited_to_their_recipients(): void
    {
        [$customer, $photographer] = $this->marketplaceFixture();
        $this->actingAs($customer);
        $package = $photographer->packages()->firstOrFail();
        $slot = $photographer->availabilitySlots()->firstOrFail();
        $this->post(route('customer.book.submit'), [
            'photographer_id' => $photographer->id, 'package_id' => $package->id,
            'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur',
        ]);
        $booking = $this->completeCheckout(367.5);
        $booking->update(['refund_receipt_path' => 'private:refund.pdf', 'payout_receipt_path' => 'private:payout.pdf']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $otherPhotographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $storage = $this->mock(SupabaseStorageService::class);
        $storage->shouldReceive('downloadPrivate')->with('private:refund.pdf')->once()->andReturn(response('refund'));
        $storage->shouldReceive('downloadPrivate')->with('private:payout.pdf')->once()->andReturn(response('payout'));

        $this->actingAs($customer)->get(route('bookings.refund-receipt', $booking))->assertOk()->assertSee('refund');
        $this->get(route('bookings.payout-receipt', $booking))->assertForbidden();
        $this->actingAs($otherCustomer)->get(route('bookings.refund-receipt', $booking))->assertForbidden();
        $this->actingAs($photographer)->get(route('bookings.payout-receipt', $booking))->assertOk()->assertSee('payout');
        $this->get(route('bookings.refund-receipt', $booking))->assertForbidden();
        $this->actingAs($otherPhotographer)->get(route('bookings.payout-receipt', $booking))->assertForbidden();
    }

    public function test_late_customer_cancellation_queues_refund_and_photographer_fee_separately(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture();
        $this->actingAs($customer)->post(route('customer.book.submit'), [
            'photographer_id' => $photographer->id, 'package_id' => $package->id,
            'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur',
        ]);
        $booking = $this->completeCheckout(367.5);
        $this->actingAs($photographer)->post(route('photographer.bookings.respond', $booking), ['decision' => 'accept']);
        $photographer->photographerProfile()->update([
            'bank_name' => 'Test Bank', 'bank_account_number' => '123456789', 'bank_account_name' => 'Test Photographer',
        ]);

        $this->actingAs($customer)->post(route('customer.bookings.cancel', $booking), [
            'reason' => 'Plans changed',
            'bank_name' => 'Test Bank', 'account_number' => '987654321', 'account_name' => 'Test Customer',
        ])->assertSessionHas('status');

        $this->assertGreaterThan(0, (float) $booking->fresh()->refund_amount);
        $this->assertGreaterThan(0, (float) $booking->fresh()->photographer_comp_amount);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $this->get(route('admin.payments.index', ['tab' => 'refunds']))->assertOk()->assertSee('Late Cancellation');
        $this->get(route('admin.payments.index', ['tab' => 'payouts']))->assertOk()->assertSee('Cancellation Fee');
    }

    public function test_admin_can_reject_a_complaint_and_release_payment_to_photographer(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture();
        $this->actingAs($customer)->post(route('customer.book.submit'), ['photographer_id' => $photographer->id, 'package_id' => $package->id, 'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur']);
        $booking = $this->completeCheckout(367.5);
        $this->actingAs($photographer)->post(route('photographer.bookings.respond', $booking), ['decision' => 'accept']);
        foreach (['next', 'next', 'next', 'next'] as $direction) {
            $this->post(route('photographer.bookings.progress', $booking), ['direction' => $direction]);
        }
        $this->actingAs($customer)->post(route('customer.bookings.complaint', $booking), [
            'reason' => 'Late delivery', 'description' => 'The delivery was disputed.',
            'refund_bank_name' => 'Test Bank', 'refund_account_number' => '123456789', 'refund_account_name' => 'Test Customer',
        ]);
        $complaint = $booking->complaints()->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $photographer->photographerProfile()->update([
            'bank_name' => 'Test Bank', 'bank_account_number' => '123456789', 'bank_account_name' => 'Test Photographer',
        ]);
        $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint), [
            'decision' => 'reject', 'resolution' => 'The delivery was completed as agreed.',
        ])->assertSessionHas('status');
        $this->assertSame('resolved_rejected', $complaint->fresh()->status);
        $this->assertSame('released', $booking->fresh()->payment_status);
        $this->assertSame('released', $booking->payments()->first()->status);
        $this->get(route('admin.payments.index', ['tab' => 'payouts']))->assertOk()->assertSee('Complaint Resolution')->assertSee('Payouts to Photographer');
    }

    public function test_verification_rejection_allows_resubmission_and_approval_unlocks_discovery(): void
    {
        Http::fake();
        [$customer, $photographer] = $this->marketplaceFixture('pending');
        $this->actingAs($photographer)->post(route('photographer.verification.submit'), [
            'documents' => [UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')],
        ])->assertSessionHas('status');
        $first = $photographer->verifications()->latest()->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->post(route('admin.verifications.review', $first), ['decision' => 'reject', 'review_notes' => 'Please submit clearer ID.'])->assertSessionHas('status');
        $this->assertSame('rejected', $photographer->photographerProfile->fresh()->verification_status);

        $this->actingAs($photographer)->post(route('photographer.verification.submit'), [
            'documents' => [UploadedFile::fake()->create('clear-id.pdf', 100, 'application/pdf')],
        ])->assertSessionHas('status');
        $second = $photographer->verifications()->latest()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.verifications.review', $second), ['decision' => 'approve'])->assertSessionHas('status');
        $this->assertSame('approved', $photographer->photographerProfile->fresh()->verification_status);
        $this->actingAs($customer)->get(route('customer.discover'))->assertOk()->assertSee($photographer->name);
    }

    public function test_admin_can_create_suspend_activate_and_delete_managed_users(): void
    {
        $adminUser = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($adminUser)->post(route('admin.accounts.create-admin'), [
            'name' => 'New Admin', 'email' => 'new-admin@example.test', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHas('status');
        $admin = User::query()->where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);

        $this->post(route('admin.accounts.suspend', $admin), ['suspended_until' => now()->addDay()->format('Y-m-d H:i:s'), 'reason' => 'Review'])->assertSessionHas('status');
        $this->assertSame('suspended', $admin->fresh()->status);
        $this->post(route('admin.accounts.activate', $admin))->assertSessionHas('status');
        $this->assertSame('active', $admin->fresh()->status);

        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $this->post(route('admin.accounts.ban', $customer), ['reason' => 'Policy violation'])->assertSessionHas('status');
        $this->assertSame('banned', $customer->fresh()->status);
        $this->post(route('admin.accounts.activate', $customer))->assertSessionHas('status');
        $this->assertSame('active', $customer->fresh()->status);

        $this->delete(route('admin.accounts.delete', $admin))->assertSessionHas('status');
        $this->assertDatabaseMissing('users', ['id' => $admin->id]);

        $this->post(route('admin.accounts.ban', $adminUser), ['reason' => 'Self-protection check'])->assertSessionHasErrors('account');
    }

    public function test_uploaded_images_are_tagged_and_ai_match_ranks_matching_portfolios(): void
    {
        Http::fake();
        Config::set('services.clip.url', null);
        [$customer, $photographer] = $this->marketplaceFixture();
        $this->actingAs($photographer)->post(route('photographer.portfolio.store'), [
            'image' => UploadedFile::fake()->image('portrait.jpg'),
        ])->assertSessionHas('status');
        $portfolio = $photographer->portfolioItems()->firstOrFail();
        $this->assertNotEmpty($portfolio->detected_subject);
        $this->assertSame(5, count($portfolio->color_profile['swatches']));

        $preview = $this->actingAs($customer)->post(route('customer.discover.match'), [
            'reference_image' => UploadedFile::fake()->image('reference.jpg'), 'preview' => true,
        ], ['Accept' => 'application/json'])->assertOk();
        $preview->assertJsonPath('detected_subject', $portfolio->detected_subject);
        $preview->assertJsonPath('mood_label', $portfolio->mood_label);
        $preview->assertJsonCount(5, 'color_profile.swatches');

        $match = $this->post(route('customer.discover.match'), [
            'reference_image' => UploadedFile::fake()->image('reference.jpg'),
        ], ['Accept' => 'application/json'])->assertOk();
        $match->assertJsonPath('matches.0.id', $photographer->id);
        $match->assertJsonPath('matches.0.title', 'portrait');
        $match->assertJsonPath('matches.0.match', 85);

        $this->post(route('customer.discover.match'), [], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('reference_image');

    }

    public function test_blue_color_cast_does_not_trigger_sports_fallback(): void
    {
        Config::set('services.clip.url', null);
        $image = imagecreatetruecolor(64, 64);
        imagefill($image, 0, 0, imagecolorallocate($image, 40, 90, 200));
        $imagePath = tempnam(sys_get_temp_dir(), 'fotook-');
        imagejpeg($image, $imagePath);
        imagedestroy($image);

        try {
            $result = app(SubjectClassifierService::class)->analyze($imagePath);
            $this->assertSame('Portrait', $result['detected_subject']);
        } finally {
            unlink($imagePath);
        }
    }

    public function test_legacy_portfolio_categories_map_to_ai_subjects_for_matching(): void
    {
        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $item = $photographer->portfolioItems()->create([
            'title' => 'Portrait portfolio',
            'image_url' => '/images/portrait.jpg',
            'category' => 'Portraits',
        ]);

        $this->assertSame('Portrait', $item->subject_label);
    }

    public function test_customer_match_scores_legacy_portrait_portfolio_by_subject(): void
    {
        Config::set('services.clip.url', null);
        [$customer, $photographer] = $this->marketplaceFixture();
        $photographer->portfolioItems()->create([
            'title' => 'Legacy portrait',
            'image_url' => 'https://images.unsplash.com/portrait.jpg',
            'category' => 'Portraits',
        ]);

        $this->actingAs($customer)->post(route('customer.discover.match'), [
            'reference_image' => UploadedFile::fake()->image('blue-cast.jpg'),
        ], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('analysis.detected_subject', 'Portrait')
            ->assertJsonPath('matches.0.match', 50);
    }

    public function test_all_authenticated_role_pages_render_from_live_data(): void
    {
        [$customer, $photographer] = $this->marketplaceFixture();
        foreach (['customer.discover', 'customer.photographer', 'customer.book', 'customer.payment', 'customer.bookings', 'customer.complaints', 'customer.complaint.new', 'customer.profile'] as $route) {
            $this->actingAs($customer)->get(route($route))->assertOk();
        }
        foreach (['photographer.dashboard', 'photographer.requests', 'photographer.bookings', 'photographer.portfolio', 'photographer.packages', 'photographer.availability', 'photographer.reviews', 'photographer.profile'] as $route) {
            $this->actingAs($photographer)->get(route($route))->assertOk();
        }
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        foreach (['admin.dashboard', 'admin.verify', 'admin.bookings', 'admin.complaints'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.accounts'))->assertOk();
    }

    public function test_only_approved_photographers_are_discoverable_and_bookable(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture('pending');
        $this->actingAs($customer)->get(route('customer.discover'))->assertOk()->assertDontSee($photographer->name);
        $this->post(route('customer.book.submit'), ['photographer_id' => $photographer->id, 'package_id' => $package->id, 'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur'])->assertNotFound();
    }

    public function test_unavailable_slot_cannot_be_discovered_or_booked(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture();
        $this->actingAs($photographer)->post(route('photographer.availability.store'), [
            'availability_mode' => 'always', 'month' => $slot->starts_at->format('Y-m'),
            'unavailable_dates' => [$slot->starts_at->toDateString()],
        ])->assertSessionHas('status');
        $this->actingAs($customer)->get(route('customer.discover', ['available_on' => $slot->starts_at->toDateString()]))->assertOk()->assertDontSee($photographer->name);
        $this->post(route('customer.book.submit'), ['photographer_id' => $photographer->id, 'package_id' => $package->id, 'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Kuala Lumpur'])->assertSessionHasErrors('starts_at');
    }

    public function test_discovery_and_booking_respect_photographer_coverage(): void
    {
        [$customer, $photographer, $package, $slot] = $this->marketplaceFixture();
        $photographer->photographerProfile()->update([
            'latitude' => 3.139, 'longitude' => 101.6869, 'coverage_radius_km' => 30,
        ]);
        $distant = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $distant->photographerProfile()->create([
            'display_name' => $distant->name, 'location' => 'Penang',
            'latitude' => 5.4141, 'longitude' => 100.3288,
            'coverage_radius_km' => 30, 'verification_status' => 'approved',
        ]);

        $this->actingAs($customer)->get(route('customer.discover', [
            'location' => 'Kuala Lumpur', 'lat' => 3.139, 'lng' => 101.6869,
        ]))->assertOk()->assertSee('0.0 KM AWAY')->assertDontSee($distant->name);

        $booking = [
            'photographer_id' => $photographer->id, 'package_id' => $package->id,
            'starts_at' => $slot->starts_at->toIso8601String(), 'location' => 'Penang',
            'session_latitude' => 5.4141, 'session_longitude' => 100.3288,
        ];
        $this->post(route('customer.book.submit'), $booking)->assertSessionHasErrors('location');

        $booking['location'] = 'Kuala Lumpur';
        $booking['session_latitude'] = 3.139;
        $booking['session_longitude'] = 101.6869;
        $this->post(route('customer.book.submit'), $booking)
            ->assertRedirect(route('customer.payment'))
            ->assertSessionHas('fotook.checkout.session_latitude', 3.139);
    }

    /** @return array{User, User, PhotographerPackage, AvailabilitySlot} */
    private function marketplaceFixture(string $verificationStatus = 'approved'): array
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $photographer = User::factory()->create(['role' => 'photographer', 'status' => 'active']);
        $photographer->photographerProfile()->create([
            'display_name' => $photographer->name, 'location' => 'Kuala Lumpur', 'specialties' => ['Portraits'],
            'verification_status' => $verificationStatus,
        ]);
        $package = $photographer->packages()->create(['name' => 'Portrait Session', 'price' => 350, 'currency' => 'MYR', 'duration_minutes' => 60, 'photo_count' => 20, 'is_active' => true]);
        $startsAt = Carbon::now()->addDays(4)->setTime(10, 0)->seconds(0);
        $slot = $photographer->availabilitySlots()->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addHour(), 'status' => 'available']);

        return [$customer, $photographer, $package, $slot];
    }

    private function completeCheckout(float $amount): Booking
    {
        $billCode = 'FT-TEST-BILL';
        Http::fake(function ($request) use ($amount, $billCode) {
            if (str_ends_with($request->url(), '/createBill')) {
                return Http::response([['BillCode' => $billCode]]);
            }
            if (str_ends_with($request->url(), '/getBillTransactions')) {
                return Http::response([[
                    'billpaymentStatus' => '1',
                    'billpaymentAmount' => number_format($amount, 2, '.', ''),
                ]]);
            }

            return Http::response([]);
        });

        $this->post(route('customer.payment.submit'), ['payment_method' => 'card'])
            ->assertRedirect(config('services.toyyibpay.base_url').'/'.$billCode);
        $booking = Booking::query()->latest('id')->firstOrFail();
        $this->post(route('payments.toyyibpay.callback'), ['billcode' => $billCode])->assertOk();

        return $booking->fresh();
    }
}
