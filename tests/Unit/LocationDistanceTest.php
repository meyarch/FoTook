<?php

namespace Tests\Unit;

use App\Services\LocationDistance;
use PHPUnit\Framework\TestCase;

class LocationDistanceTest extends TestCase
{
    public function test_haversine_distance_handles_identical_and_distant_points(): void
    {
        $this->assertEqualsWithDelta(0, LocationDistance::kilometers(3.139, 101.6869, 3.139, 101.6869), 0.001);
        $this->assertEqualsWithDelta(111.195, LocationDistance::kilometers(0, 0, 1, 0), 0.01);
        $this->assertEqualsWithDelta(222.39, LocationDistance::kilometers(0, 179, 0, -179), 0.01);
    }
}
