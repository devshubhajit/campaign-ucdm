<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\WhatsappSetting;
use App\Models\WhatsappUserSession;
use App\Support\WhatsAppPhoneNumber;
use Illuminate\Support\Collection;

class WhatsAppWebhookHandler
{
    private const RESTART_KEYWORDS = ['hi', 'hello', 'start', 'restart', 'reset'];

    public function __construct(
        private DistanceService $distanceService,
        private WhatsAppService $whatsAppService,
        private WhatsAppMessageLogger $messageLogger,
    ) {}

    public function handle(array $payload): void
    {
        $entry = $payload['entry'][0] ?? null;
        $changes = $entry['changes'][0] ?? null;
        $value = $changes['value'] ?? [];
        $messages = $value['messages'] ?? [];

        foreach ($messages as $message) {
            $this->processMessage($message, $value);
        }
    }

    private function processMessage(array $message, array $value): void
    {
        $userPhone = WhatsAppPhoneNumber::resolveUserPhone($message, $value);
        $businessPhone = WhatsAppPhoneNumber::resolveBusinessPhone($value);
        $messageId = $message['id'] ?? null;
        $type = $message['type'] ?? 'unknown';

        if ($userPhone === '') {
            \Illuminate\Support\Facades\Log::warning('WhatsApp webhook missing sender phone', [
                'message' => $message,
            ]);

            return;
        }

        if (! WhatsappSetting::active()) {
            $this->messageLogger->logIncoming(
                userPhone: $userPhone,
                messageType: $type,
                body: $this->extractMessageBody($message, $type),
                businessPhone: $businessPhone,
            );

            return;
        }

        if ($messageId) {
            try {
                $this->whatsAppService->markMessageAsRead($messageId);
            } catch (\Throwable) {
                // Optional - don't fail webhook on read receipt errors
            }
        }

        try {
            match ($type) {
                'text' => $this->handleTextMessage($userPhone, $businessPhone, $message),
                'location' => $this->handleLocationMessage($userPhone, $businessPhone, $message),
                default => $this->handleUnsupportedMessage($userPhone, $businessPhone, $message),
            };
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp message processing failed', [
                'phone' => $userPhone,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function handleTextMessage(string $userPhone, string $businessPhone, array $message): void
    {
        $text = trim($message['text']['body'] ?? '');
        $normalized = strtolower($text);

        $this->messageLogger->logIncoming($userPhone, 'text', $text, businessPhone: $businessPhone);

        $session = WhatsappUserSession::forPhone($userPhone);
        $session->touchExpiry();

        if ($this->isRestartKeyword($normalized)) {
            $session->reset();
            $this->reply($userPhone, $this->getWelcomeMessage(), 'text', businessPhone: $businessPhone);

            return;
        }

        if ($session->state === WhatsappUserSession::STATE_AWAITING_CAMPAIGN) {
            $this->handleCampaignSelection($userPhone, $businessPhone, $text, $session);

            return;
        }

        if (! $session->hasLocation()) {
            $this->reply($userPhone, config('whatsapp.share_location_prompt'), 'text', businessPhone: $businessPhone);

            return;
        }

        $this->reply($userPhone, config('whatsapp.share_location_prompt'), 'text', businessPhone: $businessPhone);
    }

    private function handleLocationMessage(string $userPhone, string $businessPhone, array $message): void
    {
        $latitude = (float) ($message['location']['latitude'] ?? 0);
        $longitude = (float) ($message['location']['longitude'] ?? 0);

        $this->messageLogger->logIncoming(
            userPhone: $userPhone,
            messageType: 'location',
            body: "Location: {$latitude}, {$longitude}",
            latitude: $latitude,
            longitude: $longitude,
            businessPhone: $businessPhone,
        );

        $session = WhatsappUserSession::forPhone($userPhone);
        $session->update([
            'user_latitude' => $latitude,
            'user_longitude' => $longitude,
            'expires_at' => now()->addHours(24),
        ]);

        $campaigns = Campaign::getActiveCampaigns();

        if ($campaigns->isEmpty()) {
            $this->reply($userPhone, config('whatsapp.no_active_campaign_message'), 'location', businessPhone: $businessPhone);

            return;
        }

        if ($campaigns->count() === 1 || ! config('whatsapp.allow_multiple_active_campaigns')) {
            $this->sendNearestLocations($userPhone, $businessPhone, $campaigns->first(), $latitude, $longitude, $session);

            return;
        }

        $session->update(['state' => WhatsappUserSession::STATE_AWAITING_CAMPAIGN]);
        $this->reply($userPhone, $this->formatCampaignSelectionPrompt($campaigns), 'location', businessPhone: $businessPhone);
    }

    private function handleCampaignSelection(string $userPhone, string $businessPhone, string $text, WhatsappUserSession $session): void
    {
        if (! $session->hasLocation()) {
            $session->update(['state' => WhatsappUserSession::STATE_AWAITING_LOCATION]);
            $this->reply($userPhone, config('whatsapp.share_location_prompt'), 'text', businessPhone: $businessPhone);

            return;
        }

        $campaigns = Campaign::getActiveCampaigns();

        if ($campaigns->isEmpty()) {
            $session->reset();
            $this->reply($userPhone, config('whatsapp.no_active_campaign_message'), 'text', businessPhone: $businessPhone);

            return;
        }

        $campaign = $this->resolveCampaignSelection($text, $campaigns);

        if (! $campaign) {
            $this->reply(
                $userPhone,
                config('whatsapp.invalid_campaign_selection')."\n\n".$this->formatCampaignSelectionPrompt($campaigns),
                'text',
                businessPhone: $businessPhone,
            );

            return;
        }

        $this->sendNearestLocations(
            $userPhone,
            $businessPhone,
            $campaign,
            $session->user_latitude,
            $session->user_longitude,
            $session
        );
    }

    private function handleUnsupportedMessage(string $userPhone, string $businessPhone, array $message): void
    {
        $type = $message['type'] ?? 'unsupported';
        $body = json_encode($message);

        $this->messageLogger->logIncoming($userPhone, $type, $body, businessPhone: $businessPhone);
        $this->reply($userPhone, config('whatsapp.unsupported_message'), $type, businessPhone: $businessPhone);
    }

    private function sendNearestLocations(
        string $userPhone,
        string $businessPhone,
        Campaign $campaign,
        float $latitude,
        float $longitude,
        WhatsappUserSession $session,
    ): void {
        $nearest = $this->distanceService->getNearestLocations(
            $campaign->id,
            $latitude,
            $longitude,
            $campaign->nearest_location_limit
        );

        if ($nearest->isEmpty()) {
            $this->reply($userPhone, config('whatsapp.no_locations_message'), 'location', $campaign->id, $latitude, $longitude, $businessPhone);

            $session->reset();

            return;
        }

        $reply = $this->formatNearestLocationsReply($campaign, $nearest);
        $this->reply($userPhone, $reply, 'location', $campaign->id, $latitude, $longitude, $businessPhone);

        $session->update([
            'state' => WhatsappUserSession::STATE_COMPLETED,
            'selected_campaign_id' => $campaign->id,
        ]);
    }

    private function reply(
        string $userPhone,
        string $message,
        string $messageType,
        ?int $campaignId = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $businessPhone = null,
    ): void {
        $log = $this->messageLogger->logOutgoing(
            userPhone: $userPhone,
            messageType: $messageType,
            body: $message,
            campaignId: $campaignId,
            latitude: $latitude,
            longitude: $longitude,
            businessPhone: $businessPhone,
        );

        try {
            $this->whatsAppService->sendTextMessage($userPhone, $message);
            $this->messageLogger->markSent($log);
        } catch (\Throwable $e) {
            $this->messageLogger->markFailed($log, $e->getMessage());

            throw $e;
        }
    }

    private function getWelcomeMessage(): string
    {
        $campaign = Campaign::getActiveCampaign();

        return $campaign?->default_message ?: config('whatsapp.welcome_message');
    }

    private function formatCampaignSelectionPrompt(Collection $campaigns): string
    {
        $lines = [config('whatsapp.select_campaign_prompt'), ''];

        foreach ($campaigns->values() as $index => $campaign) {
            $num = $index + 1;
            $description = $campaign->description ? " - {$campaign->description}" : '';
            $lines[] = "{$num}. {$campaign->name}{$description}";
        }

        $lines[] = '';
        $lines[] = config('whatsapp.campaign_selection_hint');

        return implode("\n", $lines);
    }

    private function formatNearestLocationsReply(Campaign $campaign, Collection $nearest): string
    {
        $lines = ["Nearest locations for *{$campaign->name}*:\n"];

        foreach ($nearest as $index => $item) {
            /** @var \App\Models\CampaignLocation $location */
            $location = $item['location'];
            $num = $index + 1;
            $block = $location->block ?: 'N/A';
            $distance = $item['distance_km'];
            $mapLink = $location->google_map_link;

            $lines[] = "{$num}. {$location->booth_name}";
            $lines[] = "Block: {$block}";
            $lines[] = "Distance: {$distance} km";
            $lines[] = "Map: {$mapLink}\n";
        }

        $lines[] = config('whatsapp.restart_hint');

        return implode("\n", $lines);
    }

    private function resolveCampaignSelection(string $text, Collection $campaigns): ?Campaign
    {
        $trimmed = trim($text);

        if (ctype_digit($trimmed)) {
            $index = (int) $trimmed - 1;
            $campaign = $campaigns->values()->get($index);

            return $campaign instanceof Campaign ? $campaign : null;
        }

        $needle = strtolower($trimmed);

        return $campaigns->first(function (Campaign $campaign) use ($needle) {
            $name = strtolower($campaign->name);

            return $name === $needle || str_contains($name, $needle) || str_contains($needle, $name);
        });
    }

    private function isRestartKeyword(string $text): bool
    {
        return in_array($text, self::RESTART_KEYWORDS, true);
    }

    private function extractMessageBody(array $message, string $type): string
    {
        return match ($type) {
            'text' => trim($message['text']['body'] ?? ''),
            'location' => sprintf(
                'Location: %s, %s',
                $message['location']['latitude'] ?? '',
                $message['location']['longitude'] ?? ''
            ),
            default => json_encode($message),
        };
    }
}
