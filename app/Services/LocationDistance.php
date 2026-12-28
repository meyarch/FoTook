<?php

namespace App\Services;

use App\Models\PhotographerProfile;

class LocationDistance
{
    public static function fromProfile(PhotographerProfile $profile, ?float $latitude, ?float $longitude): ?float
    {
        if ($profile->latitude === null || $profile->longitude === null || $latitude === null || $longitude === null) {
            return null;
        }

        return self::kilometers((float) $profile->latitude, (float) $profile->longitude, $latitude, $longitude);
    }

    public static function kilometers(float $latitude, float $longitude, float $otherLatitude, float $otherLongitude): float
    {
        $latitudeDelta = deg2rad($otherLatitude - $latitude);
        $longitudeDelta = deg2rad($otherLongitude - $longitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($otherLatitude)) * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * asin(sqrt(min(1, max(0, $a))));
    }
}
