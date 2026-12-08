<?php

namespace App\Services;

class ImageOrientationService
{
    public function load(string $imagePath): \GdImage|false
    {
        $contents = file_get_contents($imagePath);
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        $mimeType = @getimagesize($imagePath)['mime'] ?? null;
        if ($image === false || ! function_exists('exif_read_data') || ! in_array($mimeType, ['image/jpeg', 'image/tiff'], true)) {
            return $image;
        }

        $orientation = @exif_read_data($imagePath)['Orientation'] ?? 1;
        $flip = match ($orientation) {
            2, 5, 7 => IMG_FLIP_HORIZONTAL,
            4 => IMG_FLIP_VERTICAL,
            default => null,
        };
        if ($flip !== null) {
            imageflip($image, $flip);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => null,
        };
        if ($angle !== null) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated !== false) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        return $image;
    }

    public function orientImagick(\Imagick $image): void
    {
        if (method_exists($image, 'autoOrientImage')) {
            $image->autoOrientImage();
        }
    }
}
