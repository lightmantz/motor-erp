<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_code', 'customer_type', 'first_name', 'last_name',
        'company_name', 'phone', 'alternative_phone', 'email', 'address',
        'tax_identification_number', 'credit_limit', 'credit_terms_days', 'is_active',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function motorcycles(): HasMany
    {
        return $this->hasMany(CustomerMotorcycle::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->customer_type === 'company'
            ? $this->company_name
            : trim("{$this->first_name} {$this->last_name}");
    }
}