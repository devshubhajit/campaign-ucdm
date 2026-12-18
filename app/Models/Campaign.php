<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = [
        'name',
        'description',
        'status',
        'start_date',
        'end_date',
        'default_message',
        'nearest_location_limit',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'nearest_location_limit' => 'integer',
        ];
    }

    public function locations(): HasMany
    {
        return $this->hasMany(CampaignLocation::class);
    }

    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public static function getActiveCampaign(): ?self
    {
        return static::active()->first();
    }

    public static function getActiveCampaigns(): \Illuminate\Support\Collection
    {
        return static::active()->orderBy('name')->get();
    }
}
