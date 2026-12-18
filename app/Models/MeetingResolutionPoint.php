<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingResolutionPoint extends Model
{
    protected $fillable = [
        'meeting_resolution_id',
        'point_text',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(MeetingResolution::class, 'meeting_resolution_id');
    }
}
