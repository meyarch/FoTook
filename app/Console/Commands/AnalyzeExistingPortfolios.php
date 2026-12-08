<?php

namespace App\Console\Commands;

use App\Models\PortfolioItem;
use App\Services\ColorMoodAnalyzerService;
use App\Services\ImageOptimizerService;
use App\Services\SubjectClassifierService;
use App\Services\SupabaseStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AnalyzeExistingPortfolios extends Command
{
    protected $signature = 'portfolios:analyze-existing {--prune-missing : Delete legacy seeded rows 1–11 with missing local files}';

    protected $description = 'Analyze and migrate existing portfolio images to Supabase Storage';

    public function handle(
        ColorMoodAnalyzerService $colors,
        SubjectClassifierService $subjects,
        ImageOptimizerService $optimizer,
        SupabaseStorageService $storage,
    ): int {
        PortfolioItem::query()->chunkById(100, function ($items) use ($colors, $subjects, $optimizer, $storage): void {
            foreach ($items as $item) {
                if ($item->detected_subject !== null && $storage->isSupabasePublicUrl($item->image_url)) {
                    continue;
                }

                $downloadedPath = null;
                try {
                    $sourcePath = $this->sourcePath($item, $downloadedPath);
                    if ($sourcePath === null) {
                        continue;
                    }

                    $analysis = [...$colors->analyze($sourcePath), ...$subjects->analyze($sourcePath)];
                    $webp = $optimizer->optimize($sourcePath);
                    $newUrl = $storage->upload('portfolio/'.Str::uuid().'.webp', $webp, 'image/webp');

                    try {
                        $oldUrl = $item->image_url;
                        $item->forceFill(['image_url' => $newUrl])->save();
                        $item->storeAnalysis($analysis);
                    } catch (Throwable $exception) {
                        $storage->delete($newUrl);
                        throw $exception;
                    }

                    if ($storage->isSupabasePublicUrl($oldUrl)) {
                        $storage->delete($oldUrl);
                    }
                    $this->info("Analyzed and migrated portfolio {$item->id}");
                } catch (Throwable $exception) {
                    $this->warn("Portfolio {$item->id} failed: {$exception->getMessage()}");
                } finally {
                    if ($downloadedPath !== null && is_file($downloadedPath)) {
                        unlink($downloadedPath);
                    }
                }
            }
        });

        return self::SUCCESS;
    }

    private function sourcePath(PortfolioItem $item, ?string &$downloadedPath): ?string
    {
        $url = $item->image_url;
        $parsed = parse_url($url);
        $path = $parsed['path'] ?? $url;
        $localPath = preg_replace('#^/?storage/#', '', $path);
        if (Storage::disk('public')->exists($localPath)) {
            return Storage::disk('public')->path($localPath);
        }

        $appHost = strtolower(parse_url((string) config('app.url'), PHP_URL_HOST) ?: '');
        $isLocalUrl = strtolower($parsed['host'] ?? '') === $appHost && str_starts_with($path, '/storage/');
        if (! $isLocalUrl && ($parsed['scheme'] ?? null) === 'https') {
            $host = strtolower($parsed['host'] ?? '');
            if (! $this->isPublicHost($host)) {
                $this->warn("Portfolio {$item->id} uses a non-public remote image host.");

                return null;
            }

            $response = Http::timeout(20)->withOptions(['allow_redirects' => false])->get($url);
            if (! $response->successful() || strlen($response->body()) > 20 * 1024 * 1024 || getimagesizefromstring($response->body()) === false) {
                $this->warn("Could not fetch remote image for portfolio {$item->id}");

                return null;
            }

            $downloadedPath = tempnam(sys_get_temp_dir(), 'fotook-portfolio-');
            if ($downloadedPath === false || file_put_contents($downloadedPath, $response->body()) === false) {
                throw new \RuntimeException('Could not write temporary portfolio image.');
            }

            return $downloadedPath;
        }

        if (($parsed['scheme'] ?? null) !== null && ! $isLocalUrl) {
            $this->warn("Portfolio {$item->id} has an unsupported image URL.");

            return null;
        }

        if ($this->option('prune-missing') && $item->id >= 1 && $item->id <= 11) {
            $item->delete();
            $this->warn("Removed legacy portfolio {$item->id} with a missing local image.");
        } else {
            $this->warn("Missing local image for portfolio {$item->id}");
        }

        return null;
    }

    private function isPublicHost(string $host): bool
    {
        $host = trim($host, '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP)
            ? [$host]
            : [...(gethostbynamel($host) ?: []), ...array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6')];

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
