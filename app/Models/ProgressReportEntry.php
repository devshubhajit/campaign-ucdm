<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProgressReportEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'department_id',
        'user_id',
        'entry_date',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function values(): HasMany
    {
        return $this->hasMany(ProgressReportValue::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ProgressReportActivity::class)->latest();
    }

    /**
     * @return array<string, mixed>
     */
    public function valuesByFieldKey(): array
    {
        return $this->values
            ->mapWithKeys(function (ProgressReportValue $value) {
                $decoded = $value->decodedValue();

                return [$value->field_key => $decoded];
            })
            ->all();
    }
}
