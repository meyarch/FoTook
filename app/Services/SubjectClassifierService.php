<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SubjectClassifierService
{
    public const SUBJECTS = ['Wedding', 'Portrait', 'Sports & Football', 'Landscape & Nature', 'Graduation', 'Street & Urban', 'Event & Concert', 'Product & Food'];

    public function __construct(private ImageOrientationService $orientation)
    {
    }

    /** @return array{detected_subject: string, subject_confidence: float, embedding: ?array} */
    public function analyze(string $imagePath): array
    {
        $url = config('services.clip.url');
        if (is_string($url) && $url !== '') {
            $request = Http::timeout(30);
            if (config('services.clip.key')) {
                $request = $request->withToken(config('services.clip.key'));
            }
            try {
                $image = $this->orientation->load($imagePath);
                if ($image === false) {
                    throw new \RuntimeException('Unable to read uploaded image.');
                }
                ob_start();
                imagejpeg($image, null, 90);
                $orientedImage = ob_get_clean();
                imagedestroy($image);
                $response = $request->attach('image', $orientedImage, pathinfo($imagePath, PATHINFO_FILENAME).'.jpg', ['Content-Type' => 'image/jpeg'])
                    ->post($url, ['labels' => self::SUBJECTS]);
                $result = $response->throw()->json();
                if (in_array($result['subject'] ?? null, self::SUBJECTS, true) && is_numeric($result['confidence'] ?? null)) {
                    $embedding = $result['embedding'] ?? null;
                    if (! is_array($embedding) || count($embedding) !== 512 || count(array_filter($embedding, 'is_numeric')) !== 512) {
                        $embedding = null;
                    }

                    return ['detected_subject' => $result['subject'], 'subject_confidence' => min(1, max(0, (float) $result['confidence'])), 'embedding' => $embedding];
                }
            } catch (Throwable $exception) {
                Log::error('AI Match subject classifier request failed.', ['exception' => $exception]);
                // Local image heuristics keep tagging available when the optional classifier is offline.
            }
        }

        $image = $this->orientation->load($imagePath);
        $green = 0;
        $samples = 0;
        if ($image !== false) {
            for ($y = 0; $y < 16; $y++) {
                for ($x = 0; $x < 16; $x++) {
                    $rgb = imagecolorat($image, (int) ($x / 16 * imagesx($image)), (int) ($y / 16 * imagesy($image)));
                    $r = ($rgb >> 16) & 255;
                    $g = ($rgb >> 8) & 255;
                    $b = $rgb & 255;
                    $green += $g > $r * 1.08 && $g > $b * 1.08 ? 1 : 0;
                    $samples++;
                }
            }
            imagedestroy($image);
        }
        // shortcut: offline fallback recognizes portraits and strongly green landscapes, when CLIP is configured use it for all genres.
        $subject = $green > $samples * 0.45 ? 'Landscape & Nature' : 'Portrait';

        return ['detected_subject' => $subject, 'subject_confidence' => 0.25, 'embedding' => null];
    }
}
