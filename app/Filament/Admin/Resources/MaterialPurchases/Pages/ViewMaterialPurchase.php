<?php

namespace App\Filament\Admin\Resources\MaterialPurchases\Pages;

use Filament\Actions\EditAction;
use App\Filament\Admin\Resources\MaterialPurchases\MaterialPurchaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMaterialPurchase extends ViewRecord
{
    protected static string $resource = MaterialPurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
