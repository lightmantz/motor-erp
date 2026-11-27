<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockAdjustmentResource\Pages;
use App\Models\StockAdjustment;
use App\Services\InventoryService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockAdjustmentResource extends Resource
{
    protected static ?string $model = StockAdjustment::class;
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $navigationGroup = 'Products & Inventory';
    protected static ?string $navigationLabel = 'Stock Adjustments';
    protected static ?int $navigationSort = 12;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Adjustment')->schema([
                Forms\Components\TextInput::make('adjustment_number')
                    ->required()->unique(ignoreRecord: true)
                    ->default(fn () => 'ADJ-' . now()->format('YmdHis')),
                Forms\Components\Select::make('warehouse_id')
                    ->relationship('warehouse', 'name')->required()->searchable()->preload(),
                Forms\Components\Select::make('adjustment_type')
                    ->options(['in' => 'Stock In', 'out' => 'Stock Out'])->required(),
                Forms\Components\DatePicker::make('adjustment_date')
                    ->required()->default(now()),
                Forms\Components\Textarea::make('reason')->columnSpanFull(),
                Forms\Components\Hidden::make('status')->default('draft'),
                Forms\Components\Hidden::make('created_by')->default(fn () => Auth::id()),
            ])->columns(2),

            Forms\Components\Section::make('Items')->schema([
                Forms\Components\Repeater::make('items')
                    ->relationship()
                    ->schema([
                        Forms\Components\Select::make('product_id')
                            ->relationship('product', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->sku} — {$record->name}")
                            ->required()->searchable()->preload()->columnSpan(2),
                        Forms\Components\TextInput::make('quantity')->numeric()->required()->minValue(0.0001),
                        Forms\Components\TextInput::make('unit_cost')->numeric()->default(0),
                        Forms\Components\TextInput::make('notes')->columnSpanFull(),
                    ])
                    ->columns(4)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('adjustment_number')->searchable(),
                Tables\Columns\TextColumn::make('warehouse.name')->label('Warehouse'),
                Tables\Columns\BadgeColumn::make('adjustment_type')
                    ->colors(['success' => 'in', 'danger' => 'out']),
                Tables\Columns\TextColumn::make('adjustment_date')->date('d M Y'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors(['secondary' => 'draft', 'success' => 'posted', 'danger' => 'cancelled']),
                Tables\Columns\TextColumn::make('items_count')->counts('items'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (StockAdjustment $r) => $r->status === 'draft'),
                Tables\Actions\Action::make('post')
                    ->label('Post')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (StockAdjustment $r) => $r->status === 'draft')
                    ->action(function (StockAdjustment $record) {
                        DB::transaction(function () use ($record) {
                            /** @var InventoryService $inv */
                            $inv = app(InventoryService::class);
                            $record->load('items.product');

                            foreach ($record->items as $item) {
                                $inv->recordMovement([
                                    'product_id'    => $item->product_id,
                                    'warehouse_id'  => $record->warehouse_id,
                                    'movement_type' => $record->adjustment_type === 'in' ? 'adjustment_in' : 'adjustment_out',
                                    'quantity'      => (float) $item->quantity,
                                    'unit_cost'     => (float) ($item->unit_cost ?: $item->product->cost_price),
                                    'source_type'   => StockAdjustment::class,
                                    'source_id'     => $record->id,
                                    'reference'     => $record->adjustment_number,
                                    'notes'         => "Adjustment {$record->adjustment_number}",
                                    'movement_date' => $record->adjustment_date,
                                ]);
                            }

                            $record->update([
                                'status'    => 'posted',
                                'posted_by' => Auth::id(),
                                'posted_at' => now(),
                            ]);
                        });

                        Notification::make()->title('Adjustment posted')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (StockAdjustment $r) => $r->status === 'draft'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListStockAdjustments::route('/'),
            'create' => Pages\CreateStockAdjustment::route('/create'),
            'edit'   => Pages\EditStockAdjustment::route('/{record}/edit'),
        ];
    }
}