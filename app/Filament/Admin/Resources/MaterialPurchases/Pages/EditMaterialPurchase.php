<?php

namespace App\Filament\Admin\Resources\MaterialPurchases\Pages;

use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use App\Filament\Admin\Resources\MaterialPurchases\MaterialPurchaseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMaterialPurchase extends EditRecord
{
    protected static string $resource = MaterialPurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
