<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MotorcycleModelResource\Pages;
use App\Models\MotorcycleModel;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MotorcycleModelResource extends Resource
{
    protected static ?string $model = MotorcycleModel::class;
    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $navigationGroup = 'Products & Inventory';
    protected static ?string $navigationLabel = 'Motorcycle Models';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('motorcycle_brand_id')
                ->relationship('brand', 'name')->required()->searchable()->preload(),
            Forms\Components\TextInput::make('model_name')->required()->maxLength(100),
            Forms\Components\TextInput::make('engine_capacity_cc')->numeric()->suffix('cc'),
            Forms\Components\TextInput::make('model_year_from')->numeric()->minValue(1950)->maxValue(2100),
            Forms\Components\TextInput::make('model_year_to')->numeric()->minValue(1950)->maxValue(2100),
            Forms\Components\Textarea::make('description')->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('brand.name')->label('Brand')->sortable(),
                Tables\Columns\TextColumn::make('model_name')->label('Model')->searchable(),
                Tables\Columns\TextColumn::make('engine_capacity_cc')->suffix(' cc')->sortable(),
                Tables\Columns\TextColumn::make('model_year_from')->label('From Year'),
                Tables\Columns\TextColumn::make('model_year_to')->label('To Year'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('motorcycle_brand_id')
                    ->relationship('brand', 'name')->label('Brand'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMotorcycleModels::route('/'),
            'create' => Pages\CreateMotorcycleModel::route('/create'),
            'edit' => Pages\EditMotorcycleModel::route('/{record}/edit'),
        ];
    }
}