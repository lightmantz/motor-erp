<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerMotorcycleResource\Pages;
use App\Models\CustomerMotorcycle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CustomerMotorcycleResource extends Resource
{
    protected static ?string $model = CustomerMotorcycle::class;
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Sales';
    protected static ?string $navigationLabel = 'Customer Motorcycles';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\Select::make('customer_id')
                    ->relationship('customer', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name)
                    ->required()->searchable()->preload(),
                Forms\Components\Select::make('motorcycle_model_id')
                    ->relationship('model', 'model_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name)
                    ->searchable()->preload(),
                Forms\Components\TextInput::make('registration_number')->maxLength(50),
                Forms\Components\TextInput::make('chassis_number')->maxLength(100),
                Forms\Components\TextInput::make('engine_number')->maxLength(100),
                Forms\Components\TextInput::make('colour')->maxLength(50),
                Forms\Components\TextInput::make('model_year')->numeric()->minValue(1950)->maxValue(2100),
                Forms\Components\TextInput::make('current_odometer')->numeric()->suffix('km'),
                Forms\Components\Textarea::make('notes')->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.display_name')
                    ->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('registration_number')->searchable(),
                Tables\Columns\TextColumn::make('model.model_name')->label('Model'),
                Tables\Columns\TextColumn::make('colour'),
                Tables\Columns\TextColumn::make('current_odometer')->label('Odometer')->suffix(' km'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomerMotorcycles::route('/'),
            'create' => Pages\CreateCustomerMotorcycle::route('/create'),
            'edit' => Pages\EditCustomerMotorcycle::route('/{record}/edit'),
        ];
    }
}