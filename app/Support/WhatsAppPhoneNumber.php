<?php

namespace App\Support;

use App\Models\WhatsappSetting;

class WhatsAppPhoneNumber
{
    public static function normalize(?string $phone): string
    {
        if ($phone === null) {
            return '';
        }

        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    public static function resolveUserPhone(array $message, array $value = []): string
    {
        $from = self::normalize($message['from'] ?? '');

        if ($from !== '') {
            return $from;
        }

        foreach ($value['contacts'] ?? [] as $contact) {
            $waId = self::normalize($contact['wa_id'] ?? '');

            if ($waId !== '') {
                return $waId;
            }
        }

        return '';
    }

    public static function resolveBusinessPhone(array $value = []): string
    {
        $displayPhone = self::normalize($value['metadata']['display_phone_number'] ?? '');

        if ($displayPhone !== '') {
            return $displayPhone;
        }

        return self::normalize(WhatsappSetting::current()?->phone_number) ?: 'Business';
    }
}
