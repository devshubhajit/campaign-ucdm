<?php

namespace App\Support;

use App\Models\WhatsappSetting;

class WhatsAppWebhookUrl
{
    public static function baseUrl(): string
    {
        $baseUrl = config('whatsapp.webhook_public_url') ?: config('app.url');

        return rtrim($baseUrl, '/').'/api/whatsapp/webhook';
    }

    public static function resolve(?string $verifyToken = null): string
    {
        $verifyToken = $verifyToken ?? WhatsappSetting::current()?->verify_token;
        $url = self::baseUrl();

        if (filled($verifyToken)) {
            $url .= '?tokenViaURL='.rawurlencode($verifyToken);
        }

        return $url;
    }

    public static function isLocal(?string $url = null): bool
    {
        $url = $url ?? self::resolve();

        return str_contains($url, '127.0.0.1')
            || str_contains($url, 'localhost')
            || str_contains($url, '::1');
    }
}
