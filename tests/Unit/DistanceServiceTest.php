<?php

namespace Tests\Unit;

use App\Models\Campaign;
use App\Models\CampaignLocation;
use App\Services\DistanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private DistanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DistanceService;
    }

    public function test_haversine_distance_calculation(): void
    {
        $distance = $this->service->haversineDistance(25.760485, 88.245853, 25.761, 88.246);

        $this->assertGreaterThan(0, $distance);
        $this->assertLessThan(1, $distance);
    }

    public function test_nearest_locations_are_sorted(): void
    {
        $campaign = Campaign::create(['name' => 'Distance Test', 'status' => 'active']);

        CampaignLocation::create([
            'campaign_id' => $campaign->id,
            'booth_name' => 'Far Booth',
            'latitude' => 26.0,
            'longitude' => 89.0,
        ]);

        CampaignLocation::create([
            'campaign_id' => $campaign->id,
            'booth_name' => 'Near Booth',
            'latitude' => 25.761,
            'longitude' => 88.246,
        ]);

        $nearest = $this->service->getNearestLocations($campaign->id, 25.760485, 88.245853, 2);

        $this->assertCount(2, $nearest);
        $this->assertEquals('Near Booth', $nearest->first()['location']->booth_name);
        $this->assertLessThan(
            $nearest->last()['distance_km'],
            $nearest->first()['distance_km']
        );
    }
}
