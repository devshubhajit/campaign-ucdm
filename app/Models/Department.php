<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(DepartmentParameter::class)->orderBy('sort_order')->orderBy('id');
    }
}
