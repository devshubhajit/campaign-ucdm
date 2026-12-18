<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignLocation extends Model
{
    protected $fillable = [
        'campaign_id',
        'block',
        'sl_no',
        'booth_name',
        'latitude',
        'longitude',
        'google_map_link',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public static function generateGoogleMapLink(float $latitude, float $longitude): string
    {
        return "https://www.google.com/maps?q={$latitude},{$longitude}";
    }

    protected static function booted(): void
    {
        static::saving(function (CampaignLocation $location) {
            if (empty($location->google_map_link) && $location->latitude && $location->longitude) {
                $location->google_map_link = static::generateGoogleMapLink(
                    (float) $location->latitude,
                    (float) $location->longitude
                );
            }
        });
    }
}
