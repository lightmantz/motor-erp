<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockTransferResource\Pages;
use App\Models\StockTransfer;
use App\Services\InventoryService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockTransferResource extends Resource
{
    protected static ?string $model = StockTransfer::class;
    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';
    protected static ?string $navigationGroup = 'Products & Inventory';
    protected static ?string $navigationLabel = 'Stock Transfers';
    protected static ?int $navigationSort = 13;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Transfer')->schema([
                Forms\Components\TextInput::make('transfer_number')
                    ->required()->unique(ignoreRecord: true)
                    ->default(fn () => 'TRF-' . now()->format('YmdHis')),
                Forms\Components\Select::make('from_warehouse_id')
                    ->relationship('fromWarehouse', 'name')->required()->searchable()->preload()->label('From'),
                Forms\Components\Select::make('to_warehouse_id')
                    ->relationship('toWarehouse', 'name')->required()->searchable()->preload()->label('To')
                    ->different('from_warehouse_id'),
                Forms\Components\DatePicker::make('transfer_date')->required()->default(now()),
                Forms\Components\Textarea::make('notes')->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('transfer_number')->searchable(),
                Tables\Columns\TextColumn::make('fromWarehouse.name')->label('From'),
                Tables\Columns\TextColumn::make('toWarehouse.name')->label('To'),
                Tables\Columns\TextColumn::make('transfer_date')->date('d M Y'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'secondary' => 'draft',
                        'warning'   => 'in_transit',
                        'success'   => 'received',
                        'danger'    => 'cancelled',
                    ]),
                Tables\Columns\TextColumn::make('items_count')->counts('items'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->visible(fn (StockTransfer $r) => $r->status === 'draft'),
                Tables\Actions\Action::make('dispatch')
                    ->label('Dispatch')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (StockTransfer $r) => $r->status === 'draft')
                    ->action(function (StockTransfer $record) {
                        DB::transaction(function () use ($record) {
                            /** @var InventoryService $inv */
                            $inv = app(InventoryService::class);
                            $record->load('items.product');

                            foreach ($record->items as $item) {
                                $inv->recordMovement([
                                    'product_id'    => $item->product_id,
                                    'warehouse_id'  => $record->from_warehouse_id,
                                    'movement_type' => 'transfer_out',
                                    'quantity'      => (float) $item->quantity,
                                    'unit_cost'     => (float) ($item->unit_cost ?: $item->product->cost_price),
                                    'source_type'   => StockTransfer::class,
                                    'source_id'     => $record->id,
                                    'reference'     => $record->transfer_number,
                                    'movement_date' => $record->transfer_date,
                                ]);
                            }

                            $record->update(['status' => 'in_transit']);
                        });

                        Notification::make()->title('Transfer dispatched')->success()->send();
                    }),
                Tables\Actions\Action::make('receive')
                    ->label('Receive')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (StockTransfer $r) => $r->status === 'in_transit')
                    ->action(function (StockTransfer $record) {
                        DB::transaction(function () use ($record) {
                            /** @var InventoryService $inv */
                            $inv = app(InventoryService::class);
                            $record->load('items.product');

                            foreach ($record->items as $item) {
                                $inv->recordMovement([
                                    'product_id'    => $item->product_id,
                                    'warehouse_id'  => $record->to_warehouse_id,
                                    'movement_type' => 'transfer_in',
                                    'quantity'      => (float) $item->quantity,
                                    'unit_cost'     => (float) ($item->unit_cost ?: $item->product->cost_price),
                                    'source_type'   => StockTransfer::class,
                                    'source_id'     => $record->id,
                                    'reference'     => $record->transfer_number,
                                    'movement_date' => now(),
                                ]);
                                $item->update(['received_quantity' => $item->quantity]);
                            }

                            $record->update([
                                'status'       => 'received',
                                'received_by'  => Auth::id(),
                                'received_at'  => now(),
                            ]);
                        });

                        Notification::make()->title('Transfer received')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListStockTransfers::route('/'),
            'create' => Pages\CreateStockTransfer::route('/create'),
            'edit'   => Pages\EditStockTransfer::route('/{record}/edit'),
        ];
    }
}