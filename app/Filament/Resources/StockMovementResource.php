<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Models\StockMovement;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;
    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';
    protected static ?string $navigationGroup = 'Products & Inventory';
    protected static ?string $navigationLabel = 'Stock Movements';
    protected static ?int $navigationSort = 11;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('movement_date')->dateTime('d M Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('reference')->searchable(),
                Tables\Columns\TextColumn::make('product.sku')->label('SKU')->searchable(),
                Tables\Columns\TextColumn::make('product.name')->label('Product')->limit(30),
                Tables\Columns\TextColumn::make('warehouse.name')->label('Warehouse'),
                Tables\Columns\BadgeColumn::make('movement_type'),
                Tables\Columns\TextColumn::make('quantity_in')->numeric(decimalPlaces: 2)
                    ->color('success'),
                Tables\Columns\TextColumn::make('quantity_out')->numeric(decimalPlaces: 2)
                    ->color('danger'),
                Tables\Columns\TextColumn::make('unit_cost')->money('TZS'),
                Tables\Columns\TextColumn::make('performedBy.name')->label('By'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('warehouse_id')
                    ->relationship('warehouse', 'name'),
                Tables\Filters\SelectFilter::make('movement_type')
                    ->options([
                        'opening_stock'   => 'Opening Stock',
                        'purchase_receipt'=> 'Purchase Receipt',
                        'sale'            => 'Sale',
                        'workshop_issue'  => 'Workshop Issue',
                        'customer_return' => 'Customer Return',
                        'supplier_return' => 'Supplier Return',
                        'adjustment_in'   => 'Adjustment In',
                        'adjustment_out'  => 'Adjustment Out',
                        'transfer_in'     => 'Transfer In',
                        'transfer_out'    => 'Transfer Out',
                        'damaged'         => 'Damaged',
                    ]),
            ])
            ->defaultSort('movement_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockMovements::route('/'),
        ];
    }
}