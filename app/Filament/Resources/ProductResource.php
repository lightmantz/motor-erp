<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Products & Inventory';
    protected static ?int $navigationSort = 0;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Product Information')->schema([
                Forms\Components\TextInput::make('sku')
                    ->required()->unique(ignoreRecord: true)->maxLength(100),
                Forms\Components\TextInput::make('name')->required()->maxLength(255),
                Forms\Components\TextInput::make('barcode')->maxLength(100),
                Forms\Components\TextInput::make('part_number')->maxLength(100),
                Forms\Components\Select::make('category_id')
                    ->relationship('category', 'name')->required()->searchable()->preload(),
                Forms\Components\Select::make('brand_id')
                    ->relationship('brand', 'name')->searchable()->preload(),
                Forms\Components\Select::make('unit_id')
                    ->relationship('unit', 'name')->required()->searchable()->preload(),
                Forms\Components\Textarea::make('description')->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Pricing')->schema([
                Forms\Components\TextInput::make('cost_price')
                    ->numeric()->prefix('TZS')->default(0),
                Forms\Components\TextInput::make('retail_price')
                    ->numeric()->prefix('TZS')->default(0),
                Forms\Components\TextInput::make('wholesale_price')
                    ->numeric()->prefix('TZS'),
                Forms\Components\Select::make('tax_rate_id')
                    ->relationship('taxRate', 'name')->searchable()->preload(),
            ])->columns(2),

            Forms\Components\Section::make('Inventory')->schema([
                Forms\Components\TextInput::make('reorder_level')
                    ->numeric()->default(0),
                Forms\Components\TextInput::make('reorder_quantity')
                    ->numeric()->default(0),
                Forms\Components\Toggle::make('track_inventory')->default(true),
                Forms\Components\Toggle::make('is_active')->default(true),
            ])->columns(2),

            Forms\Components\Section::make('Motorcycle Compatibility')->schema([
                Forms\Components\Select::make('compatibilities')
                    ->relationship('compatibilities', 'model_name')
                    ->multiple()->searchable()->preload()
                    ->label('Compatible Motorcycle Models')
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sku')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->limit(40),
                Tables\Columns\TextColumn::make('category.name')->label('Category'),
                Tables\Columns\TextColumn::make('brand.name')->label('Brand'),
                Tables\Columns\TextColumn::make('retail_price')
                    ->money('TZS')->sortable(),
                Tables\Columns\TextColumn::make('reorder_level')->label('Reorder Lvl'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->relationship('category', 'name')->label('Category'),
                Tables\Filters\SelectFilter::make('brand_id')
                    ->relationship('brand', 'name')->label('Brand'),
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}