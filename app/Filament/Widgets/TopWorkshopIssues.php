<?php

namespace App\Filament\Widgets;

use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables;
use Filament\Tables\Table;

class TopWorkshopIssues extends BaseWidget
{
    protected static ?string $heading = 'Top Workshop Issues';
    protected int|string|array $columnSpan = 1;
    protected static ?int $sort = 5;

    public function table(Table $table): Table
    {
        // This will query Job Cards in Part 6. For now, it shows an empty state.
        return $table
            ->query(\App\Models\Product::query()->whereRaw('1 = 0')) // Empty query
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Issue / Task'),
                Tables\Columns\TextColumn::make('count')->label('Frequency'),
            ])
            ->emptyStateHeading('No workshop data yet')
            ->emptyStateDescription('Job cards will appear here once the Workshop module is active.')
            ->emptyStateIcon('heroicon-o-wrench-screwdriver');
    }
}