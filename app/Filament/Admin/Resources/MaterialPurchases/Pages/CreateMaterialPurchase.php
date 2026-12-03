<?php

namespace App\Filament\Admin\Resources\MaterialPurchases\Pages;

use App\Filament\Admin\Resources\MaterialPurchases\MaterialPurchaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMaterialPurchase extends CreateRecord
{
    protected static string $resource = MaterialPurchaseResource::class;
}
