<?php

namespace App\Filament\Widgets;

use App\Models\StockLevel;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStockWidget extends BaseWidget
{
    protected static ?string $heading = 'Stock Overview';
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                StockLevel::query()
                    ->with(['product', 'warehouse'])
                    ->whereHas('product', fn ($q) => $q->where('track_inventory', true)->where('is_active', true))
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('product.sku')->label('SKU')->searchable(),
                Tables\Columns\TextColumn::make('product.name')->label('Product')->limit(40),
                Tables\Columns\TextColumn::make('warehouse.name')->label('Warehouse'),
                Tables\Columns\TextColumn::make('quantity_on_hand')
                    ->label('On Hand')
                    ->numeric(decimalPlaces: 2)
                    ->color(fn ($record) => $record->isLowStock() ? 'danger' : 'success')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('product.reorder_level')->label('Reorder At'),
            ]);
    }
}