<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressReportValue extends Model
{
    protected $fillable = [
        'progress_report_entry_id',
        'department_parameter_id',
        'field_key',
        'value',
        'file_path',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ProgressReportEntry::class, 'progress_report_entry_id');
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(DepartmentParameter::class, 'department_parameter_id');
    }

    public function decodedValue(): mixed
    {
        if ($this->file_path) {
            return $this->file_path;
        }

        if ($this->value === null || $this->value === '') {
            return null;
        }

        $decoded = json_decode($this->value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return $this->value;
    }

    public function displayValue(): string
    {
        $value = $this->decodedValue();

        if ($value === null || $value === '') {
            return '—';
        }

        if (is_array($value)) {
            return implode(', ', $value);
        }

        return (string) $value;
    }
}
