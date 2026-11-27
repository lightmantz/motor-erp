<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?string $navigationGroup = 'Procurement';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Supplier')->schema([
                Forms\Components\TextInput::make('supplier_code')
                    ->required()->unique(ignoreRecord: true)->maxLength(30),
                Forms\Components\TextInput::make('name')->required()->maxLength(150),
                Forms\Components\TextInput::make('contact_person')->maxLength(150),
                Forms\Components\TextInput::make('phone')->tel()->maxLength(30),
                Forms\Components\TextInput::make('email')->email()->maxLength(150),
                Forms\Components\TextInput::make('tax_identification_number')->maxLength(50)->label('TIN'),
                Forms\Components\Textarea::make('address')->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Financial')->schema([
                Forms\Components\TextInput::make('payment_terms_days')
                    ->numeric()->default(0)->suffix('days'),
                Forms\Components\TextInput::make('opening_balance')
                    ->numeric()->prefix('TZS')->default(0),
                Forms\Components\Toggle::make('is_active')->default(true),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('supplier_code')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone'),
                Tables\Columns\TextColumn::make('payment_terms_days')->suffix(' days'),
                Tables\Columns\TextColumn::make('opening_balance')->money('TZS'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'edit' => Pages\EditSupplier::route('/{record}/edit'),
        ];
    }
}