<?php

namespace App\Filament\Pages;

use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\SalesService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class POS extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationGroup = 'Sales';
    protected static ?string $navigationLabel = 'Point of Sale';
    protected static ?int $navigationSort = -1;
    protected static string $view = 'filament.pages.pos';

    public ?int $warehouseId = null;
    public ?int $customerId = null;
    public ?int $registerId = null;

    public string $search = '';
    public array $results = [];
    public array $cart = [];
    public float $cartDiscount = 0;

    public string $paymentMethod = 'cash';
    public float $paymentAmount = 0;
    public string $paymentReference = '';

    public function mount(): void
    {
        $this->warehouseId = Warehouse::where('code', 'MS')->value('id')
            ?? Warehouse::query()->value('id');
        $this->registerId = CashRegister::query()->value('id');
    }

    public function updatedSearch(): void
    {
        if (strlen($this->search) < 2) {
            $this->results = [];
            return;
        }
        $term = '%' . $this->search . '%';
        $this->results = Product::query()
            ->where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('sku', 'like', $term)
                  ->orWhere('barcode', 'like', $term)
                  ->orWhere('part_number', 'like', $term);
            })
            ->limit(20)
            ->get()
            ->toArray();
    }

    public function addProduct(int $productId): void
    {
        $product = Product::find($productId);
        if (!$product) return;

        $existingKey = collect($this->cart)->search(fn ($i) => $i['product_id'] === $productId);
        if ($existingKey !== false) {
            $this->cart[$existingKey]['quantity'] += 1;
        } else {
            $this->cart[] = [
                'product_id'      => $product->id,
                'name'            => $product->name,
                'sku'             => $product->sku,
                'unit_price'      => (float) $product->retail_price,
                'quantity'        => 1.0,
                'discount_amount' => 0.0,
                'tax_rate'        => $product->taxRate?->rate ? (float) $product->taxRate->rate : 0.0,
            ];
        }
        $this->search = '';
        $this->results = [];
        $this->recalculatePayment();
    }

    public function updateQty(int $index, $value): void
    {
        $qty = (float) $value;
        if ($qty <= 0) {
            unset($this->cart[$index]);
        } else {
            $this->cart[$index]['quantity'] = $qty;
        }
        $this->cart = array_values($this->cart);
        $this->recalculatePayment();
    }

    public function removeItem(int $index): void
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
        $this->recalculatePayment();
    }

    public function recalculatePayment(): void
    {
        $this->paymentAmount = $this->totals()['total'];
    }

    public function totals(): array
    {
        $subtotal = 0.0;
        $tax = 0.0;

        foreach ($this->cart as $line) {
            $base = ((float) $line['unit_price'] * (float) $line['quantity']) - (float) $line['discount_amount'];
            $lineTax = round($base * (float) $line['tax_rate'] / 100, 2);
            $subtotal += $base;
            $tax += $lineTax;
        }

        $total = max(0, $subtotal + $tax - $this->cartDiscount);

        return [
            'subtotal' => round($subtotal, 2),
            'tax'      => round($tax, 2),
            'total'    => round($total, 2),
        ];
    }

    public function completeSale(): void
    {
        if (empty($this->cart)) {
            Notification::make()->title('Cart is empty')->danger()->send();
            return;
        }
        if (!$this->warehouseId) {
            Notification::make()->title('Select a warehouse')->danger()->send();
            return;
        }

        try {
            $sale = app(SalesService::class)->completeSale([
                'branch_id'       => Auth::user()->branch_id ?? Branch::query()->value('id'),
                'warehouse_id'    => $this->warehouseId,
                'customer_id'     => $this->customerId,
                'register_id'     => $this->registerId,
                'discount_amount' => $this->cartDiscount,
                'items' => collect($this->cart)->map(fn ($l) => [
                    'product_id'      => $l['product_id'],
                    'quantity'        => (float) $l['quantity'],
                    'unit_price'      => (float) $l['unit_price'],
                    'discount_amount' => (float) $l['discount_amount'],
                ])->all(),
                'payment' => [
                    'method'    => $this->paymentMethod,
                    'amount'    => $this->paymentAmount,
                    'reference' => $this->paymentReference,
                ],
            ]);

            Notification::make()
                ->title('Sale completed: ' . $sale->sale_number)
                ->success()
                ->send();

            // Reset cart
            $this->cart = [];
            $this->cartDiscount = 0;
            $this->paymentAmount = 0;
            $this->paymentReference = '';

            // Redirect to receipt
            redirect()->route('sales.receipt', $sale);
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Sale failed')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }
}