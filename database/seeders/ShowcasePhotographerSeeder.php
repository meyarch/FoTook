<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ShowcasePhotographerSeeder extends Seeder
{
    /**
     * Add a small, repeatable set of public demo photographers for marketplace QA.
     */
    public function run(): void
    {
        $showcasePhotographers = [
            [
                'name' => 'Aisha Rahman',
                'email' => 'demo.photographer.aisha@fotook.test',
                'location' => 'Kuala Lumpur, Malaysia',
                'specialties' => ['Portraits', 'Editorial'],
                'bio' => 'Demo portrait and editorial photographer, available for thoughtful studio and outdoor sessions.',
                'years_experience' => 6,
                'package_name' => 'Portrait Story',
                'package_description' => 'A relaxed portrait session with a curated set of edited images.',
                'price' => 420,
                'duration_minutes' => 90,
                'photo_count' => 25,
                'available_days' => 10,
                'portfolio' => [
                    ['title' => 'Soft Light Portraits', 'category' => 'Portraits', 'image' => 'photo-1534528741775-53994a69daeb'],
                    ['title' => 'Quiet Editorial', 'category' => 'Editorial', 'image' => 'photo-1494790108377-be9c29b29330'],
                    ['title' => 'Studio Notes', 'category' => 'Portraits', 'image' => 'photo-1508214751196-bcfd4ca60f91'],
                ],
            ],
            [
                'name' => 'Daniel Tan',
                'email' => 'demo.photographer.daniel@fotook.test',
                'location' => 'Johor Bahru, Johor, Malaysia',
                'specialties' => ['Weddings', 'Events'],
                'bio' => 'Demo wedding and event photographer focused on candid moments and warm, natural color.',
                'years_experience' => 8,
                'package_name' => 'Celebration Day',
                'package_description' => 'Event coverage with edited highlights delivered in an online gallery.',
                'price' => 850,
                'duration_minutes' => 180,
                'photo_count' => 60,
                'available_days' => 12,
                'portfolio' => [
                    ['title' => 'A Day to Remember', 'category' => 'Weddings', 'image' => 'photo-1519741497674-611481863552'],
                    ['title' => 'Golden Hour Vows', 'category' => 'Weddings', 'image' => 'photo-1511285560929-80b456fea0bc'],
                    ['title' => 'The Celebration', 'category' => 'Events', 'image' => 'photo-1464366400600-7168b8af9bc3'],
                ],
            ],
            [
                'name' => 'Mei Lin',
                'email' => 'demo.photographer.mei@fotook.test',
                'location' => 'George Town, Penang, Malaysia',
                'specialties' => ['Editorial', 'Commercial'],
                'bio' => 'Demo commercial and editorial photographer drawn to architecture, texture, and everyday stories.',
                'years_experience' => 5,
                'package_name' => 'Editorial Collection',
                'package_description' => 'A creative half-day shoot for editorial, product, or brand stories.',
                'price' => 680,
                'duration_minutes' => 150,
                'photo_count' => 40,
                'available_days' => 14,
                'portfolio' => [
                    ['title' => 'Island Color', 'category' => 'Editorial', 'image' => 'photo-1500530855697-b586d89ba3ee'],
                    ['title' => 'Coastal Lines', 'category' => 'Commercial', 'image' => 'photo-1501785888041-af3ef285b470'],
                    ['title' => 'Open Air', 'category' => 'Editorial', 'image' => 'photo-1470770841072-f978cf4d019e'],
                ],
            ],
        ];

        foreach ($showcasePhotographers as $showcase) {
            $photographer = User::query()->firstOrCreate(
                ['email' => $showcase['email']],
                [
                    'name' => $showcase['name'],
                    'password' => Str::random(48),
                    'role' => 'photographer',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ],
            );

            $photographer->photographerProfile()->updateOrCreate([], [
                'display_name' => $showcase['name'],
                'location' => $showcase['location'],
                'bio' => $showcase['bio'],
                'years_experience' => $showcase['years_experience'],
                'specialties' => $showcase['specialties'],
                'verification_status' => 'approved',
            ]);

            $photographer->packages()->updateOrCreate(
                ['name' => $showcase['package_name']],
                [
                    'description' => $showcase['package_description'],
                    'price' => $showcase['price'],
                    'currency' => 'MYR',
                    'duration_minutes' => $showcase['duration_minutes'],
                    'photo_count' => $showcase['photo_count'],
                    'inclusions' => ['Edited digital photos', 'Private online gallery'],
                    'is_active' => true,
                ],
            );

            foreach ($showcase['portfolio'] as $index => $item) {
                $photographer->portfolioItems()->updateOrCreate(
                    ['title' => $item['title']],
                    [
                        'description' => 'Sample portfolio work for checking the FoTook discovery gallery.',
                        'image_url' => 'https://images.unsplash.com/'.$item['image'].'?auto=format&fit=crop&w=1200&q=85',
                        'category' => $item['category'],
                        'sort_order' => $index + 1,
                    ],
                );
            }

            $startsAt = Carbon::now()->addDays($showcase['available_days'])->setTime(10, 0);
            $photographer->availabilitySlots()->updateOrCreate(
                ['starts_at' => $startsAt],
                ['ends_at' => $startsAt->copy()->addMinutes($showcase['duration_minutes']), 'status' => 'available'],
            );
        }
    }
}
