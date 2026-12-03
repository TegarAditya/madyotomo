<?php

namespace App\Filament\Admin\Resources\Products\Pages;

use Filament\Actions\EditAction;
use App\Filament\Admin\Resources\Products\ProductResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProducts extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
