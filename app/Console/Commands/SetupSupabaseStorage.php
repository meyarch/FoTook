<?php

namespace App\Console\Commands;

use App\Services\SupabaseStorageService;
use Illuminate\Console\Command;
use Throwable;

class SetupSupabaseStorage extends Command
{
    protected $signature = 'supabase:setup-storage';

    protected $description = 'Create FoTook Supabase Storage buckets if missing';

    public function handle(SupabaseStorageService $storage): int
    {
        if (! $storage->configured()) {
            $this->error('Set SUPABASE_URL and SUPABASE_SERVICE_ROLE_KEY first.');

            return self::FAILURE;
        }

        foreach ([
            [config('services.supabase.storage_bucket', 'portfolios'), true],
            [config('services.supabase.private_bucket', 'fotook-private'), false],
        ] as [$bucket, $public]) {
            try {
                $created = $storage->ensureBucket($bucket, $public);
                $this->info($created ? "Created {$bucket} bucket." : "{$bucket} bucket already exists.");
            } catch (Throwable $exception) {
                $this->error("Could not provision {$bucket}: {$exception->getMessage()}");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
