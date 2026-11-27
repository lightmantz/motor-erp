<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id', 'brand_id', 'sku', 'barcode', 'part_number', 'name',
        'description', 'unit_id', 'cost_price', 'retail_price', 'wholesale_price',
        'reorder_level', 'reorder_quantity', 'tax_rate_id',
        'track_inventory', 'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'reorder_level' => 'decimal:4',
        'reorder_quantity' => 'decimal:4',
        'track_inventory' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function compatibilities(): BelongsToMany
    {
        return $this->belongsToMany(
            MotorcycleModel::class,
            'motorcycle_compatibilities',
            'product_id',
            'motorcycle_model_id'
        )->withPivot(['model_year_from', 'model_year_to', 'notes'])->withTimestamps();
    }
}