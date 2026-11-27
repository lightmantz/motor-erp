<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'product_id', 'warehouse_id', 'movement_type',
        'quantity_in', 'quantity_out', 'unit_cost', 'total_cost',
        'source_type', 'source_id', 'performed_by', 'movement_date', 'notes',
    ];

    protected $casts = [
        'quantity_in' => 'decimal:4',
        'quantity_out' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:4',
        'movement_date' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    // Immutability guard
    protected static function booted(): void
    {
        static::updating(fn () => throw new \RuntimeException('Stock movements are immutable. Use a reversal movement.'));
        static::deleting(fn () => throw new \RuntimeException('Stock movements cannot be deleted. Use a reversal movement.'));
    }
}