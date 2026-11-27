<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class StockSeeder extends Seeder
{
    public function run(): void
    {
        $warehouse = Warehouse::where('code', 'MS')->first();
        $unit      = Unit::first();
        if (!$warehouse || !$unit) {
            $this->command->warn('Skipping StockSeeder: need a Main Store warehouse and a unit.');
            return;
        }

        /** @var InventoryService $inv */
        $inv = app(InventoryService::class);

        // Create a handful of sample products if none exist
        $samples = [
            ['SKU-ENG-001', 'Piston Kit 100cc',   'Engine Parts', 'Bajaj', 25000, 45000, 10],
            ['SKU-ENG-002', 'Piston Kit 125cc',   'Engine Parts', 'Bajaj', 28000, 50000, 10],
            ['SKU-BRK-001', 'Brake Pad Front',    'Brake System', 'Honda', 6000, 12000, 20],
            ['SKU-BRK-002', 'Brake Shoe Rear',    'Brake System', 'TVS',   5000, 10000, 20],
            ['SKU-OIL-001', 'Engine Oil 20W-50',  'Fluids & Lubricants', 'Castrol', 8000, 15000, 30],
            ['SKU-SPK-001', 'Spark Plug NGK',     'Electrical',   'NGK',   2000, 5000, 50],
            ['SKU-CHN-001', 'Chain & Sprocket Kit','Transmission','TVS',   30000, 60000, 15],
        ];

        foreach ($samples as [$sku, $name, $catName, $brandName, $cost, $price, $qty]) {
            $category = \App\Models\Category::where('name', $catName)->first();
            $brand    = \App\Models\Brand::where('name', $brandName)->first();

            $product = Product::firstOrCreate(
                ['sku' => $sku],
                [
                    'name'         => $name,
                    'category_id'  => $category?->id ?? \App\Models\Category::first()->id,
                    'brand_id'     => $brand?->id,
                    'unit_id'      => $unit->id,
                    'cost_price'   => $cost,
                    'retail_price' => $price,
                    'reorder_level'=> $qty / 2,
                    'reorder_quantity' => $qty,
                    'track_inventory' => true,
                    'is_active'    => true,
                ]
            );

            if ($product->wasRecentlyCreated) {
                $inv->recordMovement([
                    'product_id'    => $product->id,
                    'warehouse_id'  => $warehouse->id,
                    'movement_type' => 'opening_stock',
                    'quantity'      => $qty,
                    'unit_cost'     => $cost,
                    'reference'     => 'OPEN-' . $sku,
                    'notes'         => 'Opening stock (seeder)',
                    'movement_date' => now(),
                ]);
            }
        }
    }
}