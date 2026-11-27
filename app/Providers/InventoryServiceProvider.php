<?php

namespace App\Providers;

use App\Services\InventoryService;
use App\Services\PaymentService;
use App\Services\SalesService;
use Illuminate\Support\ServiceProvider;

class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InventoryService::class);
        $this->app->singleton(PaymentService::class);
        $this->app->singleton(SalesService::class);
    }
}