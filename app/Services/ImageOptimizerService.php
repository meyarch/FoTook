<?php

namespace App\Services;

class ImageOptimizerService
{
    public function __construct(private ImageOrientationService $orientation)
    {
    }

    public function optimize(string $imagePath, int $maxDimension = 2048): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            if (class_exists(\Imagick::class)) {
                return $this->optimizeWithImagick($imagePath, $maxDimension);
            }

            throw new \RuntimeException('GD with WebP support or Imagick is required to optimize portfolio images.');
        }

        $source = $this->orientation->load($imagePath);
        if ($source === false) {
            throw new \RuntimeException('Unable to read image for WebP optimization.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxDimension / max($width, $height));
        $optimized = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($optimized, false);
        imagesavealpha($optimized, true);
        imagecopyresampled($optimized, $source, 0, 0, 0, 0, imagesx($optimized), imagesy($optimized), $width, $height);
        imagedestroy($source);

        ob_start();
        $encoded = imagewebp($optimized, null, 84);
        $webp = ob_get_clean();
        imagedestroy($optimized);

        if (! $encoded || $webp === false || $webp === '') {
            throw new \RuntimeException('Unable to encode optimized WebP image.');
        }

        return $webp;
    }

    private function optimizeWithImagick(string $imagePath, int $maxDimension): string
    {
        $image = new \Imagick($imagePath);
        $this->orientation->orientImagick($image);
        if (max($image->getImageWidth(), $image->getImageHeight()) > $maxDimension) {
            $image->thumbnailImage($maxDimension, $maxDimension, true, true);
        }
        $image->setImageFormat('webp');
        $image->setImageCompressionQuality(84);
        $optimized = $image->getImageBlob();
        $image->clear();

        if ($optimized === '') {
            throw new \RuntimeException('Unable to encode optimized WebP image.');
        }

        return $optimized;
    }
}
