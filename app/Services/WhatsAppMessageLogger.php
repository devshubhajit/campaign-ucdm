<?php

namespace App\Services;

use App\Models\WhatsappMessage;
use App\Support\WhatsAppPhoneNumber;

class WhatsAppMessageLogger
{
    public function logIncoming(
        string $userPhone,
        string $messageType,
        string $body,
        ?int $campaignId = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $businessPhone = null,
    ): WhatsappMessage {
        $userPhone = WhatsAppPhoneNumber::normalize($userPhone);
        $businessPhone = WhatsAppPhoneNumber::normalize($businessPhone) ?: WhatsAppPhoneNumber::resolveBusinessPhone();

        return WhatsappMessage::create([
            'campaign_id' => $campaignId,
            'phone_number' => $userPhone,
            'sender_phone' => $userPhone,
            'receiver_phone' => $businessPhone,
            'direction' => 'incoming',
            'message_type' => $messageType,
            'incoming_message' => $body,
            'message_body' => $body,
            'user_latitude' => $latitude,
            'user_longitude' => $longitude,
            'status' => 'received',
        ]);
    }

    public function logOutgoing(
        string $userPhone,
        string $messageType,
        string $body,
        ?int $campaignId = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $businessPhone = null,
    ): WhatsappMessage {
        $userPhone = WhatsAppPhoneNumber::normalize($userPhone);
        $businessPhone = WhatsAppPhoneNumber::normalize($businessPhone) ?: WhatsAppPhoneNumber::resolveBusinessPhone();

        return WhatsappMessage::create([
            'campaign_id' => $campaignId,
            'phone_number' => $userPhone,
            'sender_phone' => $businessPhone,
            'receiver_phone' => $userPhone,
            'direction' => 'outgoing',
            'message_type' => $messageType,
            'bot_reply' => $body,
            'message_body' => $body,
            'user_latitude' => $latitude,
            'user_longitude' => $longitude,
            'status' => 'processing',
        ]);
    }

    public function markSent(WhatsappMessage $log): void
    {
        $log->update(['status' => 'sent']);
    }

    public function markFailed(WhatsappMessage $log, string $error): void
    {
        $log->update([
            'status' => 'failed',
            'error_message' => $error,
        ]);
    }
}
