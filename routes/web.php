<?php

use Illuminate\Support\Facades\Route;
use App\Models\Sale;

// Redirect home to admin panel
Route::get('/', function () {
    return redirect('/admin');
});

// POS Receipt Route
Route::get('/sales/{sale}/receipt', function (Sale $sale) {
    $sale->load(['items', 'customer', 'cashier', 'branch']);
    return view('receipts.sale', compact('sale'));
})->middleware(['auth'])->name('sales.receipt');