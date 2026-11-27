<?php

namespace App\Filament\Resources\CustomerMotorcycleResource\Pages;

use App\Filament\Resources\CustomerMotorcycleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCustomerMotorcycles extends ListRecords
{
    protected static string $resource = CustomerMotorcycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
