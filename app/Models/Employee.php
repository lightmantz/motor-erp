<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id', 'employee_code', 'first_name', 'last_name', 'phone',
        'email', 'position', 'hire_date', 'base_salary',
        'is_mechanic', 'is_active',
    ];

    protected $casts = [
        'hire_date' => 'date',
        'is_mechanic' => 'boolean',
        'is_active' => 'boolean',
        'base_salary' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}