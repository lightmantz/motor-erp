<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockLevelResource\Pages;
use App\Models\StockLevel;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockLevelResource extends Resource
{
    protected static ?string $model = StockLevel::class;
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Products & Inventory';
    protected static ?string $navigationLabel = 'Stock Overview';
    protected static ?int $navigationSort = 10;

    public static function canCreate(): bool
    {
        return false; // only via InventoryService
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product.sku')->label('SKU')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('product.name')->label('Product')->searchable()->limit(40),
                Tables\Columns\TextColumn::make('warehouse.name')->label('Warehouse')->sortable(),
                Tables\Columns\TextColumn::make('quantity_on_hand')
                    ->label('On Hand')->numeric(decimalPlaces: 2)->sortable()
                    ->color(fn ($record) => $record->isLowStock() ? 'danger' : null),
                Tables\Columns\TextColumn::make('quantity_reserved')->label('Reserved')->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('available_quantity')
                    ->label('Available')->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('average_cost')->money('TZS')->label('Avg Cost'),
                Tables\Columns\TextColumn::make('product.reorder_level')->label('Reorder Lvl'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('warehouse_id')
                    ->relationship('warehouse', 'name'),
                Tables\Filters\Filter::make('low_stock')
                    ->query(fn (Builder $query) => $query->whereHas('product', fn ($q) => $q->whereColumn('products.reorder_level', '>=', 'stock_levels.quantity_on_hand')))
                    ->label('Low stock only'),
            ])
            ->defaultSort('quantity_on_hand');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockLevels::route('/'),
        ];
    }
}