<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MeetingResolution extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINALIZED = 'finalized';

    protected $fillable = [
        'title',
        'meeting_date',
        'meeting_time',
        'venue',
        'department_id',
        'chairperson',
        'notes',
        'generated_resolution',
        'generated_at',
        'pdf_path',
        'pdf_original_name',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'generated_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_FINALIZED => 'Finalized',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusOptions()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function points(): HasMany
    {
        return $this->hasMany(MeetingResolutionPoint::class)->orderBy('sort_order')->orderBy('id');
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(MeetingResolutionAttendee::class)->orderBy('sort_order')->orderBy('id');
    }

    public function presentAttendees(): HasMany
    {
        return $this->attendees()->where('attendance_status', MeetingResolutionAttendee::STATUS_PRESENT);
    }

    public function absentAttendees(): HasMany
    {
        return $this->attendees()->where('attendance_status', MeetingResolutionAttendee::STATUS_ABSENT);
    }

    public function hasUploadedPdf(): bool
    {
        return filled($this->pdf_path);
    }

    public function hasGeneratedResolution(): bool
    {
        return filled($this->generated_resolution);
    }
}
