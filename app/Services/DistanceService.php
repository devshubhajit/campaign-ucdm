<?php

namespace App\Services;

use App\Models\CampaignLocation;
use Illuminate\Support\Collection;

class DistanceService
{
    private const EARTH_RADIUS_KM = 6371;

    public function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $latFrom = deg2rad($lat1);
        $latTo = deg2rad($lat2);
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos($latFrom) * cos($latTo) * sin($lngDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_KM * $c;
    }

    public function getNearestLocations(int $campaignId, float $userLat, float $userLng, int $limit = 5): Collection
    {
        return CampaignLocation::query()
            ->where('campaign_id', $campaignId)
            ->get()
            ->map(function (CampaignLocation $location) use ($userLat, $userLng) {
                $distance = $this->haversineDistance(
                    $userLat,
                    $userLng,
                    (float) $location->latitude,
                    (float) $location->longitude
                );

                return [
                    'location' => $location,
                    'distance_km' => round($distance, 1),
                ];
            })
            ->sortBy('distance_km')
            ->take($limit)
            ->values();
    }
}
