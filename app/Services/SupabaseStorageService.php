<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class SupabaseStorageService
{
    private const PRIVATE_MARKER = 'supabase-private:';
    private const PRIVATE_BUCKET_MARKER = 'supabase-private-bucket:';

    public function upload(string $path, string $binaryContents, string $mimeType): string
    {
        $bucket = config('services.supabase.storage_bucket', 'portfolios');
        $this->putObject($bucket, $path, $binaryContents, $mimeType);

        return $this->publicUrl($bucket, $path);
    }

    public function uploadPrivate(string $path, string $binaryContents, string $mimeType, ?string $bucket = null): string
    {
        $bucket ??= config('services.supabase.private_bucket', 'fotook-private');
        $this->putObject($bucket, $path, $binaryContents, $mimeType);

        return $bucket === config('services.supabase.private_bucket', 'fotook-private')
            ? self::PRIVATE_MARKER.$path
            : self::PRIVATE_BUCKET_MARKER.$bucket.':'.$path;
    }

    public function delete(string $publicUrlOrPath): bool
    {
        try {
            $object = $this->resolveObject($publicUrlOrPath);
            if ($object === null) {
                return true;
            }

            $response = $this->request()->delete($this->objectUrl($object['bucket'], $object['path']));
            if (! $response->successful() && ! $response->notFound()) {
                Log::error('Supabase Storage object deletion returned an unsuccessful response.', [
                    'reference' => $publicUrlOrPath,
                    'status' => $response->status(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            Log::error('Supabase Storage object deletion failed.', ['reference' => $publicUrlOrPath, 'exception' => $exception]);

            return false;
        }
    }

    public function downloadPrivate(string $storedPath): HttpResponse
    {
        $object = $this->resolveObject($storedPath);
        abort_unless($object !== null && (str_starts_with($storedPath, self::PRIVATE_MARKER) || str_starts_with($storedPath, self::PRIVATE_BUCKET_MARKER)), 404);
        $response = $this->request()->get($this->baseUrl().'/storage/v1/object/authenticated/'.$this->encodePath($object['bucket'].'/'.$object['path']))->throw();

        return response($response->body())
            ->header('Content-Type', $response->header('Content-Type') ?: 'application/octet-stream')
            ->header('Content-Disposition', 'attachment; filename="'.basename($object['path']).'"');
    }

    public function isSupabasePublicUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) && $this->resolveObject($url) !== null;
    }

    public function publicUrl(string $bucket, string $path): string
    {
        return $this->baseUrl().'/storage/v1/object/public/'.$this->encodePath($bucket.'/'.$path);
    }

    public function configured(): bool
    {
        return is_string(config('services.supabase.url')) && config('services.supabase.url') !== ''
            && is_string(config('services.supabase.service_role_key')) && config('services.supabase.service_role_key') !== '';
    }

    public function ensureBucket(string $bucket, bool $public): bool
    {
        $buckets = $this->request()->get($this->baseUrl().'/storage/v1/bucket')->throw()->json();
        $existing = collect($buckets)->first(fn (array $entry): bool => ($entry['id'] ?? $entry['name'] ?? null) === $bucket);
        if ($existing !== null) {
            if ((bool) ($existing['public'] ?? false) !== $public) {
                throw new \RuntimeException("Bucket {$bucket} already exists with the wrong visibility.");
            }

            return false;
        }

        $this->request()->post($this->baseUrl().'/storage/v1/bucket', [
            'id' => $bucket,
            'name' => $bucket,
            'public' => $public,
        ])->throw();

        return true;
    }

    private function putObject(string $bucket, string $path, string $binaryContents, string $mimeType): void
    {
        $this->request()->withBody($binaryContents, $mimeType)
            ->withHeaders(['x-upsert' => 'true'])
            ->post($this->objectUrl($bucket, $path))
            ->throw();
    }

    private function request(): \Illuminate\Http\Client\PendingRequest
    {
        $key = config('services.supabase.service_role_key');
        if (! $this->configured()) {
            throw new \RuntimeException('Set SUPABASE_URL and SUPABASE_SERVICE_ROLE_KEY before using Supabase Storage.');
        }

        return Http::timeout(30)->withToken($key)->withHeaders(['apikey' => $key]);
    }

    /** @return array{bucket: string, path: string}|null */
    private function resolveObject(string $reference): ?array
    {
        if (str_starts_with($reference, self::PRIVATE_MARKER)) {
            return ['bucket' => config('services.supabase.private_bucket', 'fotook-private'), 'path' => substr($reference, strlen(self::PRIVATE_MARKER))];
        }

        if (str_starts_with($reference, self::PRIVATE_BUCKET_MARKER)) {
            [$bucket, $path] = explode(':', substr($reference, strlen(self::PRIVATE_BUCKET_MARKER)), 2);

            return $bucket !== '' && $path !== '' ? ['bucket' => $bucket, 'path' => $path] : null;
        }

        if (filter_var($reference, FILTER_VALIDATE_URL)) {
            $url = parse_url($reference);
            $base = parse_url($this->baseUrl());
            if (strtolower($url['host'] ?? '') !== strtolower($base['host'] ?? '')) {
                return null;
            }
            $prefix = '/storage/v1/object/public/'.rawurlencode(config('services.supabase.storage_bucket', 'portfolios')).'/';
            if (! str_starts_with($url['path'] ?? '', $prefix)) {
                return null;
            }

            return ['bucket' => config('services.supabase.storage_bucket', 'portfolios'), 'path' => rawurldecode(substr($url['path'], strlen($prefix)))];
        }

        return ['bucket' => config('services.supabase.storage_bucket', 'portfolios'), 'path' => ltrim($reference, '/')];
    }

    private function objectUrl(string $bucket, string $path): string
    {
        return $this->baseUrl().'/storage/v1/object/'.$this->encodePath($bucket.'/'.$path);
    }

    private function baseUrl(): string
    {
        $url = preg_replace('#/rest/v1$#i', '', rtrim((string) config('services.supabase.url'), '/'));
        if ($url === '') {
            throw new \RuntimeException('Set SUPABASE_URL before using Supabase Storage.');
        }

        return $url;
    }

    private function encodePath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }
}
