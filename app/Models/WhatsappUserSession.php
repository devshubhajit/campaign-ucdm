<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappUserSession extends Model
{
    public const STATE_AWAITING_LOCATION = 'awaiting_location';

    public const STATE_AWAITING_CAMPAIGN = 'awaiting_campaign';

    public const STATE_COMPLETED = 'completed';

    protected $fillable = [
        'phone_number',
        'state',
        'selected_campaign_id',
        'user_latitude',
        'user_longitude',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'user_latitude' => 'float',
            'user_longitude' => 'float',
            'expires_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'selected_campaign_id');
    }

    public static function forPhone(string $phone): self
    {
        $session = static::query()->firstOrCreate(
            ['phone_number' => $phone],
            [
                'state' => self::STATE_AWAITING_LOCATION,
                'expires_at' => now()->addHours(24),
            ]
        );

        if ($session->expires_at && $session->expires_at->isPast()) {
            $session->reset();
        }

        return $session;
    }

    public function reset(): self
    {
        $this->update([
            'state' => self::STATE_AWAITING_LOCATION,
            'selected_campaign_id' => null,
            'user_latitude' => null,
            'user_longitude' => null,
            'expires_at' => now()->addHours(24),
        ]);

        return $this->refresh();
    }

    public function touchExpiry(): void
    {
        $this->update(['expires_at' => now()->addHours(24)]);
    }

    public function hasLocation(): bool
    {
        return $this->user_latitude !== null && $this->user_longitude !== null;
    }
}
