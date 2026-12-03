<?php

namespace App\Filament\Admin\Resources\Customers\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\Customers\CustomerResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageCustomers extends ManageRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
