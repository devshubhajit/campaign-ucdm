<?php

namespace App\Models;

use App\Support\DateFormat;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PendingTask extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_COMPLETED = 'completed';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'title',
        'description',
        'department_id',
        'assigned_to',
        'due_date',
        'priority',
        'status',
        'completed_at',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_COMPLETED => 'Completed',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function priorityOptions(): array
    {
        return [
            self::PRIORITY_LOW => 'Low',
            self::PRIORITY_MEDIUM => 'Medium',
            self::PRIORITY_HIGH => 'High',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusOptions()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function priorityLabel(): string
    {
        return self::priorityOptions()[$this->priority] ?? ucfirst((string) $this->priority);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isOverdue(): bool
    {
        if (! $this->isPending() || ! $this->due_date) {
            return false;
        }

        return $this->due_date->copy()->startOfDay()->lt(now(DateFormat::TIMEZONE)->startOfDay());
    }

    public function isDueToday(): bool
    {
        if (! $this->isPending() || ! $this->due_date) {
            return false;
        }

        return $this->due_date->isSameDay(now(DateFormat::TIMEZONE));
    }

    /**
     * Days the task has been pending (from created_at until now or completed_at).
     */
    public function daysPending(): int
    {
        $start = $this->created_at
            ? $this->created_at->copy()->timezone(DateFormat::TIMEZONE)->startOfDay()
            : now(DateFormat::TIMEZONE)->startOfDay();

        $end = $this->isCompleted() && $this->completed_at
            ? $this->completed_at->copy()->timezone(DateFormat::TIMEZONE)->startOfDay()
            : now(DateFormat::TIMEZONE)->startOfDay();

        return max(0, (int) $start->diffInDays($end));
    }

    /**
     * Days overdue past due date (0 if not overdue).
     */
    public function daysOverdue(): int
    {
        if (! $this->isOverdue() || ! $this->due_date) {
            return 0;
        }

        return max(0, (int) $this->due_date->copy()->startOfDay()
            ->diffInDays(now(DateFormat::TIMEZONE)->startOfDay()));
    }

    public function daysPendingLabel(): string
    {
        $days = $this->daysPending();

        if ($this->isCompleted()) {
            return $days === 0
                ? 'Completed same day'
                : 'Pending '.$days.' '.str()->plural('day', $days).' before completion';
        }

        if ($days === 0) {
            return 'Created today';
        }

        return $days.' '.str()->plural('day', $days).' pending';
    }

    public function dueLabel(): string
    {
        if (! $this->due_date) {
            return 'No due date';
        }

        if ($this->isDueToday()) {
            return 'Due today';
        }

        if ($this->isOverdue()) {
            $days = $this->daysOverdue();

            return 'Overdue by '.$days.' '.str()->plural('day', $days);
        }

        return 'Due '.DateFormat::date($this->due_date);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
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

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canViewAllPendingTasks()) {
            return $query;
        }

        return $query->where('assigned_to', $user->id);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function markCompleted(?User $by = null): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'completed_at' => now(),
            'updated_by' => $by?->id ?? $this->updated_by,
        ]);
    }

    public function markPending(?User $by = null): void
    {
        $this->update([
            'status' => self::STATUS_PENDING,
            'completed_at' => null,
            'updated_by' => $by?->id ?? $this->updated_by,
        ]);
    }
}
