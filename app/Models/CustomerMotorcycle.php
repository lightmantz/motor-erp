<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerMotorcycle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id', 'motorcycle_model_id', 'registration_number',
        'chassis_number', 'engine_number', 'colour', 'model_year',
        'current_odometer', 'notes',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(MotorcycleModel::class, 'motorcycle_model_id');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->registration_number
            ? "{$this->registration_number} ({$this->model?->display_name})"
            : "{$this->model?->display_name}";
    }
}