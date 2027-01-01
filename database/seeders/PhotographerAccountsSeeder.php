<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class PhotographerAccountsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([2, 3, 4, 5] as $number) {
            $photographer = User::query()->firstOrCreate(
                ['email' => "photog{$number}@fotook.test"],
                [
                    'name' => "FoTook Photographer {$number}",
                    'role' => 'photographer',
                    'password' => 'password',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ],
            );

            $photographer->photographerProfile()->firstOrCreate([], [
                'display_name' => $photographer->name,
                'location' => 'Kuala Lumpur, Malaysia',
                'verification_status' => 'approved',
            ]);
        }
    }
}
