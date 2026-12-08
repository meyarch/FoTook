<?php

namespace App\Services;

class ColorMoodAnalyzerService
{
    public function __construct(private ImageOrientationService $orientation)
    {
    }

    /** @return array{mood_label: string, color_profile: array{swatches: list<array{hex: string, lab: array{l: float, a: float, b: float}}>, lightness: float, saturation: float, temperature: float}} */
    public function analyze(string $imagePath): array
    {
        $image = $this->orientation->load($imagePath);
        if ($image === false) {
            throw new \RuntimeException('Unable to read uploaded image.');
        }

        $sample = imagecreatetruecolor(64, 64);
        imagecopyresampled($sample, $image, 0, 0, 0, 0, 64, 64, imagesx($image), imagesy($image));
        imagedestroy($image);

        $bins = [];
        $lightness = 0.0;
        $saturation = 0.0;
        $temperature = 0.0;
        for ($y = 0; $y < 64; $y++) {
            for ($x = 0; $x < 64; $x++) {
                $rgb = imagecolorat($sample, $x, $y);
                $red = ($rgb >> 16) & 255;
                $green = ($rgb >> 8) & 255;
                $blue = $rgb & 255;
                $key = sprintf('%02x%02x%02x', $red >> 4, $green >> 4, $blue >> 4);
                $bins[$key] = ($bins[$key] ?? 0) + 1;
                [$l, $a, $b] = $this->lab($red, $green, $blue);
                $lightness += $l;
                $saturation += max($red, $green, $blue) === 0 ? 0 : (max($red, $green, $blue) - min($red, $green, $blue)) / max($red, $green, $blue);
                $temperature += $b;
            }
        }
        imagedestroy($sample);

        arsort($bins);
        $swatches = [];
        foreach (array_slice($bins, 0, 5, true) as $key => $count) {
            $red = (hexdec(substr($key, 0, 2)) * 16) + 8;
            $green = (hexdec(substr($key, 2, 2)) * 16) + 8;
            $blue = (hexdec(substr($key, 4, 2)) * 16) + 8;
            [$l, $a, $b] = $this->lab($red, $green, $blue);
            $swatches[] = ['hex' => '#'.sprintf('%02X%02X%02X', $red, $green, $blue), 'lab' => ['l' => $l, 'a' => $a, 'b' => $b]];
        }
        while (count($swatches) < 5) {
            $swatches[] = $swatches[0];
        }

        $lightness /= 4096;
        $saturation = round($saturation / 4096 * 100, 2);
        $temperature = $temperature / 4096;
        $mood = $lightness > 72 ? 'Bright & Airy' : ($lightness < 34 ? 'Moody' : ($temperature > 12 ? 'Warm Golden' : ($temperature < -12 ? 'Cool Blue' : ($saturation < 24 ? 'Soft Neutral' : 'Vibrant'))));

        return ['mood_label' => $mood, 'color_profile' => ['swatches' => $swatches, 'lightness' => round($lightness, 2), 'saturation' => $saturation, 'temperature' => round($temperature, 2)]];
    }

    /** @return array{float, float, float} */
    private function lab(int $red, int $green, int $blue): array
    {
        $channels = array_map(static function (int $value): float {
            $value /= 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, [$red, $green, $blue]);
        [$r, $g, $b] = $channels;
        $x = ($r * 0.4124564 + $g * 0.3575761 + $b * 0.1804375) / 0.95047;
        $y = $r * 0.2126729 + $g * 0.7151522 + $b * 0.0721750;
        $z = ($r * 0.0193339 + $g * 0.1191920 + $b * 0.9503041) / 1.08883;
        $f = static fn (float $value): float => $value > 0.008856 ? $value ** (1 / 3) : 7.787 * $value + 16 / 116;
        $fx = $f($x);
        $fy = $f($y);
        $fz = $f($z);

        return [round(116 * $fy - 16, 2), round(500 * ($fx - $fy), 2), round(200 * ($fy - $fz), 2)];
    }
}
