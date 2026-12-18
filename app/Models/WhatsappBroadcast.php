<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappBroadcast extends Model
{
    protected $fillable = [
        'message',
        'total_count',
        'sent_count',
        'failed_count',
        'results',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'results' => 'array',
            'total_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
