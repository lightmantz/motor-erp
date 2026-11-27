<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;
    protected static ?string $navigationIcon = 'heroicon-o-user';
    protected static ?string $navigationGroup = 'Sales';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Customer')->schema([
                Forms\Components\TextInput::make('customer_code')
                    ->required()->unique(ignoreRecord: true)->maxLength(30),
                Forms\Components\Select::make('customer_type')
                    ->options(['individual' => 'Individual', 'company' => 'Company'])
                    ->required()->default('individual')
                    ->reactive(),
                Forms\Components\TextInput::make('first_name')
                    ->maxLength(100)
                    ->visible(fn (Forms\Get $get) => $get('customer_type') === 'individual'),
                Forms\Components\TextInput::make('last_name')
                    ->maxLength(100)
                    ->visible(fn (Forms\Get $get) => $get('customer_type') === 'individual'),
                Forms\Components\TextInput::make('company_name')
                    ->maxLength(150)
                    ->visible(fn (Forms\Get $get) => $get('customer_type') === 'company'),
                Forms\Components\TextInput::make('phone')->required()->tel()->maxLength(30),
                Forms\Components\TextInput::make('alternative_phone')->tel()->maxLength(30),
                Forms\Components\TextInput::make('email')->email()->maxLength(150),
                Forms\Components\TextInput::make('tax_identification_number')->maxLength(50)->label('TIN'),
                Forms\Components\Textarea::make('address')->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Credit')->schema([
                Forms\Components\TextInput::make('credit_limit')
                    ->numeric()->prefix('TZS')->default(0),
                Forms\Components\TextInput::make('credit_terms_days')
                    ->numeric()->default(0)->suffix('days'),
                Forms\Components\Toggle::make('is_active')->default(true),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer_code')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('first_name')->label('First Name')
                    ->getStateUsing(fn ($record) => $record->display_name)->searchable(),
                Tables\Columns\TextColumn::make('phone')->searchable(),
                Tables\Columns\TextColumn::make('email'),
                Tables\Columns\TextColumn::make('credit_limit')->money('TZS'),
                Tables\Columns\TextColumn::make('motorcycles_count')
                    ->counts('motorcycles')->label('Motorcycles'),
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
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}