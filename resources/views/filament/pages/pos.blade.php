<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- LEFT: Search + Cart --}}
        <div class="lg:col-span-2 space-y-4">
            {{-- Header selectors --}}
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="text-xs font-semibold">Warehouse</label>
                    <select wire:model="warehouseId" class="w-full rounded border-gray-300 text-sm">
                        @foreach(\App\Models\Warehouse::orderBy('name')->get() as $w)
                            <option value="{{ $w->id }}">{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold">Customer (optional)</label>
                    <select wire:model="customerId" class="w-full rounded border-gray-300 text-sm">
                        <option value="">— Walk-in —</option>
                        @foreach(\App\Models\Customer::orderBy('first_name')->limit(100)->get() as $c)
                            <option value="{{ $c->id }}">{{ $c->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold">Register</label>
                    <select wire:model="registerId" class="w-full rounded border-gray-300 text-sm">
                        <option value="">— None —</option>
                        @foreach(\App\Models\CashRegister::orderBy('name')->get() as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Search --}}
            <div class="relative">
                <input
                    wire:model.live.debounce.300ms="search"
                    type="text"
                    placeholder="Scan barcode or search product name / SKU / part number..."
                    class="w-full rounded-lg border-gray-300 text-lg p-3"
                    autofocus
                />
                @if(!empty($results))
                    <div class="absolute z-20 w-full bg-white border rounded-lg shadow-lg mt-1 max-h-64 overflow-y-auto">
                        @foreach($results as $r)
                            <button
                                type="button"
                                wire:click="addProduct({{ $r['id'] }})"
                                class="w-full text-left px-3 py-2 hover:bg-gray-100 flex justify-between"
                            >
                                <span>
                                    <span class="font-semibold">{{ $r['name'] }}</span>
                                    <span class="text-xs text-gray-500"> — {{ $r['sku'] }}</span>
                                </span>
                                <span class="font-mono">TZS {{ number_format($r['retail_price']) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Cart --}}
            <div class="bg-white rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr class="text-left">
                            <th class="p-2">Product</th>
                            <th class="p-2 w-24">Qty</th>
                            <th class="p-2 w-28">Unit</th>
                            <th class="p-2 w-24">Tax %</th>
                            <th class="p-2 w-32 text-right">Line</th>
                            <th class="p-2 w-12"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cart as $index => $line)
                            <tr class="border-t">
                                <td class="p-2">
                                    <div class="font-semibold">{{ $line['name'] }}</div>
                                    <div class="text-xs text-gray-500">{{ $line['sku'] }}</div>
                                </td>
                                <td class="p-2">
                                    <input
                                        type="number"
                                        value="{{ $line['quantity'] }}"
                                        wire:change="updateQty({{ $index }}, $event.target.value)"
                                        class="w-20 rounded border-gray-300 text-center"
                                        min="0"
                                        step="1"
                                    />
                                </td>
                                <td class="p-2 font-mono">{{ number_format($line['unit_price']) }}</td>
                                <td class="p-2 text-center">{{ $line['tax_rate'] }}</td>
                                <td class="p-2 font-mono text-right">
                                    {{ number_format(($line['unit_price'] * $line['quantity']) - $line['discount_amount'], 2) }}
                                </td>
                                <td class="p-2">
                                    <button type="button" wire:click="removeItem({{ $index }})" class="text-red-600">✕</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-gray-400">
                                    Cart is empty. Search above to add products.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- RIGHT: Totals & Payment --}}
        <div class="space-y-4">
            <div class="bg-white rounded-lg border p-4">
                <h3 class="font-semibold mb-2">Summary</h3>
                @php $t = $this->totals(); @endphp
                <div class="flex justify-between py-1">
                    <span>Subtotal</span>
                    <span class="font-mono">TZS {{ number_format($t['subtotal'], 2) }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span>Tax</span>
                    <span class="font-mono">TZS {{ number_format($t['tax'], 2) }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span>Discount</span>
                    <input
                        type="number"
                        wire:model.live="cartDiscount"
                        wire:change="recalculatePayment"
                        class="w-28 rounded border-gray-300 text-right text-sm"
                        step="0.01"
                        min="0"
                    />
                </div>
                <div class="border-t mt-2 pt-2 flex justify-between text-lg font-bold">
                    <span>Total</span>
                    <span class="font-mono">TZS {{ number_format($t['total'], 2) }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg border p-4 space-y-2">
                <h3 class="font-semibold mb-2">Payment</h3>
                <label class="text-xs">Method</label>
                <select wire:model="paymentMethod" class="w-full rounded border-gray-300 text-sm">
                    <option value="cash">Cash</option>
                    <option value="mobile_money">Mobile Money</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="card">Card</option>
                    <option value="credit">Credit (unpaid)</option>
                </select>

                <label class="text-xs">Amount paid</label>
                <input
                    type="number"
                    wire:model="paymentAmount"
                    class="w-full rounded border-gray-300 text-lg font-mono text-right"
                    step="0.01"
                />

                <label class="text-xs">Reference (optional)</label>
                <input
                    type="text"
                    wire:model="paymentReference"
                    class="w-full rounded border-gray-300 text-sm"
                />
            </div>

            <button
                wire:click="completeSale"
                class="w-full bg-primary-600 hover:bg-primary-700 text-white text-lg font-bold rounded-lg py-3"
            >
                Complete Sale
            </button>
        </div>
    </div>
</x-filament-panels::page>