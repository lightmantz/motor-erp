<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SalesService
{
    public function __construct(
        private InventoryService $inventory,
        private PaymentService $payments,
    ) {}

    public function completeSale(array $data): Sale
    {
        if (empty($data['items'])) {
            throw new InvalidArgumentException('A sale must contain at least one item.');
        }

        return DB::transaction(function () use ($data) {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);
            $saleDate  = now();

            // 1) Build sale skeleton
            $sale = Sale::create([
                'sale_number'    => $this->generateSaleNumber(),
                'branch_id'      => $data['branch_id'],
                'warehouse_id'   => $data['warehouse_id'],
                'customer_id'    => $data['customer_id'] ?? null,
                'cashier_id'     => Auth::id(),
                'register_id'    => $data['register_id'] ?? null,
                'sale_date'      => $saleDate,
                'status'         => 'draft',
                'payment_status' => 'unpaid',
                'notes'          => $data['notes'] ?? null,
            ]);

            $subtotal = 0.0;
            $taxTotal = 0.0;

            // 2) Create each item; reserve & deduct stock
            foreach ($data['items'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                $qty     = (float) $row['quantity'];
                if ($qty <= 0) {
                    throw new InvalidArgumentException("Invalid quantity for product #{$product->id}.");
                }

                $unitPrice = (float) ($row['unit_price'] ?? $product->retail_price);
                $lineDiscount = (float) ($row['discount_amount'] ?? 0);

                $taxRate = $product->taxRate ? (float) $product->taxRate->rate : 0.0;
                $lineBase = ($unitPrice * $qty) - $lineDiscount;
                $taxAmount = round($lineBase * $taxRate / 100, 2);
                $lineTotal = round($lineBase + $taxAmount, 2);

                // Snapshot + deduct stock
                SaleItem::create([
                    'sale_id'         => $sale->id,
                    'product_id'      => $product->id,
                    'product_name'    => $product->name,
                    'product_sku'     => $product->sku,
                    'quantity'        => $qty,
                    'unit_price'      => $unitPrice,
                    'unit_cost'       => $product->cost_price,
                    'discount_amount' => $lineDiscount,
                    'tax_rate'        => $taxRate,
                    'tax_amount'      => $taxAmount,
                    'line_total'      => $lineTotal,
                ]);

                $this->inventory->recordMovement([
                    'product_id'    => $product->id,
                    'warehouse_id'  => $warehouse->id,
                    'movement_type' => 'sale',
                    'quantity'      => $qty,
                    'unit_cost'     => $product->cost_price,
                    'source_type'   => Sale::class,
                    'source_id'     => $sale->id,
                    'reference'     => $sale->sale_number,
                    'movement_date' => $saleDate,
                ]);

                $subtotal += $lineBase;
                $taxTotal += $taxAmount;
            }

            // 3) Discount + totals
            $saleDiscount = (float) ($data['discount_amount'] ?? 0);
            $grandTotal   = max(0, $subtotal + $taxTotal - $saleDiscount);

            $sale->update([
                'subtotal'        => round($subtotal, 2),
                'discount_amount' => round($saleDiscount, 2),
                'tax_amount'      => round($taxTotal, 2),
                'total_amount'    => round($grandTotal, 2),
                'balance_amount'  => round($grandTotal, 2),
            ]);

            // 4) Payment
            $paid = 0.0;
            if (!empty($data['payment']) && (float) $data['payment']['amount'] > 0) {
                $amount = (float) $data['payment']['amount'];
                $payment = $this->payments->record(
                    [
                        'branch_id'      => $sale->branch_id,
                        'customer_id'    => $sale->customer_id,
                        'payment_method' => $data['payment']['method'],
                        'reference'      => $data['payment']['reference'] ?? null,
                        'amount'         => $amount,
                        'payment_date'   => $saleDate->toDateString(),
                    ],
                    [
                        ['type' => Sale::class, 'id' => $sale->id, 'amount' => $amount],
                    ]
                );
                $paid = $amount;
            }

            // 5) Finalize statuses
            $balance = round($grandTotal - $paid, 2);
            $sale->update([
                'paid_amount'    => round($paid, 2),
                'balance_amount' => max(0, $balance),
                'status'         => 'completed',
                'payment_status' => $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            ]);

            return $sale->fresh(['items', 'customer', 'cashier']);
        });
    }

    public function voidSale(Sale $sale, string $reason = ''): Sale
    {
        if ($sale->status !== 'completed') {
            throw new InvalidArgumentException('Only completed sales can be voided.');
        }

        return DB::transaction(function () use ($sale, $reason) {
            $sale->load('items');

            foreach ($sale->items as $item) {
                $this->inventory->recordMovement([
                    'product_id'    => $item->product_id,
                    'warehouse_id'  => $sale->warehouse_id,
                    'movement_type' => 'customer_return',
                    'quantity'      => (float) $item->quantity,
                    'unit_cost'     => $item->unit_cost,
                    'source_type'   => Sale::class,
                    'source_id'     => $sale->id,
                    'reference'     => $sale->sale_number . '-VOID',
                    'movement_date' => now(),
                    'notes'         => 'Void: ' . $reason,
                ]);
            }

            $sale->update([
                'status' => 'cancelled',
                'notes'  => trim($sale->notes . "\nVOID: " . $reason),
            ]);

            return $sale->fresh();
        });
    }

    private function generateSaleNumber(): string
    {
        return 'SALE-' . now()->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}