<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Services\SalesService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class GenerateFakeSales extends Command
{
    protected $signature = 'app:generate-fake-sales';
    protected $description = 'Generate mock sales for dashboard testing';

    
    public function handle()
    {
        Auth::loginUsingId(1);

        $branch = Branch::first();
        $warehouse = Warehouse::where('code', 'MS')->first() ?? Warehouse::first();
        $register = CashRegister::first();
        $products = Product::all();

        if (!$products->count() || !$warehouse) {
            $this->error('No products or warehouse found. Did you run the seeders?');
            return;
        }

        $this->info('Generating 20 fake sales...');

        for ($i = 0; $i < 20; $i++) {
            // Pick products that have at least 10 in stock so we don't hit oversell errors
            $selected = $products->filter(function($p) use ($warehouse) {
                $level = \App\Models\StockLevel::where('product_id', $p->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->first();
                return $level && $level->quantity_on_hand >= 10;
            })->random(rand(1, 2));

            if ($selected->isEmpty()) {
                $this->warn("Not enough stock left to generate sale {$i}. Stopping.");
                break;
            }

            $items = [];
            $total = 0;

            foreach ($selected as $p) {
                $qty = rand(1, 2);
                $items[] = [
                    'product_id' => $p->id,
                    'quantity' => $qty,
                    'unit_price' => $p->retail_price,
                ];
                $total += ($p->retail_price * $qty);
            }

            // Add a tiny bit of tax logic just like the POS does
            $tax = $total * 0.18; 
            $grandTotal = $total + $tax;

            app(SalesService::class)->completeSale([
                'branch_id' => $branch->id,
                'warehouse_id' => $warehouse->id,
                'register_id' => $register?->id,
                'items' => $items,
                'payment' => [
                    'method' => 'cash',
                    'amount' => $grandTotal,
                ],
            ]);
        }

        $this->info('✅ 20 sales generated successfully! Check your dashboard.');
    }