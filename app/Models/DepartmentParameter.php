<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentParameter extends Model
{
    public const FIELD_TYPES = [
        'text' => 'Text',
        'textarea' => 'Textarea',
        'number' => 'Number',
        'email' => 'Email',
        'date' => 'Date',
        'tel' => 'Phone',
        'select' => 'Dropdown',
        'radio' => 'Radio',
        'checkbox' => 'Checkbox',
        'file' => 'File',
    ];

    public const OPTION_FIELD_TYPES = ['select', 'radio', 'checkbox'];

    protected $fillable = [
        'department_id',
        'label',
        'field_key',
        'field_type',
        'options',
        'placeholder',
        'help_text',
        'default_value',
        'is_required',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function needsOptions(): bool
    {
        return in_array($this->field_type, self::OPTION_FIELD_TYPES, true);
    }

    public function fieldTypeLabel(): string
    {
        return self::FIELD_TYPES[$this->field_type] ?? $this->field_type;
    }
}
