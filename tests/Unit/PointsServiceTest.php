<?php

namespace Tests\Unit;

use App\Models\Tier;
use App\Services\PointsService;
use Tests\TestCase;

class PointsServiceTest extends TestCase
{
    public function testCalculatesBasePointsWithoutTier()
    {
        $service = new PointsService();

        $this->assertSame(250, $service->calculatePointsForSpend(25.00));
        $this->assertSame(199, $service->calculatePointsForSpend(19.99));
    }

    public function testCalculatesPointsUsingTierMultiplier()
    {
        $service = new PointsService();

        $silver = new Tier(['multiplier' => 1.25]);
        $gold = new Tier(['multiplier' => 1.50]);

        $this->assertSame(125, $service->calculatePointsForSpend(10.00, $silver));
        $this->assertSame(150, $service->calculatePointsForSpend(10.00, $gold));
        $this->assertSame(374, $service->calculatePointsForSpend(24.99, $gold));
    }
}
