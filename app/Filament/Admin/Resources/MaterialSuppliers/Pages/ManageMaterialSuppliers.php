<?php

namespace App\Filament\Admin\Resources\MaterialSuppliers\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\MaterialSuppliers\MaterialSupplierResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMaterialSuppliers extends ManageRecords
{
    protected static string $resource = MaterialSupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
