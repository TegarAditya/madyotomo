<?php

namespace App\Filament\Admin\Resources\MaterialPurchases\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\MaterialPurchases\MaterialPurchaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMaterialPurchases extends ListRecords
{
    protected static string $resource = MaterialPurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
