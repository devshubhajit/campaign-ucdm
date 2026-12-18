<?php

namespace App\Services;

use App\Models\WhatsappSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function sendTextMessage(string $to, string $message): array
    {
        $setting = $this->requireActiveSettings();
        $apiVersion = config('whatsapp.api_version', 'v20.0');
        $url = "https://graph.facebook.com/{$apiVersion}/{$setting->phone_number_id}/messages";

        $response = Http::withToken($setting->access_token)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'preview_url' => true,
                    'body' => $message,
                ],
            ]);

        if ($response->failed()) {
            Log::error('WhatsApp send message failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException('Failed to send WhatsApp message: '.$response->body());
        }

        return $response->json();
    }

    public function markMessageAsRead(string $messageId): array
    {
        $setting = $this->requireActiveSettings();
        $apiVersion = config('whatsapp.api_version', 'v20.0');
        $url = "https://graph.facebook.com/{$apiVersion}/{$setting->phone_number_id}/messages";

        $response = Http::withToken($setting->access_token)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'status' => 'read',
                'message_id' => $messageId,
            ]);

        if ($response->failed()) {
            Log::warning('WhatsApp mark as read failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException('Failed to mark message as read.');
        }

        return $response->json();
    }

    public function isReady(): bool
    {
        return WhatsappSetting::active() !== null;
    }

    private function requireActiveSettings(): WhatsappSetting
    {
        $setting = WhatsappSetting::active();

        if (! $setting) {
            throw new \RuntimeException('WhatsApp is not configured or inactive. Save active credentials in WhatsApp Settings.');
        }

        return $setting;
    }
}
