<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MotorcycleModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'motorcycle_brand_id', 'model_name', 'engine_capacity_cc',
        'model_year_from', 'model_year_to', 'description', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(MotorcycleBrand::class, 'motorcycle_brand_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'motorcycle_compatibilities',
            'motorcycle_model_id',
            'product_id'
        )->withPivot(['model_year_from', 'model_year_to', 'notes'])->withTimestamps();
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->brand->name} {$this->model_name}";
    }
}