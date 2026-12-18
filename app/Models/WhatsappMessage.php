<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessage extends Model
{
    protected $fillable = [
        'campaign_id',
        'phone_number',
        'sender_phone',
        'receiver_phone',
        'direction',
        'message_type',
        'incoming_message',
        'message_body',
        'user_latitude',
        'user_longitude',
        'bot_reply',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'user_latitude' => 'float',
            'user_longitude' => 'float',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
