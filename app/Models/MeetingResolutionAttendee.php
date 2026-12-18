<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingResolutionAttendee extends Model
{
    public const STATUS_PRESENT = 'present';

    public const STATUS_ABSENT = 'absent';

    protected $fillable = [
        'meeting_resolution_id',
        'user_id',
        'name',
        'designation',
        'attendance_status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attendanceOptions(): array
    {
        return [
            self::STATUS_PRESENT => 'Present',
            self::STATUS_ABSENT => 'Absent',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(MeetingResolution::class, 'meeting_resolution_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendanceLabel(): string
    {
        return self::attendanceOptions()[$this->attendance_status] ?? ucfirst((string) $this->attendance_status);
    }

    public function isPresent(): bool
    {
        return $this->attendance_status === self::STATUS_PRESENT;
    }
}
