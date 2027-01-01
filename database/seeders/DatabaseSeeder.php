<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'FoTook Customer', 'email' => 'customer@fotook.test', 'role' => 'customer'],
            ['name' => 'FoTook Photographer', 'email' => 'photographer@fotook.test', 'role' => 'photographer', 'phone' => '+60123456789'],
            ['name' => 'FoTook Admin', 'email' => 'admin@fotook.test', 'role' => 'admin'],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    ...$account,
                    'email_verified_at' => now(),
                    'password' => 'password',
                    'status' => 'active',
                ],
            );
        }

        $photographer = User::query()->where('email', 'photographer@fotook.test')->firstOrFail();

        $photographer->photographerProfile()->updateOrCreate([], [
            'display_name' => $photographer->name,
            'location' => 'Kuala Lumpur, Malaysia',
            'bio' => 'Portrait and event photographer available for bookings around Kuala Lumpur.',
            'years_experience' => 5,
            'specialties' => ['Portraits', 'Events'],
            'verification_status' => 'approved',
        ]);

        $package = $photographer->packages()->updateOrCreate(
            ['name' => 'Essential Session'],
            [
                'description' => 'A relaxed one-hour portrait session with edited digital photos.',
                'price' => 350,
                'currency' => 'MYR',
                'duration_minutes' => 60,
                'photo_count' => 20,
                'inclusions' => ['One-hour session', '20 edited digital photos'],
                'is_active' => true,
            ],
        );

        $photographer->portfolioItems()->updateOrCreate(
            ['title' => 'Kuala Lumpur Portraits'],
            [
                'description' => 'A sample portrait portfolio entry for testing.',
                'image_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb',
                'category' => 'Portraits',
                'sort_order' => 1,
            ],
        );

        $startsAt = Carbon::now()->addDays(7)->setTime(10, 0);
        $photographer->availabilitySlots()->updateOrCreate(
            ['starts_at' => $startsAt],
            ['ends_at' => $startsAt->copy()->addHour(), 'status' => 'available'],
        );

        $customer = User::query()->where('email', 'customer@fotook.test')->firstOrFail();
        $customer->customerBookings()->updateOrCreate(
            ['reference' => 'FT-DEMO-0001'],
            [
                'photographer_id' => $photographer->id,
                'package_id' => $package->id,
                'package_name' => $package->name,
                'session_starts_at' => $startsAt,
                'session_ends_at' => $startsAt->copy()->addHour(),
                'location' => 'Kuala Lumpur, Malaysia',
                'customer_notes' => 'Sample booking for testing the customer and photographer dashboards.',
                'subtotal' => $package->price,
                'platform_fee' => 0,
                'currency' => 'MYR',
                'status' => 'requested',
                'payment_status' => 'unpaid',
            ],
        );

        $photographer->verifications()->updateOrCreate(
            ['status' => 'approved'],
            [
                'documents' => ['identity' => 'demo-identity.pdf', 'portfolio' => 'demo-portfolio.pdf'],
                'submitted_at' => now(),
                'reviewed_by' => User::query()->where('email', 'admin@fotook.test')->value('id'),
                'reviewed_at' => now(),
                'review_notes' => 'Approved sample verification record.',
            ],
        );

        $this->call(PhotographerAccountsSeeder::class);
    }
}
