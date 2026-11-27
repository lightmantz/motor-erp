<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\Sale;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class DashboardStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $todaySales = Sale::whereDate('sale_date', Carbon::today())->sum('total_amount');
        $totalSales = Sale::sum('total_amount');
        $totalProducts = Product::where('is_active', true)->count();

        // Placeholder for Job Cards (will be wired up in Part 6)
        $jobCardsToday = 0; 

        return [
            Stat::make('Today Sales', 'TZS ' . number_format($todaySales, 2))
                ->description('Sales completed today')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make('Total Sales', 'TZS ' . number_format($totalSales, 2))
                ->description('All-time revenue')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),

            Stat::make('Total Products', $totalProducts)
                ->description('Active items in catalogue')
                ->descriptionIcon('heroicon-m-cube')
                ->color('info'),

            Stat::make('Job Cards Today', $jobCardsToday)
                ->description('Motorcycles in workshop')
                ->descriptionIcon('heroicon-m-wrench')
                ->color('warning'),
        ];
    }
}