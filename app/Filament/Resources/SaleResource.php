<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleResource\Pages;
use App\Models\Sale;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;
    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';
    protected static ?string $navigationGroup = 'Sales';
    protected static ?string $navigationLabel = 'Sales History';
    protected static ?int $navigationSort = 0;

    public static function canCreate(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sale_number')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('sale_date')->dateTime('d M Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('customer.display_name')->label('Customer')->default('Walk-in'),
                Tables\Columns\TextColumn::make('total_amount')->money('TZS')->sortable(),
                Tables\Columns\TextColumn::make('paid_amount')->money('TZS'),
                Tables\Columns\TextColumn::make('balance_amount')->money('TZS')
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                Tables\Columns\BadgeColumn::make('payment_status')
                    ->colors(['danger' => 'unpaid', 'warning' => 'partial', 'success' => 'paid']),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors(['gray' => 'draft', 'success' => 'completed', 'danger' => 'cancelled']),
                Tables\Columns\TextColumn::make('cashier.name')->label('Cashier'),
            ])
            ->filters([
                Tables\Filters\Filter::make('sale_date')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from'),
                        \Filament\Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(fn ($q, array $data) => $q
                        ->when($data['from'], fn ($q, $d) => $q->whereDate('sale_date', '>=', $d))
                        ->when($data['until'], fn ($q, $d) => $q->whereDate('sale_date', '<=', $d)))
                    ->label('Date range'),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->options(['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid']),
            ])
            ->actions([
                Tables\Actions\Action::make('receipt')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Sale $r) => route('sales.receipt', $r))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('void')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Sale $r) => $r->status === 'completed')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('reason')->required(),
                    ])
                    ->action(function (Sale $record, array $data) {
                        app(\App\Services\SalesService::class)->voidSale($record, $data['reason']);
                        \Filament\Notifications\Notification::make()
                            ->title('Sale voided')->success()->send();
                    }),
            ])
            ->defaultSort('sale_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSales::route('/'),
        ];
    }
}