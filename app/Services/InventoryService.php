<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    /**
     * Record a stock movement and update the stock level atomically.
     *
     * @param  array{
     *     product_id: int,
     *     warehouse_id: int,
     *     movement_type: string,
     *     quantity: float,          // always positive; direction determined by movement_type
     *     unit_cost?: float,
     *     reference?: string,
     *     source_type?: string,
     *     source_id?: int,
     *     notes?: string,
     *     movement_date?: \DateTimeInterface|string
     * } $data
     */
    public function recordMovement(array $data): StockMovement
    {
        $product   = Product::findOrFail($data['product_id']);
        $warehouse = Warehouse::findOrFail($data['warehouse_id']);

        if (! $product->track_inventory) {
            throw new InvalidArgumentException("Product {$product->id} does not track inventory.");
        }

        $direction = $this->directionFor($data['movement_type']);
        $qty       = round((float) $data['quantity'], 4);

        if ($qty <= 0) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }

        return DB::transaction(function () use ($data, $product, $warehouse, $direction, $qty) {
            // Lock the stock row to prevent race conditions
            $level = StockLevel::where('product_id', $product->id)
                ->where('warehouse_id', $warehouse->id)
                ->lockForUpdate()
                ->first();

            if (! $level) {
                $level = StockLevel::create([
                    'product_id'        => $product->id,
                    'warehouse_id'      => $warehouse->id,
                    'quantity_on_hand'  => 0,
                    'quantity_reserved' => 0,
                    'average_cost'      => $product->cost_price,
                ]);
            }

            $unitCost = $data['unit_cost'] ?? $level->average_cost ?? $product->cost_price;
            $qtyIn    = $direction === 'in'  ? $qty : 0;
            $qtyOut   = $direction === 'out' ? $qty : 0;

            // Prevent negative stock on outbound movements
            if ($qtyOut > 0) {
                $available = (float) $level->quantity_on_hand - (float) $level->quantity_reserved;
                if ($available < $qtyOut) {
                    throw new InvalidArgumentException(
                        "Insufficient stock for product #{$product->id} at warehouse #{$warehouse->id}. Available: {$available}, requested: {$qtyOut}."
                    );
                }
            }

            // Create the immutable ledger entry
            $movement = StockMovement::create([
                'reference'     => $data['reference'] ?? $this->generateReference($data['movement_type']),
                'product_id'    => $product->id,
                'warehouse_id'  => $warehouse->id,
                'movement_type' => $data['movement_type'],
                'quantity_in'   => $qtyIn,
                'quantity_out'  => $qtyOut,
                'unit_cost'     => $unitCost,
                'total_cost'    => round($unitCost * $qty, 4),
                'source_type'   => $data['source_type'] ?? null,
                'source_id'     => $data['source_id'] ?? null,
                'performed_by'  => Auth::id(),
                'movement_date' => $data['movement_date'] ?? now(),
                'notes'         => $data['notes'] ?? null,
            ]);

            // Update the stock level
            if ($direction === 'in') {
                $newQty = (float) $level->quantity_on_hand + $qty;
                // Weighted average cost for inbound
                $oldValue = (float) $level->quantity_on_hand * (float) $level->average_cost;
                $newValue = $oldValue + ($qty * (float) $unitCost);
                $level->average_cost       = $newQty > 0 ? $newValue / $newQty : $unitCost;
                $level->quantity_on_hand   = $newQty;
            } else {
                $level->quantity_on_hand = (float) $level->quantity_on_hand - $qty;
            }

            $level->save();

            return $movement;
        });
    }

    /**
     * Reserve stock (used by POS, workshop, sales).
     */
    public function reserve(
        int $productId,
        int $warehouseId,
        float $quantity,
        string $sourceType,
        int $sourceId,
        ?\DateTimeInterface $expiresAt = null
    ): StockLevel {
        return DB::transaction(function () use ($productId, $warehouseId, $quantity, $sourceType, $sourceId, $expiresAt) {
            $level = StockLevel::where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->firstOrFail();

            $available = (float) $level->quantity_on_hand - (float) $level->quantity_reserved;
            if ($available < $quantity) {
                throw new InvalidArgumentException("Insufficient available stock to reserve: available {$available}, requested {$quantity}.");
            }

            $level->quantity_reserved = (float) $level->quantity_reserved + $quantity;
            $level->save();

            \App\Models\StockReservation::create([
                'product_id'   => $productId,
                'warehouse_id' => $warehouseId,
                'source_type'  => $sourceType,
                'source_id'    => $sourceId,
                'quantity'     => $quantity,
                'status'       => 'active',
                'expires_at'   => $expiresAt,
                'created_by'   => Auth::id(),
            ]);

            return $level;
        });
    }

    /**
     * Release a reservation (e.g. job card cancelled).
     */
    public function releaseReservation(int $reservationId): void
    {
        DB::transaction(function () use ($reservationId) {
            $res = \App\Models\StockReservation::where('id', $reservationId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $level = StockLevel::where('product_id', $res->product_id)
                ->where('warehouse_id', $res->warehouse_id)
                ->lockForUpdate()
                ->firstOrFail();

            $level->quantity_reserved = max(0, (float) $level->quantity_reserved - (float) $res->quantity);
            $level->save();

            $res->status = 'released';
            $res->save();
        });
    }

    /**
     * Consume a reservation (e.g. job card parts issued to mechanic).
     * Deducts stock and marks reservation consumed.
     */
    public function consumeReservation(int $reservationId, string $movementType = 'workshop_issue'): StockMovement
    {
        return DB::transaction(function () use ($reservationId, $movementType) {
            $res = \App\Models\StockReservation::where('id', $reservationId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $level = StockLevel::where('product_id', $res->product_id)
                ->where('warehouse_id', $res->warehouse_id)
                ->lockForUpdate()
                ->firstOrFail();

            $level->quantity_reserved = max(0, (float) $level->quantity_reserved - (float) $res->quantity);
            $level->save();

            $res->status = 'consumed';
            $res->save();

            return $this->recordMovement([
                'product_id'    => $res->product_id,
                'warehouse_id'  => $res->warehouse_id,
                'movement_type' => $movementType,
                'quantity'      => (float) $res->quantity,
                'source_type'   => $res->source_type,
                'source_id'     => $res->source_id,
            ]);
        });
    }

    /**
     * Get current available quantity for a product in a warehouse.
     */
    public function available(int $productId, int $warehouseId): float
    {
        $level = StockLevel::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        return $level ? (float) $level->quantity_on_hand - (float) $level->quantity_reserved : 0;
    }

    private function directionFor(string $type): string
    {
        return match ($type) {
            'opening_stock', 'purchase_receipt', 'customer_return',
            'adjustment_in', 'transfer_in' => 'in',
            'sale', 'workshop_issue', 'supplier_return',
            'adjustment_out', 'transfer_out', 'damaged' => 'out',
            default => throw new InvalidArgumentException("Unknown movement type: {$type}"),
        };
    }

    private function generateReference(string $type): string
    {
        return strtoupper(substr($type, 0, 3)) . '-' . now()->format('YmdHis') . '-' . random_int(1000, 9999);
    }
}