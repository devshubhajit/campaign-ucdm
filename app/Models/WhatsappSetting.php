<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    protected $fillable = [
        'phone_number',
        'phone_number_id',
        'business_account_id',
        'app_id',
        'access_token',
        'verify_token',
        'webhook_url',
        'status',
    ];

    protected $hidden = [
        'access_token',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
        ];
    }

    public static function current(): ?self
    {
        return static::query()->latest()->first();
    }

    public function isConfigured(): bool
    {
        return filled($this->phone_number_id)
            && filled($this->access_token)
            && filled($this->verify_token);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public static function configured(): ?self
    {
        $setting = static::current();

        return $setting?->isConfigured() ? $setting : null;
    }

    public static function active(): ?self
    {
        $setting = static::configured();

        return $setting?->isActive() ? $setting : null;
    }

    public function getMaskedAccessTokenAttribute(): ?string
    {
        if (! $this->access_token) {
            return null;
        }

        return '********'.substr($this->access_token, -4);
    }
}
